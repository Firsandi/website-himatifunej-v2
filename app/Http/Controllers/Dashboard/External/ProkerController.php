<?php

namespace App\Http\Controllers\Dashboard\External;

use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Meeting;
use App\Models\Proker;
use App\Models\ProkerJobdesk;
use App\Models\ProkerUser;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProkerController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $assignments = ProkerUser::query()
            ->with(['proker.period', 'prokerDivision'])
            ->where('user_id', $user->id)
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->whereHas('proker', fn ($q) => $q->where('status', true))
            ->get();

        $progressByAssignment = [];
        foreach ($assignments as $assignment) {
            $base = ProkerJobdesk::query()
                ->where('proker_id', $assignment->proker_id)
                ->where('proker_division_id', $assignment->proker_division_id);

            $total = (clone $base)->count();
            $done = (clone $base)->where('status', JobdeskStatus::Done)->count();

            $progressByAssignment[$assignment->id] = [
                'total' => $total,
                'done' => $done,
                'percent' => $total > 0 ? (int) round(($done / $total) * 100) : 0,
            ];
        }

        return view('dashboard.external.prokers', compact('user', 'assignments', 'progressByAssignment'));
    }

    public function show(Request $request, Proker $proker): View
    {
        Gate::authorize('view', $proker);

        $user = $request->user();
        $membership = $user->officialProkerMembership($proker);

        if (! $membership || ! $proker->status) {
            abort(403, 'Anda tidak memiliki akses aktif ke program kerja ini.');
        }

        $jobdesks = ProkerJobdesk::query()
            ->with(['prokerDivision:id,name', 'submitter:id,name'])
            ->where('proker_id', $proker->id)
            ->where('proker_division_id', $membership->proker_division_id)
            ->orderByRaw('deadline_at IS NULL')
            ->orderBy('deadline_at')
            ->orderBy('id')
            ->get();

        $totalCount = $jobdesks->count();
        $doneCount = $jobdesks->where('status', JobdeskStatus::Done)->count();
        $openCount = $totalCount - $doneCount;
        $progressPercent = $totalCount > 0 ? (int) round(($doneCount / $totalCount) * 100) : 0;

        $groupedJobdesks = $jobdesks->groupBy(fn (ProkerJobdesk $j): string => filled($j->section) ? trim((string) $j->section) : 'Daftar Tugas');

        $meetings = Meeting::query()
            ->with(['proker:id,name,status'])
            ->where('scope', 'proker')
            ->where('proker_id', $proker->id)
            ->upcoming()
            ->get()
            ->filter(fn (Meeting $m): bool => $m->isVisibleTo($user))
            ->values();

        return view('dashboard.external.proker', compact(
            'user',
            'proker',
            'membership',
            'jobdesks',
            'groupedJobdesks',
            'totalCount',
            'doneCount',
            'openCount',
            'progressPercent',
            'meetings',
        ));
    }

    public function submitJobdesk(Request $request, Proker $proker, ProkerJobdesk $jobdesk, NotificationService $notifications): RedirectResponse
    {
        if ($jobdesk->proker_id !== $proker->id) {
            abort(404);
        }

        Gate::authorize('submitJobdesk', [$proker, $jobdesk->proker_division_id]);

        $validated = $request->validate([
            'submission_url' => ['nullable', 'url:http,https', 'max:2048'],
            'submission_file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,png,jpg,jpeg,webp,doc,docx,xls,xlsx,ppt,pptx,zip'],
            'submission_note' => ['nullable', 'string', 'max:1000'],
            'remove_file' => ['nullable', 'boolean'],
        ], [
            'submission_url.url' => 'Tautan dokumen harus diawali dengan http:// atau https://.',
            'submission_file.max' => 'Ukuran file maksimal 10 MB.',
            'submission_file.mimes' => 'Format file harus PDF, JPG, PNG, WebP, DOCX, XLSX, PPTX, atau ZIP.',
        ]);

        $url = isset($validated['submission_url']) && trim($validated['submission_url']) !== ''
            ? trim($validated['submission_url'])
            : null;

        $note = isset($validated['submission_note']) && trim($validated['submission_note']) !== ''
            ? trim($validated['submission_note'])
            : null;

        $newStoredPath = null;
        $newStoredName = null;
        if ($request->hasFile('submission_file')) {
            $file = $request->file('submission_file');
            $newStoredPath = $file->store('jobdesks/submissions', 'local');
            $newStoredName = $file->getClientOriginalName();
        }

        $oldFileToDelete = null;
        $hasDeliverable = false;
        $hasAnySubmission = false;

        try {
            $jobdesk = DB::transaction(function () use (
                $request,
                $jobdesk,
                $url,
                $note,
                $newStoredPath,
                $newStoredName,
                &$oldFileToDelete,
                &$hasDeliverable,
                &$hasAnySubmission
            ): ProkerJobdesk {
                $locked = ProkerJobdesk::query()->whereKey($jobdesk->id)->lockForUpdate()->firstOrFail();

                $filePath = $locked->submission_file_path;
                $fileName = $locked->submission_file_name;

                if ($request->boolean('remove_file') && $filePath) {
                    $oldFileToDelete = $filePath;
                    $filePath = null;
                    $fileName = null;
                }

                if ($newStoredPath !== null) {
                    if ($filePath) {
                        $oldFileToDelete = $filePath;
                    }
                    $filePath = $newStoredPath;
                    $fileName = $newStoredName;
                }

                $hasDeliverable = $url !== null || $filePath !== null;
                $hasAnySubmission = $hasDeliverable || $note !== null;
                $nextStatus = $locked->status;
                if ($hasDeliverable && $locked->status === JobdeskStatus::Pending) {
                    $nextStatus = JobdeskStatus::InProgress;
                }

                $locked->update([
                    'submission_url' => $url,
                    'submission_file_path' => $filePath,
                    'submission_file_name' => $fileName,
                    'submission_note' => $note,
                    'submitted_by' => $hasAnySubmission ? $request->user()->id : null,
                    'submitted_at' => $hasAnySubmission ? now() : null,
                    'status' => $nextStatus,
                ]);

                return $locked;
            });
        } catch (\Throwable $e) {
            if ($newStoredPath !== null) {
                Storage::disk('local')->delete($newStoredPath);
            }
            throw $e;
        }

        if ($oldFileToDelete !== null && $oldFileToDelete !== $jobdesk->submission_file_path) {
            foreach (['local', 'public'] as $disk) {
                if (Storage::disk($disk)->exists($oldFileToDelete)) {
                    Storage::disk($disk)->delete($oldFileToDelete);
                }
            }
        }

        if ($hasDeliverable) {
            $notifications->notifyJobdeskSubmitted($jobdesk, $request->user());
        }

        return redirect()->route('dashboard.external.prokers.show', $proker)->with([
            'type' => 'success',
            'message' => $hasAnySubmission
                ? 'Tugas jobdesk berhasil dikumpulkan.'
                : 'Pengumpulan tugas berhasil dikosongkan.',
        ]);
    }
}
