<?php

namespace App\Http\Controllers\Dashboard\Pengurus;

use App\Enums\JobdeskStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Dashboard\ProkerArchiveController;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerJobdesk;
use App\Services\NotificationService;
use App\Support\PrivateStorage;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class JobdeskController extends Controller
{
    public function store(Request $request, Proker $proker): RedirectResponse
    {
        $validated = $request->validate([
            'proker_division_id' => ['required', $this->divisionBelongsToProkerRule($proker)],
            'section' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'deadline_at' => ['nullable', 'date'],
        ]);

        Gate::authorize('manageJobdesk', [$proker, (int) $validated['proker_division_id']]);

        $section = isset($validated['section']) && trim($validated['section']) !== ''
            ? trim($validated['section'])
            : null;
        $cleanTitle = trim($validated['title']);

        $lockKey = 'jobdesk-store:'.sha1($proker->id.'|'.$validated['proker_division_id'].'|'.mb_strtolower($cleanTitle));

        Cache::lock($lockKey, 5)->block(5, function () use ($proker, $validated, $section, $cleanTitle, $request): void {
            DB::transaction(function () use ($proker, $validated, $section, $cleanTitle, $request): void {
                Proker::query()->whereKey($proker->id)->lockForUpdate()->first();

                $duplicate = $proker->jobdesks()
                    ->where('proker_division_id', (int) $validated['proker_division_id'])
                    ->whereRaw('LOWER(title) = ?', [mb_strtolower($cleanTitle)])
                    ->where('created_at', '>=', now()->subSeconds(30))
                    ->exists();

                if ($duplicate) {
                    return;
                }

                $proker->jobdesks()->create([
                    'proker_division_id' => $validated['proker_division_id'],
                    'section' => $section,
                    'title' => $cleanTitle,
                    'description' => $validated['description'] ?? null,
                    'deadline_at' => $validated['deadline_at'] ?? null,
                    'status' => JobdeskStatus::Pending,
                    'is_from_template' => false,
                    'created_by' => $request->user()->id,
                ]);
            });
        });

        return redirect()->route('dashboard.pengurus.prokers.edit', [
            'proker' => $proker,
            'tab' => 'jobdesk',
            'division' => (int) $validated['proker_division_id'],
        ])->with([
            'type' => 'success',
            'message' => 'Jobdesk baru berhasil ditambahkan.',
        ]);
    }

    public function bulkStore(Request $request, Proker $proker): RedirectResponse
    {
        $validated = $request->validate([
            'proker_division_id' => ['required', $this->divisionBelongsToProkerRule($proker)],
            'section' => ['nullable', 'string', 'max:120'],
            'deadline_at' => ['nullable', 'date'],
            'items_text' => ['required', 'string', 'max:20000'],
        ], [
            'items_text.required' => 'Daftar jobdesk wajib diisi (1 baris = 1 jobdesk).',
        ]);

        $divisionId = (int) $validated['proker_division_id'];
        Gate::authorize('manageJobdesk', [$proker, $divisionId]);

        $section = isset($validated['section']) && trim($validated['section']) !== ''
            ? trim($validated['section'])
            : null;

        $lines = array_values(array_filter(
            array_map(
                fn (string $line): string => trim((string) preg_replace('/^[\-\*\•\d\.\)\s]+/', '', trim($line))),
                preg_split('/\r\n|\r|\n/', $validated['items_text']) ?: []
            ),
            fn (string $line): bool => $line !== ''
        ));

        $added = 0;
        $skipped = 0;

        DB::transaction(function () use ($proker, $divisionId, $lines, $section, $validated, $request, &$added, &$skipped): void {
            Proker::query()->whereKey($proker->id)->lockForUpdate()->first();

            foreach ($lines as $title) {
                $title = mb_substr($title, 0, 255);
                $exists = $proker->jobdesks()
                    ->where('proker_division_id', $divisionId)
                    ->whereRaw('LOWER(title) = ?', [mb_strtolower($title)])
                    ->exists();

                if ($exists) {
                    $skipped++;

                    continue;
                }

                $proker->jobdesks()->create([
                    'proker_division_id' => $divisionId,
                    'section' => $section,
                    'title' => $title,
                    'deadline_at' => $validated['deadline_at'] ?? null,
                    'status' => JobdeskStatus::Pending,
                    'is_from_template' => false,
                    'created_by' => $request->user()->id,
                ]);
                $added++;
            }
        });

        $suffix = $skipped > 0 ? " ({$skipped} duplikat dilewati)." : '.';

        return redirect()->route('dashboard.pengurus.prokers.edit', [
            'proker' => $proker,
            'tab' => 'jobdesk',
            'division' => $divisionId,
        ])->with([
            'type' => $added > 0 ? 'success' : 'warning',
            'message' => "{$added} jobdesk berhasil ditambahkan{$suffix}",
        ]);
    }

    public function importPreview(Request $request, Proker $proker): JsonResponse
    {
        Gate::authorize('view', $proker);

        $validated = $request->validate([
            'sheet_url' => ['nullable', 'url:http,https', 'max:2048'],
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:4096'],
        ]);

        $csvContent = null;

        if ($request->hasFile('csv_file')) {
            $csvContent = (string) file_get_contents($request->file('csv_file')->getRealPath());
        } elseif (! empty($validated['sheet_url'])) {
            $exportUrl = $this->resolveGoogleSheetsCsvUrl($validated['sheet_url']);
            if (! $exportUrl) {
                return response()->json([
                    'message' => 'Tautan Google Sheets tidak valid. Gunakan link Google Sheets (docs.google.com/spreadsheets/d/...).',
                ], 422);
            }

            try {
                $response = Http::timeout(12)->get($exportUrl);
                if (! $response->successful()) {
                    return response()->json([
                        'message' => 'Gagal mengambil data Google Sheets. Pastikan akses file diset ke "Anyone with the link can view".',
                    ], 422);
                }
                $csvContent = $response->body();
            } catch (Throwable) {
                return response()->json([
                    'message' => 'Tidak dapat terhubung ke Google Sheets saat ini. Coba unduh sebagai CSV lalu unggah file-nya.',
                ], 422);
            }
        } else {
            return response()->json([
                'message' => 'Tempel link Google Sheets atau unggah file CSV terlebih dahulu.',
            ], 422);
        }

        $rows = $this->parseCsvRows($csvContent);
        if (count($rows) < 2) {
            return response()->json([
                'message' => 'File tidak memiliki cukup data (minimal 1 baris header dan 1 baris isi).',
            ], 422);
        }

        // Find the most likely header row within the first 5 non-empty rows
        $headerIndex = 0;
        $bestScore = -1;
        foreach (array_slice($rows, 0, 5) as $idx => $row) {
            $score = 0;
            foreach ($row as $cell) {
                $c = mb_strtolower(trim($cell));
                if (preg_match('/jobdesk|tugas|kegiatan|uraian|agenda|tahap|section|deadline|tanggal|status|link/', $c)) {
                    $score++;
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $headerIndex = $idx;
            }
        }

        $headers = array_map(
            fn (string $h, int $i): string => trim($h) !== '' ? trim($h) : 'Kolom '.($i + 1),
            $rows[$headerIndex],
            array_keys($rows[$headerIndex])
        );

        $dataRows = array_values(array_filter(
            array_slice($rows, $headerIndex + 1),
            fn (array $row): bool => implode('', array_map('trim', $row)) !== ''
        ));

        $guess = [
            'title' => $this->guessColumn($headers, ['jobdesk', 'tugas', 'kegiatan', 'uraian', 'agenda', 'aktivitas', 'deskripsi', 'item']),
            'section' => $this->guessColumn($headers, ['tahap', 'section', 'fase', 'bagian', 'kategori', 'timeline']),
            'deadline' => $this->guessColumn($headers, ['deadline', 'tanggal', 'tgl', 'waktu', 'due', 'batas']),
            'status' => $this->guessColumn($headers, ['status', 'progress', 'progres', 'ket', 'keterangan']),
            'url' => $this->guessColumn($headers, ['link', 'url', 'dokumen', 'drive', 'file', 'lampiran', 'docs']),
        ];

        if ($guess['title'] === null && count($headers) > 0) {
            $guess['title'] = count($headers) > 1 && preg_match('/^no\.?$/i', $headers[0]) ? 1 : 0;
        }

        return response()->json([
            'headers' => $headers,
            'total_rows' => count($dataRows),
            'preview_rows' => array_slice($dataRows, 0, 8),
            'rows' => array_slice($dataRows, 0, 300),
            'guess' => $guess,
        ]);
    }

    public function importCommit(Request $request, Proker $proker): RedirectResponse
    {
        $validated = $request->validate([
            'proker_division_id' => ['required', $this->divisionBelongsToProkerRule($proker)],
            'default_section' => ['nullable', 'string', 'max:120'],
            'title_col' => ['required', 'integer', 'min:0'],
            'section_col' => ['nullable', 'integer', 'min:0'],
            'deadline_col' => ['nullable', 'integer', 'min:0'],
            'status_col' => ['nullable', 'integer', 'min:0'],
            'url_col' => ['nullable', 'integer', 'min:0'],
            'rows_json' => ['required', 'string'],
        ]);

        $divisionId = (int) $validated['proker_division_id'];
        Gate::authorize('manageJobdesk', [$proker, $divisionId]);

        $rows = json_decode($validated['rows_json'], true);
        if (! is_array($rows)) {
            return redirect()->back()->withErrors(['jobdesk' => 'Data impor tidak valid.']);
        }

        $titleCol = (int) $validated['title_col'];
        $sectionCol = isset($validated['section_col']) ? (int) $validated['section_col'] : null;
        $deadlineCol = isset($validated['deadline_col']) ? (int) $validated['deadline_col'] : null;
        $statusCol = isset($validated['status_col']) ? (int) $validated['status_col'] : null;
        $urlCol = isset($validated['url_col']) ? (int) $validated['url_col'] : null;
        $defaultSection = isset($validated['default_section']) && trim($validated['default_section']) !== ''
            ? trim($validated['default_section'])
            : null;

        $added = 0;
        $skipped = 0;
        $carrySection = $defaultSection;

        DB::transaction(function () use ($proker, $divisionId, $rows, $titleCol, $sectionCol, $deadlineCol, $statusCol, $urlCol, $defaultSection, $request, &$added, &$skipped, &$carrySection): void {
            Proker::query()->whereKey($proker->id)->lockForUpdate()->first();

            foreach (array_slice($rows, 0, 300) as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $title = trim((string) ($row[$titleCol] ?? ''));
                if ($title === '') {
                    continue;
                }
                $title = mb_substr($title, 0, 255);

                $rawSection = $sectionCol !== null ? trim((string) ($row[$sectionCol] ?? '')) : '';
                if ($rawSection !== '') {
                    $carrySection = mb_substr($rawSection, 0, 120);
                }
                $section = $sectionCol !== null ? ($rawSection !== '' ? mb_substr($rawSection, 0, 120) : $carrySection) : $defaultSection;

                $exists = $proker->jobdesks()
                    ->where('proker_division_id', $divisionId)
                    ->whereRaw('LOWER(title) = ?', [mb_strtolower($title)])
                    ->exists();

                if ($exists) {
                    $skipped++;

                    continue;
                }

                $deadline = null;
                if ($deadlineCol !== null) {
                    $rawDate = trim((string) ($row[$deadlineCol] ?? ''));
                    if ($rawDate !== '') {
                        try {
                            $deadline = Carbon::parse($rawDate)->toDateString();
                        } catch (Throwable) {
                            $deadline = null;
                        }
                    }
                }

                $status = JobdeskStatus::Pending;
                if ($statusCol !== null) {
                    $rawStatus = mb_strtolower(trim((string) ($row[$statusCol] ?? '')));
                    if (preg_match('/done|selesai|beres|ok|100%|sudah/', $rawStatus)) {
                        $status = JobdeskStatus::Done;
                    } elseif (preg_match('/progress|berjalan|proses|dikerjakan|ongoing/', $rawStatus)) {
                        $status = JobdeskStatus::InProgress;
                    }
                }

                $url = null;
                if ($urlCol !== null) {
                    $rawUrl = trim((string) ($row[$urlCol] ?? ''));
                    if (preg_match('#^https?://#i', $rawUrl)) {
                        $url = mb_substr($rawUrl, 0, 2048);
                    }
                }

                $proker->jobdesks()->create([
                    'proker_division_id' => $divisionId,
                    'section' => $section,
                    'title' => $title,
                    'deadline_at' => $deadline,
                    'status' => $status,
                    'submission_url' => $url,
                    'submitted_by' => $url !== null ? $request->user()->id : null,
                    'submitted_at' => $url !== null ? now() : null,
                    'is_from_template' => false,
                    'created_by' => $request->user()->id,
                ]);
                $added++;
            }
        });

        $suffix = $skipped > 0 ? " ({$skipped} duplikat dilewati)." : '.';

        return redirect()->route('dashboard.pengurus.prokers.edit', [
            'proker' => $proker,
            'tab' => 'jobdesk',
            'division' => $divisionId,
        ])->with([
            'type' => $added > 0 ? 'success' : 'warning',
            'message' => "{$added} jobdesk berhasil diimpor dari spreadsheet{$suffix}",
        ]);
    }

    public function update(Request $request, Proker $proker, ProkerJobdesk $jobdesk): RedirectResponse
    {
        if ($jobdesk->proker_id !== $proker->id) {
            abort(404);
        }

        Gate::authorize('manageJobdesk', [$proker, $jobdesk->proker_division_id]);

        $validated = $request->validate([
            'section' => ['sometimes', 'nullable', 'string', 'max:120'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'deadline_at' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(JobdeskStatus::class)],
        ]);

        if (array_key_exists('section', $validated)) {
            $validated['section'] = $validated['section'] !== null && trim($validated['section']) !== ''
                ? trim($validated['section'])
                : null;
        }

        $jobdesk->update($validated);

        return redirect()->route('dashboard.pengurus.prokers.edit', [
            'proker' => $proker,
            'tab' => 'jobdesk',
            'division' => $jobdesk->proker_division_id,
        ])->with([
            'type' => 'success',
            'message' => 'Jobdesk berhasil diperbarui.',
        ]);
    }

    public function submit(Request $request, Proker $proker, ProkerJobdesk $jobdesk, NotificationService $notifications): RedirectResponse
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

        $hasDeliverable = false;
        $hasAnySubmission = false;

        $newStoredPath = null;
        $newStoredName = null;
        $privateDisk = PrivateStorage::disk();
        if ($request->hasFile('submission_file')) {
            $file = $request->file('submission_file');
            $newStoredPath = $file->store('jobdesks/submissions', $privateDisk);
            $newStoredName = $file->getClientOriginalName();
        }

        try {
            $jobdesk = DB::transaction(function () use ($request, $jobdesk, $url, $note, $newStoredPath, $newStoredName, &$hasDeliverable, &$hasAnySubmission): ProkerJobdesk {
                $locked = ProkerJobdesk::query()->whereKey($jobdesk->id)->lockForUpdate()->firstOrFail();

                $oldFilePath = $locked->submission_file_path;
                $filePath = $oldFilePath;
                $fileName = $locked->submission_file_name;
                $shouldDeleteOld = false;

                if ($request->boolean('remove_file') && $filePath) {
                    $shouldDeleteOld = true;
                    $filePath = null;
                    $fileName = null;
                }

                if ($newStoredPath !== null) {
                    if ($oldFilePath) {
                        $shouldDeleteOld = true;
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

                if ($shouldDeleteOld && $oldFilePath) {
                    DB::afterCommit(static function () use ($oldFilePath): void {
                        PrivateStorage::delete($oldFilePath);
                    });
                }

                return $locked->fresh();
            });
        } catch (Throwable $e) {
            if ($newStoredPath !== null) {
                Storage::disk($privateDisk)->delete($newStoredPath);
            }

            throw $e;
        }

        if ($hasDeliverable) {
            $notifications->notifyJobdeskSubmitted($jobdesk, $request->user());
        }

        return redirect()->route('dashboard.pengurus.prokers.edit', [
            'proker' => $proker,
            'tab' => 'jobdesk',
            'division' => $jobdesk->proker_division_id,
        ])->with([
            'type' => 'success',
            'message' => $hasAnySubmission
                ? 'Tautan, file, & catatan jobdesk berhasil disimpan.'
                : 'Pengumpulan jobdesk berhasil dikosongkan.',
        ]);
    }

    public function review(Request $request, Proker $proker, ProkerJobdesk $jobdesk, NotificationService $notifications): RedirectResponse
    {
        if ($jobdesk->proker_id !== $proker->id) {
            abort(404);
        }

        Gate::authorize('manageJobdesk', [$proker, $jobdesk->proker_division_id]);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'revise'])],
            'review_note' => ['nullable', 'required_if:decision,revise', 'string', 'max:1000'],
        ], [
            'review_note.required_if' => 'Catatan revisi wajib diisi saat meminta revisi.',
        ]);

        $decision = $validated['decision'];
        $reviewNote = trim((string) ($validated['review_note'] ?? '')) ?: null;
        $shouldNotify = true;

        $jobdesk = DB::transaction(function () use ($jobdesk, $decision, $reviewNote, &$shouldNotify): ProkerJobdesk {
            $locked = ProkerJobdesk::query()->whereKey($jobdesk->id)->lockForUpdate()->firstOrFail();

            if ($decision === 'approve') {
                if ($locked->status === JobdeskStatus::Done) {
                    $shouldNotify = false;
                } else {
                    $locked->update([
                        'status' => JobdeskStatus::Done,
                    ]);
                }
            } else {
                $existingNote = trim((string) ($locked->submission_note ?? ''));
                $combinedNote = trim("[Revisi CO]: {$reviewNote}".($existingNote !== '' ? "\n{$existingNote}" : ''));

                $locked->update([
                    'status' => JobdeskStatus::InProgress,
                    'submission_note' => mb_substr($combinedNote, 0, 1000),
                ]);
            }

            return $locked->fresh();
        });

        if ($shouldNotify) {
            $notifications->notifyJobdeskReviewed($jobdesk, $request->user(), $decision, $reviewNote);
        }

        return redirect()->route('dashboard.pengurus.prokers.edit', [
            'proker' => $proker,
            'tab' => 'jobdesk',
            'division' => $jobdesk->proker_division_id,
        ])->with([
            'type' => 'success',
            'message' => $decision === 'approve'
                ? "Jobdesk \"{$jobdesk->title}\" telah di-ACC Selesai."
                : "Permintaan revisi untuk \"{$jobdesk->title}\" telah dikirim ke pengumpul tugas.",
        ]);
    }

    public function destroy(Proker $proker, ProkerJobdesk $jobdesk): RedirectResponse
    {
        if ($jobdesk->proker_id !== $proker->id) {
            abort(404);
        }

        Gate::authorize('manageJobdesk', [$proker, $jobdesk->proker_division_id]);

        $divisionId = $jobdesk->proker_division_id;

        $jobdesk->deleteSubmissionFile();

        $jobdesk->delete();

        return redirect()->route('dashboard.pengurus.prokers.edit', [
            'proker' => $proker,
            'tab' => 'jobdesk',
            'division' => $divisionId,
        ])->with([
            'type' => 'success',
            'message' => 'Jobdesk berhasil dihapus.',
        ]);
    }

    public function downloadFile(Request $request, Proker $proker, ProkerJobdesk $jobdesk): StreamedResponse
    {
        abort_unless((int) $jobdesk->proker_id === (int) $proker->id, 404);

        $user = $request->user();
        abort_unless(
            $user->isAdmin()
                || $user->isBphUmum()
                || Gate::allows('submitJobdesk', [$proker, $jobdesk->proker_division_id])
                || Gate::allows('manageJobdesk', [$proker, $jobdesk->proker_division_id]),
            403,
            'Anda tidak memiliki izin mengunduh lampiran divisi lain.'
        );

        $disk = $jobdesk->resolveSubmissionFileDisk();
        abort_unless($disk !== null, 404, 'File lampiran tidak ditemukan.');

        $filename = basename((string) ($jobdesk->submission_file_name ?: $jobdesk->submission_file_path));
        $ext = strtolower(pathinfo((string) $jobdesk->submission_file_path, PATHINFO_EXTENSION));
        $headers = ['X-Content-Type-Options' => 'nosniff'];

        if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            $headers['Content-Security-Policy'] = "default-src 'none'; sandbox";

            return Storage::disk($disk)->response($jobdesk->submission_file_path, $filename, $headers);
        }

        return Storage::disk($disk)->download($jobdesk->submission_file_path, $filename, $headers);
    }

    private function resolveGoogleSheetsCsvUrl(string $url): ?string
    {
        if (! preg_match('#docs\.google\.com/spreadsheets/d/([a-zA-Z0-9_-]+)#', $url, $m)) {
            return null;
        }

        $gid = '0';
        if (preg_match('/[#?&]gid=(\d+)/', $url, $g)) {
            $gid = $g[1];
        }

        return "https://docs.google.com/spreadsheets/d/{$m[1]}/export?format=csv&gid={$gid}";
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function parseCsvRows(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return [];
        }

        fwrite($stream, $content);
        rewind($stream);

        $firstLine = fgets($stream) ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, 0, $delimiter)) !== false) {
            if ($row === [null]) {
                continue;
            }
            $rows[] = array_map(fn ($v): string => (string) ($v ?? ''), $row);
        }

        fclose($stream);

        return $rows;
    }

    /**
     * Transfer / salin daftar jobdesk (divisi, tahap, judul) dari proker periode sebelumnya.
     * Reset status ke Pending, tanpa deadline/link lama, dan anti-duplikat.
     */
    public function transferFromPrevious(Request $request, Proker $proker): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user->isAdmin() || $user->isBphUmum() || $user->isBphProker($proker),
            403,
            'Hanya BPH Proker, BPH Umum, atau Admin yang dapat menyalin jobdesk dari periode lalu.'
        );

        $validated = $request->validate([
            'source_proker_id' => ['required', 'integer', 'exists:prokers,id', 'different:target_proker_id'],
            'only_division_id' => ['nullable', 'integer', 'exists:proker_divisions,id'],
        ]);

        $sourceProker = Proker::query()
            ->with(['period', 'jobdesks.prokerDivision'])
            ->findOrFail((int) $validated['source_proker_id']);

        abort_if((int) $sourceProker->id === (int) $proker->id, 422, 'Proker sumber harus berbeda dari proker tujuan.');

        $canAccessSource = $user->isAdmin()
            || $user->isBphUmum()
            || Gate::allows('view', $sourceProker)
            || in_array((int) $sourceProker->id, ProkerArchiveController::accessibleProkerIdsFor($user), true);
        abort_unless($canAccessSource, 403, 'Anda tidak memiliki izin menyalin jobdesk dari proker sumber tersebut.');

        if (! empty($validated['only_division_id'])) {
            $validSourceDiv = ProkerDivision::query()
                ->forProker($sourceProker->id)
                ->whereKey((int) $validated['only_division_id'])
                ->exists();
            abort_unless($validSourceDiv, 422, 'Divisi yang dipilih tidak termasuk dalam proker sumber.');
        }

        $targetDivisions = ProkerDivision::query()
            ->forProker($proker->id)
            ->where('is_active', true)
            ->get();

        $existingKeys = $proker->jobdesks()
            ->get(['proker_division_id', 'title'])
            ->map(fn (ProkerJobdesk $j): string => $j->proker_division_id.'|'.mb_strtolower(trim($j->title)))
            ->flip();

        $copied = 0;
        $skipped = 0;

        foreach ($sourceProker->jobdesks as $srcJob) {
            $srcDiv = $srcJob->prokerDivision;
            if (! $srcDiv) {
                continue;
            }

            if (! empty($validated['only_division_id']) && (int) $srcDiv->id !== (int) $validated['only_division_id']) {
                continue;
            }

            // Map division by exact ID (for shared divisions) or slug/name
            $mappedDiv = $targetDivisions->firstWhere('id', $srcDiv->id)
                ?? $targetDivisions->first(fn (ProkerDivision $d): bool => mb_strtolower($d->slug) === mb_strtolower($srcDiv->slug)
                    || mb_strtolower($d->name) === mb_strtolower($srcDiv->name));

            if (! $mappedDiv) {
                $mappedDiv = ProkerDivision::query()->create([
                    'proker_id' => $proker->id,
                    'slug' => $srcDiv->slug.'-p'.$proker->id,
                    'name' => $srcDiv->name,
                    'is_bph_proker' => $srcDiv->is_bph_proker,
                    'is_active' => true,
                    'sort_order' => $srcDiv->sort_order,
                ]);
                $targetDivisions->push($mappedDiv);
            }

            $dedupeKey = $mappedDiv->id.'|'.mb_strtolower(trim($srcJob->title));
            if ($existingKeys->has($dedupeKey)) {
                $skipped++;

                continue;
            }

            ProkerJobdesk::query()->create([
                'proker_id' => $proker->id,
                'proker_division_id' => $mappedDiv->id,
                'section' => $srcJob->section,
                'title' => $srcJob->title,
                'status' => JobdeskStatus::Pending,
                'deadline_at' => null,
                'submission_url' => null,
                'submission_note' => null,
            ]);

            $existingKeys->put($dedupeKey, true);
            $copied++;
        }

        $sourceLabel = $sourceProker->name.($sourceProker->period ? ' ('.$sourceProker->period->name.')' : '');

        return redirect()
            ->route('dashboard.pengurus.prokers.edit', ['proker' => $proker->id, 'tab' => 'jobdesk'])
            ->with([
                'type' => $copied > 0 ? 'success' : 'warning',
                'message' => $copied > 0
                    ? "Berhasil menyalin {$copied} jobdesk dari {$sourceLabel}".($skipped > 0 ? " ({$skipped} duplikat dilewati)." : '.')
                    : "Tidak ada jobdesk baru yang disalin dari {$sourceLabel} ({$skipped} sudah ada).",
            ]);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $keywords
     */
    private function divisionBelongsToProkerRule(Proker $proker): Exists
    {
        return Rule::exists('proker_divisions', 'id')->where(function ($query) use ($proker): void {
            $query->whereNull('proker_id')->orWhere('proker_id', $proker->id);
        });
    }

    private function guessColumn(array $headers, array $keywords): ?int
    {
        foreach ($headers as $index => $header) {
            $h = mb_strtolower($header);
            foreach ($keywords as $kw) {
                if (str_contains($h, $kw)) {
                    return $index;
                }
            }
        }

        return null;
    }
}
