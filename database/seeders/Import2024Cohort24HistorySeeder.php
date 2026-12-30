<?php

namespace Database\Seeders;

use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Models\Period;
use App\Models\PlottingWindow;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class Import2024Cohort24HistorySeeder extends Seeder
{
    /**
     * Daftar proker dari TIMELINE PROKER.xlsx (sheet "Dasboard Proker", periode 2024/2025)
     * yang diikuti pengurus angkatan 2024 pada periode pertama kepengurusan mereka.
     *
     * @var array<string, array{name: string, slug: string, counts_toward_limit: bool, allows_external: bool}>
     */
    private const array PROKERS = [
        'ithings' => ['name' => 'IThings', 'slug' => 'ithings-2024', 'counts_toward_limit' => true, 'allows_external' => false],
        'sarasehan' => ['name' => 'SARASEHAN', 'slug' => 'sarasehan-2024', 'counts_toward_limit' => true, 'allows_external' => false],
        'itdev' => ['name' => 'ITDEV', 'slug' => 'itdev-2024', 'counts_toward_limit' => true, 'allows_external' => true],
        'kompak' => ['name' => 'KOMPAK', 'slug' => 'kompak-2024', 'counts_toward_limit' => true, 'allows_external' => false],
        'skripsitalk' => ['name' => 'SkripsITalk', 'slug' => 'skripsitalk-2024', 'counts_toward_limit' => true, 'allows_external' => false],
        'tic' => ['name' => 'TIC', 'slug' => 'tic-2024', 'counts_toward_limit' => true, 'allows_external' => true],
        'tit' => ['name' => 'Talk in Tech (TIT)', 'slug' => 'talk-in-tech-2024', 'counts_toward_limit' => true, 'allows_external' => true],
        'diesgreet' => ['name' => 'DIESGREET', 'slug' => 'diesgreet-2024', 'counts_toward_limit' => true, 'allows_external' => true],
        'soerabaja' => ['name' => 'Pelatihan Soerabaja', 'slug' => 'pelatihan-soerabaja-2024', 'counts_toward_limit' => true, 'allows_external' => false],
        'itec' => ['name' => 'ITEC', 'slug' => 'itec-2024', 'counts_toward_limit' => true, 'allows_external' => true],
        'welses' => ['name' => 'Welses', 'slug' => 'welses-2024', 'counts_toward_limit' => true, 'allows_external' => false],
        'makrab' => ['name' => 'MAKRAB', 'slug' => 'makrab-2024', 'counts_toward_limit' => false, 'allows_external' => false],
        'pemilu' => ['name' => 'PEMILU', 'slug' => 'pemilu-2024', 'counts_toward_limit' => true, 'allows_external' => false],
        'mubes' => ['name' => 'MUBES TI', 'slug' => 'mubes-2024', 'counts_toward_limit' => true, 'allows_external' => false],
        'oprec' => ['name' => 'OPREC', 'slug' => 'oprec-2024', 'counts_toward_limit' => true, 'allows_external' => false],
        'cod' => ['name' => 'COD', 'slug' => 'cod-2024', 'counts_toward_limit' => true, 'allows_external' => false],
    ];

    /**
     * Matriks kepanitiaan khusus pengurus angkatan 2024 pada periode 2024 / 2025
     * dari sheet "Dasboard Proker" (TIMELINE PROKER.xlsx).
     *
     * @var array<string, array<string, string>>
     */
    private const array MATRIX = [
        'Ridho Rizky Prasetyo' => ['ithings' => 'Produksi', 'itdev' => 'Bendahara', 'skripsitalk' => 'Sekretaris', 'soerabaja' => 'Logistik', 'itec' => 'Acara', 'welses' => 'Acara', 'makrab' => 'Logistik'],
        'Sinta Aulia Wardani' => ['itdev' => 'PDD', 'kompak' => 'Acara', 'skripsitalk' => 'CO Logistik', 'tic' => 'Sekretaris', 'makrab' => 'Logistik', 'pemilu' => 'CO Acara'],
        'Raditya Fansa Nabiha' => ['itdev' => 'Acara', 'kompak' => 'Sekretaris', 'tit' => 'KSK', 'diesgreet' => 'Acara', 'itec' => 'Bendahara', 'makrab' => 'Logistik'],
        'Aulya Nurillah Rahma' => ['ithings' => 'Marketing', 'skripsitalk' => 'Humas', 'tit' => 'Acara', 'itec' => 'Acara', 'welses' => 'Sekretaris', 'makrab' => 'CO Acara', 'pemilu' => 'Humas', 'oprec' => 'Bendahara', 'cod' => 'Ketua'],
        'Najwa Dzakirah Fadiyah' => ['ithings' => 'Bendahara', 'sarasehan' => 'Humas', 'tic' => 'Acara', 'soerabaja' => 'Sekretaris', 'welses' => 'CO Acara', 'makrab' => 'Logistik', 'pemilu' => 'Bendahara'],
        'Firsandi Andraw Febriansyah' => ['sarasehan' => 'Logistik', 'itdev' => 'Humas', 'soerabaja' => 'Bendahara', 'itec' => 'Humas', 'welses' => 'Bendahara', 'pemilu' => 'CO Logistik'],
        'Alwin Ghazali' => ['ithings' => 'Marketing', 'sarasehan' => 'Ketua', 'kompak' => 'Humas', 'tic' => 'Humas', 'tit' => 'Humas', 'soerabaja' => 'CO Logistik', 'welses' => 'CO Logistik', 'mubes' => 'Sekretaris'],
        'Tia Raisya Akni' => ['itdev' => 'Acara', 'skripsitalk' => 'Logistik', 'tic' => 'Acara', 'diesgreet' => 'Sekretaris', 'soerabaja' => 'Acara', 'pemilu' => 'PDD', 'mubes' => 'Bendahara', 'cod' => 'Bendahara'],
        'Dina Trisnawati' => ['sarasehan' => 'Logistik', 'kompak' => 'Bendahara', 'tic' => 'Humas', 'tit' => 'Bendahara', 'diesgreet' => 'Humas', 'itec' => 'KSK'],
        "Dimas Rofi' Purnomo" => ['ithings' => 'Produksi', 'sarasehan' => 'Bendahara', 'itdev' => 'Logistik', 'skripsitalk' => 'Humas', 'itec' => 'Sekretaris', 'makrab' => 'Humas', 'pemilu' => 'Humas', 'cod' => 'Sekretaris'],
        'Meidhita Faulina' => ['sarasehan' => 'Sekretaris', 'kompak' => 'PDD', 'skripsitalk' => 'Bendahara', 'tit' => 'KSK', 'diesgreet' => 'Humas', 'soerabaja' => 'Acara'],
        'Rossalinda Dewi Angely' => ['itdev' => 'Sekretaris', 'tit' => 'CO PDD', 'diesgreet' => 'CO PDD', 'itec' => 'Humas', 'welses' => 'CO PDD', 'makrab' => 'Bendahara'],
        'M. Bintang Royyan' => ['ithings' => 'PDD', 'itdev' => 'CO PDD', 'kompak' => 'PDD', 'tic' => 'Bendahara', 'diesgreet' => 'Logistik', 'welses' => 'Acara', 'makrab' => 'Acara', 'pemilu' => 'Logistik'],
    ];

    public function run(): void
    {
        $period = Period::query()
            ->where('slug', '2024')
            ->orWhere('name', 'like', '%2024 / 2025%')
            ->first();

        if (! $period) {
            $period = Period::query()->create([
                'name' => 'HIMATIF PERIODE 2024 / 2025',
                'slug' => '2024',
                'is_active' => false,
            ]);
        }

        PlottingWindow::query()->updateOrCreate(
            ['period_id' => $period->id],
            [
                'is_open' => false,
                'is_finalized' => true,
                'max_same_division' => 2,
                'min_prokers' => 5,
                'max_prokers' => 8,
                'count_bph_proker_toward_limit' => true,
            ]
        );

        $presetDivisions = ProkerDivision::query()
            ->whereNull('proker_id')
            ->get()
            ->keyBy('slug');

        $ketuaDiv = $presetDivisions->get('ketua-panitia')
            ?? ProkerDivision::query()->create(['name' => 'Ketua Panitia', 'slug' => 'ketua-panitia', 'is_bph_proker' => true, 'is_active' => true, 'sort_order' => 1]);
        $sekreDiv = $presetDivisions->get('sekretaris')
            ?? ProkerDivision::query()->create(['name' => 'Sekretaris', 'slug' => 'sekretaris', 'is_bph_proker' => true, 'is_active' => true, 'sort_order' => 2]);
        $bendaDiv = $presetDivisions->get('bendahara')
            ?? ProkerDivision::query()->create(['name' => 'Bendahara', 'slug' => 'bendahara', 'is_bph_proker' => true, 'is_active' => true, 'sort_order' => 3]);
        $acaraDiv = $presetDivisions->get('sie-acara')
            ?? ProkerDivision::query()->create(['name' => 'SIE. Acara', 'slug' => 'sie-acara', 'is_bph_proker' => false, 'is_active' => true, 'sort_order' => 4]);
        $humasDiv = $presetDivisions->get('sie-humas')
            ?? ProkerDivision::query()->create(['name' => 'SIE. Humas', 'slug' => 'sie-humas', 'is_bph_proker' => false, 'is_active' => true, 'sort_order' => 5]);
        $pddDiv = $presetDivisions->get('sie-pdd')
            ?? ProkerDivision::query()->create(['name' => 'SIE. Publikasi, Dekorasi & Dokumentasi', 'slug' => 'sie-pdd', 'is_bph_proker' => false, 'is_active' => true, 'sort_order' => 6]);
        $perkapDiv = $presetDivisions->get('sie-perlengkapan')
            ?? ProkerDivision::query()->create(['name' => 'SIE. Perlengkapan', 'slug' => 'sie-perlengkapan', 'is_bph_proker' => false, 'is_active' => true, 'sort_order' => 7]);

        $masterProkers = Proker::query()
            ->where(function ($q) use ($period): void {
                $q->whereNull('period_id')->orWhere('period_id', '!=', $period->id);
            })
            ->whereNotNull('logo')
            ->get(['name', 'logo', 'division_id'])
            ->keyBy(fn (Proker $p): string => $this->normalizeName($p->name));

        $prokerModels = [];
        foreach (self::PROKERS as $key => $meta) {
            $master = $masterProkers->get($this->normalizeName($meta['name']));

            $prokerModels[$key] = Proker::query()->updateOrCreate(
                ['slug' => $meta['slug']],
                [
                    'period_id' => $period->id,
                    'division_id' => $master?->division_id,
                    'name' => $meta['name'],
                    'logo' => $master?->logo,
                    'description' => "Arsip riwayat kepanitiaan {$meta['name']} pada periode {$period->name}.",
                    'status' => false,
                    'is_self_plotting_open' => false,
                    'allows_external_committee' => $meta['allows_external'],
                    'counts_toward_plotting_limit' => $meta['counts_toward_limit'],
                ]
            );
        }

        $usersByName = User::query()
            ->get(['id', 'name', 'nim', 'phone'])
            ->keyBy(fn (User $u): string => $this->normalizeName($u->name));

        $importedCount = 0;
        $matchedUsers = 0;

        foreach (self::MATRIX as $personName => $assignments) {
            $user = $usersByName->get($this->normalizeName($personName));
            if ($user) {
                $matchedUsers++;
            }

            foreach ($assignments as $prokerKey => $rawRole) {
                $proker = $prokerModels[$prokerKey] ?? null;
                if (! $proker) {
                    continue;
                }

                [$division, $level] = $this->resolveDivisionAndLevel(
                    $rawRole,
                    $proker,
                    $ketuaDiv,
                    $sekreDiv,
                    $bendaDiv,
                    $acaraDiv,
                    $humasDiv,
                    $pddDiv,
                    $perkapDiv
                );

                $matchKey = $user
                    ? ['proker_id' => $proker->id, 'user_id' => $user->id]
                    : ['proker_id' => $proker->id, 'name' => $personName];

                ProkerUser::query()->updateOrCreate(
                    $matchKey,
                    [
                        'user_id' => $user?->id,
                        'proker_division_id' => $division->id,
                        'level' => $level,
                        'status' => ProkerAssignmentStatus::Ditetapkan,
                        'assigned_by' => 'bph',
                        'name' => $user?->name ?? $personName,
                        'nim' => $user?->nim ?: '-',
                        'phone' => $user?->phone,
                    ]
                );

                $importedCount++;
            }
        }

        $this->command?->info("Riwayat pengalaman angkatan 24 ({$period->name}) selesai diimpor: ".count($prokerModels)." proker, {$importedCount} penugasan panitia ({$matchedUsers}/".count(self::MATRIX).' nama cocok dengan tabel users).');
    }

    /**
     * @return array{0: ProkerDivision, 1: ProkerMemberLevel}
     */
    private function resolveDivisionAndLevel(
        string $rawRole,
        Proker $proker,
        ProkerDivision $ketuaDiv,
        ProkerDivision $sekreDiv,
        ProkerDivision $bendaDiv,
        ProkerDivision $acaraDiv,
        ProkerDivision $humasDiv,
        ProkerDivision $pddDiv,
        ProkerDivision $perkapDiv,
    ): array {
        $clean = trim($rawRole);
        $lower = mb_strtolower($clean);

        if ($lower === 'ketua') {
            return [$ketuaDiv, ProkerMemberLevel::BphProker];
        }
        if ($lower === 'sekretaris') {
            return [$sekreDiv, ProkerMemberLevel::BphProker];
        }
        if ($lower === 'bendahara') {
            return [$bendaDiv, ProkerMemberLevel::BphProker];
        }

        $isCo = str_starts_with($lower, 'co ');
        $divPart = $isCo ? trim(substr($lower, 3)) : $lower;
        $level = $isCo ? ProkerMemberLevel::Co : ProkerMemberLevel::Anggota;

        if (str_contains($divPart, 'acara')) {
            return [$acaraDiv, $level];
        }
        if (str_contains($divPart, 'humas')) {
            return [$humasDiv, $level];
        }
        if (str_contains($divPart, 'pdd')) {
            return [$pddDiv, $level];
        }
        if (str_contains($divPart, 'logistik') || str_contains($divPart, 'perlengkapan')) {
            return [$perkapDiv, $level];
        }

        $labelMap = [
            'sponsor' => 'SIE. Sponsor',
            'ksk' => 'SIE. KSK',
            'marketing' => 'SIE. Marketing',
            'produksi' => 'SIE. Produksi',
        ];

        $divLabel = $labelMap[$divPart] ?? ('SIE. '.Str::title($divPart));
        $slug = Str::slug($divLabel.'-'.$proker->id);

        $customDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => $slug],
            [
                'proker_id' => $proker->id,
                'name' => $divLabel,
                'is_bph_proker' => false,
                'is_active' => true,
                'sort_order' => 50,
            ]
        );

        return [$customDiv, $level];
    }

    private function normalizeName(string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $name) ?? $name));
    }
}
