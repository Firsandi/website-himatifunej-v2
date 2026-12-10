<?php

namespace Database\Seeders;

use App\Enums\DivisionPosition;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class QaDummyAccountsSeeder extends Seeder
{
    public const array DUMMY_NIMS = [
        '992410100001',
        '992510100002',
    ];

    public function run(): void
    {
        $activePeriod = Period::query()->where('is_active', true)->first()
            ?? Period::query()->orderByDesc('slug')->first();

        if (! $activePeriod) {
            $this->command?->warn('Tidak ada periode aktif. Jalankan DatabaseSeeder terlebih dahulu.');

            return;
        }

        $previousPeriod = Period::query()
            ->where('id', '!=', $activePeriod->id)
            ->get()
            ->filter(fn (Period $p): bool => ($p->startYear() ?? 0) < ($activePeriod->startYear() ?? PHP_INT_MAX))
            ->sortByDesc(fn (Period $p): int => $p->startYear() ?? 0)
            ->first();

        $mediatek = Division::query()
            ->where('slug', 'media-teknologi')
            ->orWhere('short_name', 'MEDIATEK')
            ->first();

        $medsos = Division::query()
            ->where('slug', 'media-sosial')
            ->orWhere('name', 'Media Sosial')
            ->first();

        // 1. Dummy A: BPH Umum + Kadiv Media & Teknologi (akses penuh PEMTEK + Plotting BPH + ACC Publikasi)
        $dummyA = User::query()->updateOrCreate(
            ['nim' => '992410100001'],
            [
                'role' => UserRole::Pengurus,
                'name' => 'QA BPH & PEMTEK',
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

        $this->command?->info('2 akun dummy QA berhasil disiapkan:');
        $this->command?->line('  [A] BPH & PEMTEK         -> NIM: 992410100001 | Pass: HimatifQa123');
        $this->command?->line('  [B] Pengurus Operasional -> NIM: 992510100002 | Pass: HimatifQa123');
        $this->command?->line('Jalankan "php artisan qa:cleanup-dummies" untuk menghapus bersih setelah selesai testing.');
    }
}
