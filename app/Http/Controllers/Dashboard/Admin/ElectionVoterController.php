<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\EmailStatus;
use App\Enums\StudentStatus;
use App\Enums\VotingMode;
use App\Http\Controllers\Controller;
use App\Mail\PemiluTokenMail;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\NimRecord;
use App\Services\ActivityLogger;
use App\Services\ElectionService;
use App\Services\SimpleXlsxExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ElectionVoterController extends Controller
{
    public function __construct(
        private readonly ElectionService $electionService
    ) {}

    public function index(Request $request, Election $election): View
    {
        $search = trim((string) $request->query('q', ''));
        $votedFilter = $request->query('voted');
        $emailFilter = $request->query('email_status');
        $modeFilter = $request->query('voting_mode');

        $voters = $election->voters()
            ->when($search !== '', fn ($q) => $q->where('nim', 'like', "%{$search}%"))
            ->when($votedFilter === '1', fn ($q) => $q->where('has_voted', true))
            ->when($votedFilter === '0', fn ($q) => $q->where('has_voted', false))
            ->when(in_array($emailFilter, ['0', '1', '2'], true), fn ($q) => $q->where('email_status', (int) $emailFilter))
            ->when(in_array($modeFilter, ['online', 'offline'], true), fn ($q) => $q->where('voting_mode', $modeFilter))
            ->orderBy('nim')
            ->paginate(25)
            ->withQueryString();

        $stats = [
            'total' => $election->voters()->count(),
            'online' => $election->voters()->where('voting_mode', VotingMode::Online)->count(),
            'offline' => $election->voters()->where('voting_mode', VotingMode::Offline)->count(),
            'voted' => $election->voters()->where('has_voted', true)->count(),
            'pending' => $election->voters()->where('voting_mode', VotingMode::Online)->where('has_voted', false)->where('email_status', EmailStatus::Pending)->count(),
            'sent' => $election->voters()->where('email_status', EmailStatus::Sent)->count(),
            'failed' => $election->voters()->where('voting_mode', VotingMode::Online)->where('has_voted', false)->where('email_status', EmailStatus::Failed)->count(),
        ];

        return view('dashboard.admin.elections.voters', compact(
            'election',
            'voters',
            'search',
            'votedFilter',
            'emailFilter',
            'modeFilter',
            'stats'
        ));
    }

    public function store(Request $request, Election $election): RedirectResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:32'],
            'token' => ['nullable', 'string', 'alpha_num', 'min:8', 'max:16'],
            'voting_mode' => ['nullable', Rule::enum(VotingMode::class)],
            'send_email' => ['nullable', 'boolean'],
        ], [
            'token.alpha_num' => 'Token custom hanya boleh berisi huruf dan angka.',
            'token.min' => 'Token custom minimal 8 karakter.',
            'token.max' => 'Token custom maksimal 16 karakter.',
        ]);

        $nim = trim($validated['nim']);
        $mode = isset($validated['voting_mode'])
            ? VotingMode::from($validated['voting_mode'])
            : VotingMode::Online;

        if ($eligibilityError = $this->electionService->validateEligibleTiVoter($nim)) {
            return redirect()->back()->with([
                'type' => 'error',
                'message' => $eligibilityError,
            ])->withInput();
        }

        if ($election->voters()->where('nim', $nim)->exists()) {
            return redirect()->back()->with([
                'type' => 'error',
                'message' => "NIM {$nim} sudah terdaftar sebagai pemilih.",
            ])->withInput();
        }

        $customToken = isset($validated['token']) && trim($validated['token']) !== ''
            ? Str::upper(trim($validated['token']))
            : null;

        if ($customToken && $election->voters()->where('token', $customToken)->exists()) {
            return redirect()->back()->with([
                'type' => 'error',
                'message' => "Token {$customToken} sudah digunakan oleh pemilih lain.",
            ])->withInput();
        }

        $voter = $election->voters()->create([
            'nim' => $nim,
            'token' => $customToken ?? $this->electionService->generateUniqueToken($election),
            'voting_mode' => $mode,
            'has_voted' => false,
            'email_status' => EmailStatus::Pending,
        ]);

        if ($mode === VotingMode::Online && $request->boolean('send_email')) {
            try {
                Mail::to($voter->nim.'@mail.unej.ac.id')->send(new PemiluTokenMail($election, $voter));
                $voter->update(['email_status' => EmailStatus::Sent]);

                return redirect()->route('dashboard.admin.elections.voters.index', $election)->with([
                    'type' => 'success',
                    'message' => "Pemilih NIM {$nim} ditambahkan dan token berhasil dikirim ke {$nim}@mail.unej.ac.id.",
                ]);
            } catch (Throwable $e) {
                $voter->update(['email_status' => EmailStatus::Failed]);

                return redirect()->route('dashboard.admin.elections.voters.index', $election)->with([
                    'type' => 'warning',
                    'message' => "Pemilih NIM {$nim} ditambahkan, namun gagal mengirim email: ".$e->getMessage(),
                ]);
            }
        }

        return redirect()->route('dashboard.admin.elections.voters.index', $election)->with([
            'type' => 'success',
            'message' => "Pemilih NIM {$nim} berhasil ditambahkan (Token: {$voter->token}).",
        ]);
    }

    public function importCsv(Request $request, Election $election): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $content = file_get_contents($request->file('file')->getRealPath()) ?: '';
        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $added = 0;
        $skippedInvalid = 0;
        $skippedDuplicate = 0;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $delimiter = str_contains($line, ';') ? ';' : ',';
            $cols = str_getcsv($line, $delimiter);
            $nim = trim((string) ($cols[0] ?? ''));
            $rawToken = trim((string) ($cols[1] ?? ''));
            $rawMode = strtolower(trim((string) ($cols[2] ?? '')));

            if ($nim === '' || strtolower($nim) === 'nim') {
                continue;
            }

            if ($this->electionService->validateEligibleTiVoter($nim) !== null) {
                $skippedInvalid++;

                continue;
            }

            if ($election->voters()->where('nim', $nim)->exists()) {
                $skippedDuplicate++;

                continue;
            }

            $token = $rawToken !== '' && preg_match('/^[A-Za-z0-9]{8,16}$/', $rawToken) === 1
                ? Str::upper($rawToken)
                : null;

            if ($token && $election->voters()->where('token', $token)->exists()) {
                $token = null;
            }

            $mode = ($rawMode === 'offline' || $rawMode === 'tps') ? VotingMode::Offline : VotingMode::Online;

            $election->voters()->create([
                'nim' => $nim,
                'token' => $token ?? $this->electionService->generateUniqueToken($election),
                'voting_mode' => $mode,
                'has_voted' => false,
                'email_status' => EmailStatus::Pending,
            ]);
            $added++;
        }

        $details = [];
        if ($skippedInvalid > 0) {
            $details[] = "{$skippedInvalid} ditolak (bukan mahasiswa TI Aktif)";
        }
        if ($skippedDuplicate > 0) {
            $details[] = "{$skippedDuplicate} duplikat";
        }
        $suffix = $details !== [] ? ' ('.implode(', ', $details).').' : '.';

        return redirect()->route('dashboard.admin.elections.voters.index', $election)->with([
            'type' => $added > 0 ? 'success' : 'warning',
            'message' => "{$added} pemilih TI Aktif berhasil diimpor{$suffix}",
        ]);
    }

    public function syncFromNimRecords(Election $election): RedirectResponse
    {
        $activeRecords = NimRecord::query()
            ->where('status', StudentStatus::Aktif)
            ->orderBy('nim')
            ->pluck('nim');

        $existingNims = $election->voters()->pluck('nim')->flip();
        $added = 0;
        $skippedNonTi = 0;

        foreach ($activeRecords as $nim) {
            $nim = trim((string) $nim);
            if (! $this->electionService->isTiNim($nim)) {
                $skippedNonTi++;

                continue;
            }

            if ($existingNims->has($nim)) {
                continue;
            }

            $election->voters()->create([
                'nim' => $nim,
                'token' => $this->electionService->generateUniqueToken($election),
                'voting_mode' => VotingMode::Online,
                'has_voted' => false,
                'email_status' => EmailStatus::Pending,
            ]);
            $existingNims->put($nim, true);
            $added++;
        }

        $extra = $skippedNonTi > 0 ? " ({$skippedNonTi} NIM non-TI dilewati)" : '';

        return redirect()->route('dashboard.admin.elections.voters.index', $election)->with([
            'type' => $added > 0 ? 'success' : 'warning',
            'message' => "Sinkronisasi selesai: {$added} mahasiswa TI Aktif baru ditambahkan ke DPT{$extra}.",
        ]);
    }

    public function regenerateToken(Election $election, ElectionVoter $voter): RedirectResponse
    {
        abort_unless($voter->election_id === $election->id, 404);

        if ($voter->has_voted) {
            return redirect()->back()->with([
                'type' => 'error',
                'message' => "Token NIM {$voter->nim} tidak dapat di-reset karena sudah digunakan untuk voting.",
            ]);
        }

        $newToken = $this->electionService->generateUniqueToken($election);
        $voter->update([
            'token' => $newToken,
            'email_status' => EmailStatus::Pending,
        ]);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Token baru untuk NIM {$voter->nim} berhasil dibuat ({$newToken}). Status email direset ke Pending.",
        ]);
    }

    public function toggleMode(Election $election, ElectionVoter $voter): RedirectResponse
    {
        abort_unless($voter->election_id === $election->id, 404);

        if ($voter->has_voted) {
            return redirect()->back()->with([
                'type' => 'error',
                'message' => "Mode memilih NIM {$voter->nim} tidak dapat diubah karena sudah melakukan voting.",
            ]);
        }

        $nextMode = $voter->voting_mode === VotingMode::Offline
            ? VotingMode::Online
            : VotingMode::Offline;

        $voter->update(['voting_mode' => $nextMode]);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Mode memilih NIM {$voter->nim} diubah menjadi {$nextMode->label()}.",
        ]);
    }

    public function sendToken(Election $election, ElectionVoter $voter): RedirectResponse
    {
        abort_unless($voter->election_id === $election->id, 404);

        if ($eligibilityError = $this->electionService->validateEligibleTiVoter($voter->nim)) {
            $voter->update(['email_status' => EmailStatus::Failed]);

            return redirect()->back()->with([
                'type' => 'error',
                'message' => 'Pengiriman diblokir: '.$eligibilityError,
            ]);
        }

        try {
            Mail::to($voter->nim.'@mail.unej.ac.id')->send(new PemiluTokenMail($election, $voter));
            $voter->update(['email_status' => EmailStatus::Sent]);

            return redirect()->back()->with([
                'type' => 'success',
                'message' => "Token berhasil dikirim ke {$voter->nim}@mail.unej.ac.id.",
            ]);
        } catch (Throwable $e) {
            $voter->update(['email_status' => EmailStatus::Failed]);

            return redirect()->back()->with([
                'type' => 'error',
                'message' => "Gagal mengirim email ke {$voter->nim}@mail.unej.ac.id: ".$e->getMessage(),
            ]);
        }
    }

    public function sendAllPending(Election $election): RedirectResponse
    {
        return $this->sendBatchByStatus($election, EmailStatus::Pending, 'Pending');
    }

    public function sendAllFailed(Election $election): RedirectResponse
    {
        return $this->sendBatchByStatus($election, EmailStatus::Failed, 'Gagal');
    }

    public function exportCsv(Request $request, Election $election, SimpleXlsxExportService $xlsx): StreamedResponse
    {
        abort_unless($request->user()?->canManagePemiluFull(), 403, 'Hanya Admin, BPH Umum, atau BPH Proker Pemilu yang dapat mengekspor DPT.');

        $headers = [
            'No',
            'NIM',
            'Email Kampus',
            'Status Token',
            'Mode Pilih',
            'Status Vote',
            'Channel Vote',
            'Status Email Token',
            'Waktu Vote (WIB)',
        ];

        $rows = [];
        $votedCount = 0;

        $voters = $election->voters()->orderBy('nim')->get();
        foreach ($voters as $index => $voter) {
            if ($voter->has_voted) {
                $votedCount++;
            }

            $rows[] = [
                ['value' => $index + 1, 'type' => 'int'],
                $voter->nim,
                $voter->nim.'@mail.unej.ac.id',
                $voter->has_voted ? '[SUDAH DIPAKAI]' : ($voter->token ? '[TERLINDUNGI]' : '-'),
                $voter->voting_mode?->label() ?? 'Online (Email)',
                $voter->has_voted ? 'Sudah Memilih' : 'Belum Memilih',
                $voter->vote_channel ?: '-',
                $voter->email_status?->label() ?? 'Pending',
                $voter->voted_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-',
            ];
        }

        $totalRow = array_fill(0, count($headers), '');
        $totalRow[1] = 'TOTAL DPT: '.count($rows).' Pemilih';
        $totalRow[5] = 'Sudah Memilih: '.$votedCount;

        return $xlsx->download(
            filename: "dpt-pemilu-{$election->year}.xlsx",
            sheetTitle: "DPT Pemilu {$election->year}",
            reportHeading: "DAFTAR PEMILIH TETAP (DPT) PEMILU HIMATIF {$election->year}",
            metaLines: [
                'Diekspor pada: '.now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                'Ringkasan: '.count($rows).' Pemilih Terdaftar | '.$votedCount.' Sudah Memilih',
            ],
            headers: $headers,
            rows: $rows,
            totalRow: $totalRow,
        );
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['nim', 'token', 'mode']);
            fputcsv($handle, ['242410102001', '', 'online']);
            fputcsv($handle, ['242410102002', 'CUSTOM01', 'offline']);
            fclose($handle);
        }, 'template-dpt-pemilu.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(Election $election, ElectionVoter $voter): RedirectResponse
    {
        abort_unless($voter->election_id === $election->id, 404);

        if ($voter->has_voted) {
            return redirect()->back()->with([
                'type' => 'error',
                'message' => "Pemilih NIM {$voter->nim} tidak dapat dihapus karena sudah menggunakan hak pilihnya.",
            ]);
        }

        $election->kiosks()->where('active_voter_id', $voter->id)->update([
            'active_voter_id' => null,
            'unlocked_at' => null,
            'expires_at' => null,
        ]);

        $voter->delete();

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Pemilih berhasil dihapus.',
        ]);
    }

    public function bulkDestroySelected(Request $request, Election $election): RedirectResponse
    {
        $validated = $request->validate([
            'voter_ids' => ['required', 'array', 'min:1'],
            'voter_ids.*' => ['integer'],
        ], [
            'voter_ids.required' => 'Pilih minimal satu pemilih terlebih dahulu.',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['voter_ids'])));

        $voters = $election->voters()->whereIn('id', $ids)->get();
        $unvotedIds = $voters->where('has_voted', false)->pluck('id')->all();
        $skippedCount = $voters->where('has_voted', true)->count();

        if ($unvotedIds !== []) {
            $election->kiosks()->whereIn('active_voter_id', $unvotedIds)->update([
                'active_voter_id' => null,
                'unlocked_at' => null,
                'expires_at' => null,
            ]);
            $deletedCount = $election->voters()->whereIn('id', $unvotedIds)->delete();
        } else {
            $deletedCount = 0;
        }

        $skippedText = $skippedCount > 0 ? " ({$skippedCount} dilewati karena sudah melakukan voting)" : '';

        return redirect()->route('dashboard.admin.elections.voters.index', $election)->with([
            'type' => $deletedCount > 0 ? 'success' : 'warning',
            'message' => "{$deletedCount} pemilih terpilih berhasil dihapus{$skippedText}.",
        ]);
    }

    public function destroyUnvoted(Election $election): RedirectResponse
    {
        $unvotedIds = $election->voters()->where('has_voted', false)->pluck('id')->all();

        if ($unvotedIds === []) {
            return redirect()->route('dashboard.admin.elections.voters.index', $election)->with([
                'type' => 'info',
                'message' => 'Tidak ada pemilih berstatus Belum Vote yang dapat dihapus.',
            ]);
        }

        $election->kiosks()->whereIn('active_voter_id', $unvotedIds)->update([
            'active_voter_id' => null,
            'unlocked_at' => null,
            'expires_at' => null,
        ]);

        $deletedCount = $election->voters()->whereIn('id', $unvotedIds)->delete();

        return redirect()->route('dashboard.admin.elections.voters.index', $election)->with([
            'type' => 'success',
            'message' => "{$deletedCount} pemilih yang belum melakukan voting berhasil dihapus. Pemilih yang sudah vote tetap aman.",
        ]);
    }

    public function resetAll(Request $request, Election $election): RedirectResponse
    {
        $confirmText = strtoupper(trim((string) $request->input('confirm_text', '')));
        if ($confirmText !== 'RESET') {
            return redirect()->route('dashboard.admin.elections.voters.index', $election)->with([
                'type' => 'error',
                'message' => 'Konfirmasi tidak valid. Ketik RESET untuk menghapus seluruh daftar pemilih.',
            ]);
        }

        $deletedCount = DB::transaction(function () use ($election): int {
            $election->kiosks()->update([
                'active_voter_id' => null,
                'unlocked_at' => null,
                'expires_at' => null,
            ]);

            $election->ballots()->delete();

            return $election->voters()->delete();
        });

        ActivityLogger::record(
            'election_voters.reset_all',
            "Mereset seluruh DPT Pemilu {$election->year} ({$deletedCount} pemilih dihapus).",
            $election,
            ['deleted_count' => $deletedCount]
        );

        return redirect()->route('dashboard.admin.elections.voters.index', $election)->with([
            'type' => 'success',
            'message' => "Seluruh daftar pemilih ({$deletedCount} data) pada periode Pemilu {$election->year} berhasil direset.",
        ]);
    }

    private function sendBatchByStatus(Election $election, EmailStatus $status, string $label): RedirectResponse
    {
        $result = $this->electionService->sendOnlineBatchByStatus($election, $status);
        $sent = $result['sent'];
        $failed = $result['failed'];
        $blocked = $result['blocked'];

        $blockedText = $blocked > 0 ? ", {$blocked} diblokir (bukan TI Aktif)" : '';

        return redirect()->back()->with([
            'type' => ($failed > 0 || $blocked > 0) ? 'warning' : 'success',
            'message' => "Pengiriman batch Online ({$label}) selesai: {$sent} terkirim, {$failed} gagal{$blockedText}. Pemilih Offline otomatis dilewati.",
        ]);
    }
}
