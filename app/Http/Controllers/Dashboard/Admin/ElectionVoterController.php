<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\EmailStatus;
use App\Http\Controllers\Controller;
use App\Mail\PemiluTokenMail;
use App\Models\Election;
use App\Models\ElectionVoter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class ElectionVoterController extends Controller
{
    public function index(Request $request, Election $election): View
    {
        $search = trim((string) $request->query('q', ''));
        $votedFilter = $request->query('voted');

        $voters = $election->voters()
            ->when($search !== '', fn ($q) => $q->where('nim', 'like', "%{$search}%"))
            ->when($votedFilter === '1', fn ($q) => $q->where('has_voted', true))
            ->when($votedFilter === '0', fn ($q) => $q->where('has_voted', false))
            ->orderBy('nim')
            ->paginate(25)
            ->withQueryString();

        return view('dashboard.admin.elections.voters', compact('election', 'voters', 'search', 'votedFilter'));
    }

    public function store(Request $request, Election $election): RedirectResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:32'],
        ]);

        $nim = trim($validated['nim']);
        if ($election->voters()->where('nim', $nim)->exists()) {
            return redirect()->back()->with([
                'type' => 'error',
                'message' => "NIM {$nim} sudah terdaftar sebagai pemilih.",
            ]);
        }

        $election->voters()->create([
            'nim' => $nim,
            'token' => $this->generateUniqueToken($election),
            'has_voted' => false,
            'email_status' => EmailStatus::Pending,
        ]);

        return redirect()->route('dashboard.admin.elections.voters.index', $election)->with([
            'type' => 'success',
            'message' => "Pemilih NIM {$nim} berhasil ditambahkan.",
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

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $delimiter = str_contains($line, ';') ? ';' : ',';
            $cols = str_getcsv($line, $delimiter);
            $nim = trim((string) ($cols[0] ?? ''));

            if ($nim === '' || strtolower($nim) === 'nim') {
                continue;
            }

            if ($election->voters()->where('nim', $nim)->exists()) {
                continue;
            }

            $election->voters()->create([
                'nim' => $nim,
                'token' => $this->generateUniqueToken($election),
                'has_voted' => false,
                'email_status' => EmailStatus::Pending,
            ]);
            $added++;
        }

        return redirect()->route('dashboard.admin.elections.voters.index', $election)->with([
            'type' => 'success',
            'message' => "{$added} pemilih berhasil diimpor.",
        ]);
    }

    public function sendToken(Election $election, ElectionVoter $voter): RedirectResponse
    {
        abort_unless($voter->election_id === $election->id, 404);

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
        $pendingVoters = $election->voters()
            ->where('email_status', EmailStatus::Pending)
            ->get();

        $sent = 0;
        $failed = 0;

        foreach ($pendingVoters as $voter) {
            try {
                Mail::to($voter->nim.'@mail.unej.ac.id')->send(new PemiluTokenMail($election, $voter));
                $voter->update(['email_status' => EmailStatus::Sent]);
                $sent++;
            } catch (Throwable) {
                $voter->update(['email_status' => EmailStatus::Failed]);
                $failed++;
            }
        }

        return redirect()->back()->with([
            'type' => $failed > 0 ? 'warning' : 'success',
            'message' => "Pengiriman selesai: {$sent} terkirim, {$failed} gagal.",
        ]);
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

    private function generateUniqueToken(Election $election): string
    {
        do {
            $token = Str::upper(Str::random(8));
        } while ($election->voters()->where('token', $token)->exists());

        return $token;
    }
}
