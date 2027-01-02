<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Services\ElectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ElectionCandidateController extends Controller
{
    public function index(Request $request, Election $election): View
    {
        $query = $election->candidates()->orderBy('nomor_urut');

        if ($request->user()?->canViewPemiluResults()) {
            $query->withCount('ballots');
        }

        $candidates = $query->get();

        $nextNomorUrut = ((int) $election->candidates()->max('nomor_urut')) + 1;

        return view('dashboard.admin.elections.candidates', compact(
            'election',
            'candidates',
            'nextNomorUrut'
        ));
    }

    public function store(Request $request, Election $election): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_urut' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('election_candidates', 'nomor_urut')->where('election_id', $election->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'nim' => [
                'required',
                'string',
                'max:32',
                Rule::unique('election_candidates', 'nim')->where('election_id', $election->id),
            ],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'visi' => ['required', 'string'],
            'misi_text' => ['nullable', 'string'],
        ], [
            'nomor_urut.unique' => 'Nomor urut kandidat sudah digunakan pada periode pemilu ini.',
            'nim.required' => 'NIM kandidat wajib diisi.',
            'nim.unique' => 'NIM kandidat sudah terdaftar pada periode pemilu ini.',
            'visi.required' => 'Visi kandidat wajib diisi.',
        ]);

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('pemilu/candidates', 'public')
            : null;

        $election->candidates()->create([
            'nomor_urut' => (int) $validated['nomor_urut'],
            'nama' => trim($validated['nama']),
            'nim' => trim($validated['nim']),
            'photo' => $photoPath,
            'visi' => trim($validated['visi']),
            'misi' => $this->parseMisi($validated['misi_text'] ?? ''),
        ]);

        return redirect()->route('dashboard.admin.elections.candidates.index', $election)->with([
            'type' => 'success',
            'message' => 'Kandidat berhasil ditambahkan.',
        ]);
    }

    public function update(Request $request, Election $election, ElectionCandidate $candidate): RedirectResponse
    {
        abort_unless($candidate->election_id === $election->id, 404);

        $validated = $request->validate([
            'nomor_urut' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('election_candidates', 'nomor_urut')
                    ->where('election_id', $election->id)
                    ->ignore($candidate->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'nim' => [
                'required',
                'string',
                'max:32',
                Rule::unique('election_candidates', 'nim')
                    ->where('election_id', $election->id)
                    ->ignore($candidate->id),
            ],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'visi' => ['required', 'string'],
            'misi_text' => ['nullable', 'string'],
        ], [
            'nomor_urut.unique' => 'Nomor urut kandidat sudah digunakan pada periode pemilu ini.',
            'nim.required' => 'NIM kandidat wajib diisi.',
            'nim.unique' => 'NIM kandidat sudah terdaftar pada periode pemilu ini.',
            'visi.required' => 'Visi kandidat wajib diisi.',
        ]);

        $photoPath = $candidate->photo;
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('pemilu/candidates', 'public');
        }

        $candidate->update([
            'nomor_urut' => (int) $validated['nomor_urut'],
            'nama' => trim($validated['nama']),
            'nim' => trim($validated['nim']),
            'photo' => $photoPath,
            'visi' => trim($validated['visi']),
            'misi' => $this->parseMisi($validated['misi_text'] ?? ''),
        ]);

        return redirect()->route('dashboard.admin.elections.candidates.index', $election)->with([
            'type' => 'success',
            'message' => 'Data kandidat berhasil diperbarui.',
        ]);
    }

    public function destroy(Request $request, Election $election, ElectionCandidate $candidate, ElectionService $electionService): RedirectResponse
    {
        abort_unless($candidate->election_id === $election->id, 404);
        abort_unless($request->user()?->canManagePemiluFull(), 403, 'Hanya Admin, BPH Umum, atau BPH Proker Pemilu yang dapat menghapus kandidat.');

        if ($candidate->ballots()->exists()) {
            return redirect()->route('dashboard.admin.elections.candidates.index', $election)->with([
                'type' => 'error',
                'message' => 'Kandidat tidak dapat dihapus karena sudah memiliki surat suara.',
            ]);
        }

        if ($electionService->getPhase($election) !== 'notstarted') {
            return redirect()->route('dashboard.admin.elections.candidates.index', $election)->with([
                'type' => 'error',
                'message' => 'Kandidat hanya dapat dihapus sebelum periode kampanye/voting dimulai.',
            ]);
        }

        if ($candidate->photo) {
            Storage::disk('public')->delete($candidate->photo);
        }

        $candidate->delete();

        return redirect()->route('dashboard.admin.elections.candidates.index', $election)->with([
            'type' => 'success',
            'message' => 'Kandidat berhasil dihapus.',
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function parseMisi(string $misiText): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $misiText) ?: []),
            fn (string $line): bool => $line !== ''
        ));
    }
}
