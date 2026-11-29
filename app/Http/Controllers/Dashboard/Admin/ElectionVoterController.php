<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\EmailStatus;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Mail\PemiluTokenMail;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\NimRecord;
use App\Services\ElectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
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

        $voters = $election->voters()
            ->when($search !== '', fn ($q) => $q->where('nim', 'like', "%{$search}%"))
            ->when($votedFilter === '1', fn ($q) => $q->where('has_voted', true))
            ->when($votedFilter === '0', fn ($q) => $q->where('has_voted', false))
            ->when(in_array($emailFilter, ['0', '1', '2'], true), fn ($q) => $q->where('email_status', (int) $emailFilter))
            ->orderBy('nim')
            ->paginate(25)
            ->withQueryString();

        $stats = [
            'total' => $election->voters()->count(),
            'voted' => $election->voters()->where('has_voted', true)->count(),
            'pending' => $election->voters()->where('email_status', EmailStatus::Pending)->count(),
            'sent' => $election->voters()->where('email_status', EmailStatus::Sent)->count(),
            'failed' => $election->voters()->where('email_status', EmailStatus::Failed)->count(),
        ];

        return view('dashboard.admin.elections.voters', compact(
            'election',
            'voters',
            'search',
            'votedFilter',
            'emailFilter',
            'stats'
        ));
    }

    public function store(Request $request, Election $election): RedirectResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:32'],
            'token' => ['nullable', 'string', 'alpha_num', 'min:6', 'max:16'],
            'send_email' => ['nullable', 'boolean'],
        ], [
            'token.alpha_num' => 'Token custom hanya boleh berisi huruf dan angka.',
            'token.min' => 'Token custom minimal 6 karakter.',
            'token.max' => 'Token custom maksimal 16 karakter.',
        ]);

        $nim = trim($validated['nim']);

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
            'token' => $customToken ?? $this->generateUniqueToken($election),
            'has_voted' => false,
            'email_status' => EmailStatus::Pending,
        ]);

        if ($request->boolean('send_email')) {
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

            $token = $rawToken !== '' && preg_match('/^[A-Za-z0-9]{6,16}$/', $rawToken) === 1
                ? Str::upper($rawToken)
                : null;

            if ($token && $election->voters()->where('token', $token)->exists()) {
                $token = null;
            }

            $election->voters()->create([
                'nim' => $nim,
                'token' => $token ?? $this->generateUniqueToken($election),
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
                'token' => $this->generateUniqueToken($election),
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

        $newToken = $this->generateUniqueToken($election);
        $voter->update([
            'token' => $newToken,
            'email_status' => EmailStatus::Pending,
        ]);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Token baru untuk NIM {$voter->nim} berhasil dibuat ({$newToken}). Status email direset ke Pending.",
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

    public function exportCsv(Election $election): StreamedResponse
    {
        $fileName = "dpt-pemilu-{$election->year}.csv";

        return response()->streamDownload(function () use ($election): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['nim', 'email', 'token', 'status_vote', 'status_email', 'waktu_vote']);

            $election->voters()->orderBy('nim')->chunk(200, function ($voters) use ($handle): void {
                foreach ($voters as $voter) {
                    fputcsv($handle, [
                        $voter->nim,
                        $voter->nim.'@mail.unej.ac.id',
                        $voter->token,
                        $voter->has_voted ? 'Sudah Vote' : 'Belum Vote',
                        $voter->email_status?->label() ?? 'Pending',
                        $voter->voted_at?->format('Y-m-d H:i:s') ?? '-',
                    ]);
                }
            });

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['nim', 'token']);
            fputcsv($handle, ['242410102001', '']);
            fputcsv($handle, ['242410102002', 'CUSTOM01']);
            fclose($handle);
        }, 'template-dpt-pemilu.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(Election $election, ElectionVoter $voter): RedirectResponse
    {
        abort_unless($voter->election_id === $election->id, 404);
        $voter->delete();

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Pemilih berhasil dihapus.',
        ]);
    }

    private function sendBatchByStatus(Election $election, EmailStatus $status, string $label): RedirectResponse
    {
        $targets = $election->voters()
            ->where('email_status', $status)
            ->get();

        $sent = 0;
        $failed = 0;
        $blocked = 0;

        foreach ($targets as $voter) {
            if ($this->electionService->validateEligibleTiVoter($voter->nim) !== null) {
                $voter->update(['email_status' => EmailStatus::Failed]);
                $blocked++;

                continue;
            }

            try {
                Mail::to($voter->nim.'@mail.unej.ac.id')->send(new PemiluTokenMail($election, $voter));
                $voter->update(['email_status' => EmailStatus::Sent]);
                $sent++;
            } catch (Throwable) {
                $voter->update(['email_status' => EmailStatus::Failed]);
                $failed++;
            }
        }

        $blockedText = $blocked > 0 ? ", {$blocked} diblokir (bukan TI Aktif)" : '';

        return redirect()->back()->with([
            'type' => ($failed > 0 || $blocked > 0) ? 'warning' : 'success',
            'message' => "Pengiriman batch ({$label}) selesai: {$sent} terkirim, {$failed} gagal{$blockedText}.",
        ]);
    }

    private function generateUniqueToken(Election $election): string
    {
        do {
            $token = Str::upper(Str::random(8));
        } while ($election->voters()->where('token', $token)->exists());

        return $token;
    }
}
