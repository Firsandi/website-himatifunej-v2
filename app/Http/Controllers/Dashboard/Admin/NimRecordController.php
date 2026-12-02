<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\NimRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NimRecordController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $statusFilter = $request->query('status');

        $records = NimRecord::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('nim', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('angkatan', 'like', "%{$search}%");
            }))
            ->when($statusFilter !== null && $statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->orderBy('nim')
            ->paginate(25)
            ->withQueryString();

        $statuses = StudentStatus::cases();

        return view('dashboard.admin.nim-records.index', compact('records', 'statuses', 'search', 'statusFilter'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:255'],
            'angkatan' => ['required', 'string', 'max:16'],
            'status' => ['required', Rule::enum(StudentStatus::class)],
        ]);

        NimRecord::query()->updateOrCreate(
            ['nim' => trim($validated['nim'])],
            [
                'name' => trim($validated['name']),
                'angkatan' => trim($validated['angkatan']),
                'status' => $validated['status'],
            ]
        );

        return redirect()->route('dashboard.admin.nim-records.index')->with([
            'type' => 'success',
            'message' => "Data NIM {$validated['nim']} berhasil disimpan.",
        ]);
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:4096'],
        ]);

        $content = file_get_contents($request->file('file')->getRealPath()) ?: '';
        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $imported = 0;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $delimiter = str_contains($line, ';') ? ';' : ',';
            $cols = str_getcsv($line, $delimiter);

            $nim = trim((string) ($cols[0] ?? ''));
            $name = trim((string) ($cols[1] ?? ''));
            $angkatan = trim((string) ($cols[2] ?? ''));
            $rawStatus = trim((string) ($cols[3] ?? 'Aktif'));

            if ($nim === '' || strtolower($nim) === 'nim' || $name === '') {
                continue;
            }

            $status = StudentStatus::tryFrom($rawStatus) ?? StudentStatus::Aktif;

            NimRecord::query()->updateOrCreate(
                ['nim' => $nim],
                [
                    'name' => $name,
                    'angkatan' => $angkatan !== '' ? $angkatan : ('20'.substr($nim, 0, 2)),
                    'status' => $status,
                ]
            );
            $imported++;
        }

        return redirect()->route('dashboard.admin.nim-records.index')->with([
            'type' => 'success',
            'message' => "{$imported} data NIM berhasil diimpor.",
        ]);
    }

    public function updateStatus(Request $request, NimRecord $nimRecord): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(StudentStatus::class)],
        ]);

        $nimRecord->update([
            'status' => $validated['status'],
        ]);

        return back()->with([
            'type' => 'success',
            'message' => "Status {$nimRecord->name} ({$nimRecord->nim}) diubah menjadi {$validated['status']}.",
        ]);
    }

    public function destroy(NimRecord $nimRecord): RedirectResponse
    {
        $nimRecord->delete();

        return redirect()->route('dashboard.admin.nim-records.index')->with([
            'type' => 'success',
            'message' => 'Data NIM berhasil dihapus.',
        ]);
    }
}
