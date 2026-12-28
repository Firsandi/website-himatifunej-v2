<?php

namespace Database\Seeders;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class QaDummyAccountsSeeder extends Seeder
{
    public const array DUMMY_NIMS = [
        '992410100001',
        '992510100002',
        '992410100003',
        '992510100004',
        '992310100005',
    ];

    public function run(): void
    {
        $activePeriod = Period::query()->where('is_active', true)->first()
            ?? Period::query()->orderByDesc('slug')->first();

        if (! $activePeriod) {
            $this->command?->warn('Tidak ada periode aktif. Jalankan DatabaseSeeder terlebih dahulu.');

            return;
        }

        $previousPeriods = Period::query()
            ->where('id', '!=', $activePeriod->id)
            ->get()
            ->filter(fn (Period $p): bool => ($p->startYear() ?? 0) < ($activePeriod->startYear() ?? PHP_INT_MAX))
            ->sortByDesc(fn (Period $p): int => $p->startYear() ?? 0)
            ->values();

        $previousPeriod = $previousPeriods->get(0);
        $olderPeriod = $previousPeriods->get(1);

        $bph = Division::query()
            ->where('slug', 'badan-pengurus-harian')
            ->orWhere('short_name', 'BPH')
            ->first();

        $mediatek = Division::query()
            ->where('slug', 'media-teknologi')
            ->orWhere('short_name', 'MEDIATEK')
            ->first();

        $medsos = Division::query()
            ->where('slug', 'media-sosial')
            ->orWhere('name', 'Media Sosial')
            ->first();

        $psdm = Division::query()
            ->where('slug', 'pengembangan-sumber-daya-mahasiswa')
            ->orWhere('short_name', 'PSDM')
            ->first();

        // 1. Dummy A: Kadiv Media & Teknologi (akses penuh PEMTEK, Medfo, Pemilu, E-Sertifikat, Forms, Mode Pantau Plotting)
        $dummyA = User::query()->updateOrCreate(
            ['nim' => '992410100001'],
            [
                'role' => UserRole::Pengurus,
                'name' => 'QA PEMTEK & Mediatek',
                'email' => '992410100001@mail.unej.ac.id',
                'password' => Hash::make('HimatifQa123'),
                'year_entry' => 2024,
                'is_active' => true,
                'must_change_password' => false,
                'onboarded_at' => now(),
                'tour_completed_at' => now(),
                'password_set_at' => now(),
            ]
        );

        PeriodUser::query()->updateOrCreate(
            ['period_id' => $activePeriod->id, 'user_id' => $dummyA->id],
            [
                'division_id' => $mediatek?->id,
                'position' => DivisionPosition::KepalaDivisi,
                'sort_order' => 99,
            ]
        );

        // 2. Dummy B: Pengurus Operasional Periode ke-2 (Plotting mandiri, Jobdesk, Review Medsos, Onboarding/Tour)
        $dummyB = User::query()->updateOrCreate(
            ['nim' => '992510100002'],
            [
                'role' => UserRole::Pengurus,
                'name' => 'QA Pengurus Operasional',
                'email' => '992510100002@mail.unej.ac.id',
                'password' => Hash::make('HimatifQa123'),
                'year_entry' => 2025,
                'is_active' => true,
                'must_change_password' => false,
                'onboarded_at' => null,
                'tour_completed_at' => null,
                'password_set_at' => now(),
            ]
        );

        if ($previousPeriod) {
            PeriodUser::query()->updateOrCreate(
                ['period_id' => $previousPeriod->id, 'user_id' => $dummyB->id],
                [
                    'division_id' => $medsos?->id,
                    'position' => DivisionPosition::Anggota,
                    'sort_order' => 99,
                ]
            );
        }

        PeriodUser::query()->updateOrCreate(
            ['period_id' => $activePeriod->id, 'user_id' => $dummyB->id],
            [
                'division_id' => $medsos?->id,
                'position' => DivisionPosition::Anggota,
                'sort_order' => 99,
            ]
        );

        // 3. Dummy C: BPH Inti (Ketua Umum — akses penuh aksi Panel Plotting + ACC Final Publikasi BPH Umum)
        $dummyC = User::query()->updateOrCreate(
            ['nim' => '992410100003'],
            [
                'role' => UserRole::Pengurus,
                'name' => 'QA BPH Inti (Ketum)',
                'email' => '992410100003@mail.unej.ac.id',
                'password' => Hash::make('HimatifQa123'),
                'year_entry' => 2024,
                'is_active' => true,
                'must_change_password' => false,
                'onboarded_at' => now(),
                'tour_completed_at' => now(),
                'password_set_at' => now(),
            ]
        );

        PeriodUser::query()->updateOrCreate(
            ['period_id' => $activePeriod->id, 'user_id' => $dummyC->id],
            [
                'division_id' => $bph?->id,
                'position' => DivisionPosition::KetuaUmum,
                'sort_order' => 99,
            ]
        );

        // 4. Dummy D: Panitia Eksternal (Portal 4 menu terisolasi pada 1 proker aktif)
        $dummyD = User::query()->updateOrCreate(
            ['nim' => '992510100004'],
            [
                'role' => UserRole::External,
                'name' => 'QA Panitia Eksternal',
                'email' => '992510100004@mail.unej.ac.id',
                'password' => Hash::make('HimatifQa123'),
                'year_entry' => 2025,
                'is_active' => true,
                'must_change_password' => false,
                'onboarded_at' => now(),
                'tour_completed_at' => now(),
                'password_set_at' => now(),
            ]
        );

        $sampleProker = Proker::query()
            ->where('period_id', $activePeriod->id)
            ->where('status', true)
            ->orderBy('id')
            ->first()
            ?? Proker::query()->where('period_id', $activePeriod->id)->orderBy('id')->first();
        $sampleSie = ProkerDivision::query()
            ->where('is_bph_proker', false)
            ->whereNull('proker_id')
            ->orderBy('id')
            ->first();

        if ($sampleProker && $sampleSie) {
            ProkerUser::query()->updateOrCreate(
                ['proker_id' => $sampleProker->id, 'user_id' => $dummyD->id],
                [
                    'proker_division_id' => $sampleSie->id,
                    'level' => ProkerMemberLevel::Anggota,
                    'status' => ProkerAssignmentStatus::Ditetapkan,
                    'assigned_by' => 'external',
                ]
            );
        }

        // 5. Dummy E: Pengurus Periode ke-3 (dikecualikan otomatis dari plotting mandiri)
        $dummyE = User::query()->updateOrCreate(
            ['nim' => '992310100005'],
            [
                'role' => UserRole::Pengurus,
                'name' => 'QA Pengurus Periode 3',
                'email' => '992310100005@mail.unej.ac.id',
                'password' => Hash::make('HimatifQa123'),
                'year_entry' => 2023,
                'is_active' => true,
                'must_change_password' => false,
                'onboarded_at' => now(),
                'tour_completed_at' => now(),
                'password_set_at' => now(),
            ]
        );

        foreach (array_filter([$olderPeriod, $previousPeriod, $activePeriod]) as $p) {
            PeriodUser::query()->updateOrCreate(
                ['period_id' => $p->id, 'user_id' => $dummyE->id],
                [
                    'division_id' => $psdm?->id ?? $medsos?->id,
                    'position' => DivisionPosition::Anggota,
                    'sort_order' => 99,
                ]
            );
        }

        $this->command?->info('5 akun dummy QA berhasil disiapkan (Password semua: HimatifQa123):');
        $this->command?->line('  [1] QA PEMTEK & Mediatek    -> NIM: 992410100001');
        $this->command?->line('  [2] QA Pengurus Operasional -> NIM: 992510100002');
        $this->command?->line('  [3] QA BPH Inti (Ketum)     -> NIM: 992410100003');
        $this->command?->line('  [4] QA Panitia Eksternal    -> NIM: 992510100004');
        $this->command?->line('  [5] QA Pengurus Periode 3   -> NIM: 992310100005');
        $this->command?->line('Jalankan "php artisan qa:cleanup-dummies" untuk menghapus bersih setelah selesai testing.');
    }
}
