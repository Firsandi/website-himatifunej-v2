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

class Import2025PlottingHistorySeeder extends Seeder
{
    /**
     * Daftar proker dari TIMELINE PROKER 2026.xlsx (sheet "Dasboard Proker")
     * yang diarsipkan sebagai riwayat kepanitiaan periode 2025 / 2026.
     *
     * @var array<string, array{name: string, slug: string, counts_toward_limit: bool, allows_external: bool}>
     */
    private const array PROKERS = [
        'medtra' => ['name' => 'MEDTRA', 'slug' => 'pelatihan-mediatek-2025', 'counts_toward_limit' => false, 'allows_external' => false],
        'ithings' => ['name' => 'IThings', 'slug' => 'ithings-2025', 'counts_toward_limit' => true, 'allows_external' => false],
        'itdev' => ['name' => 'ITDEV', 'slug' => 'itdev-2025', 'counts_toward_limit' => true, 'allows_external' => true],
        'kompak' => ['name' => 'KOMPAK', 'slug' => 'kompak-2025', 'counts_toward_limit' => true, 'allows_external' => false],
        'skripsitalk' => ['name' => 'SkripsITalk', 'slug' => 'skripsitalk-2025', 'counts_toward_limit' => true, 'allows_external' => false],
        'tic' => ['name' => 'TIC', 'slug' => 'tic-2025', 'counts_toward_limit' => true, 'allows_external' => true],
        'tit' => ['name' => 'Talk in Tech (TIT)', 'slug' => 'talk-in-tech-2025', 'counts_toward_limit' => true, 'allows_external' => true],
        'sarasehan' => ['name' => 'SARASEHAN', 'slug' => 'sarasehan-offline-2025', 'counts_toward_limit' => true, 'allows_external' => false],
        'diesgreet' => ['name' => 'DIESGREET', 'slug' => 'diesgreet-2025', 'counts_toward_limit' => true, 'allows_external' => true],
        'itec' => ['name' => 'ITEC', 'slug' => 'itec-2025', 'counts_toward_limit' => true, 'allows_external' => true],
        'oprec' => ['name' => 'OPREC', 'slug' => 'oprec-2025', 'counts_toward_limit' => true, 'allows_external' => false],
        'mubes' => ['name' => 'MUBES TI', 'slug' => 'mubes-2025', 'counts_toward_limit' => true, 'allows_external' => false],
        'pemilu' => ['name' => 'PEMILU', 'slug' => 'pemilu-2025', 'counts_toward_limit' => true, 'allows_external' => false],
        'makrab' => ['name' => 'MAKRAB', 'slug' => 'makrab-2025', 'counts_toward_limit' => false, 'allows_external' => false],
    ];

    /**
     * Matriks kepanitiaan periode 2025 / 2026 dari sheet "Dasboard Proker".
     *
     * @var array<string, array<string, string>>
     */
    private const array MATRIX = [
        'Ridho Rizky Prasetyo' => ['itdev' => 'KETUA', 'tic' => 'CO Humas', 'sarasehan' => 'Logistik', 'mubes' => 'Humas', 'pemilu' => 'PDD'],
        'Raditya Fansa Nabiha' => ['itdev' => 'CO Humas', 'kompak' => 'KETUA', 'sarasehan' => 'CO Logistik', 'itec' => 'CO KSK', 'oprec' => 'Logistik'],
        'Sinta Aulia Wardani' => ['itdev' => 'Acara', 'kompak' => 'CO Acara', 'skripsitalk' => 'CO PDD', 'tic' => 'KETUA', 'oprec' => 'Humas', 'pemilu' => 'Acara', 'makrab' => 'Acara'],
        'Amelia Nur Azizah' => ['kompak' => 'Bendahara', 'skripsitalk' => 'PDD', 'sarasehan' => 'Humas', 'mubes' => 'Logistik'],
        'Yohana Adela Simbolon' => ['kompak' => 'Acara', 'skripsitalk' => 'Logistik', 'diesgreet' => 'Logistik', 'itec' => 'Bendahara', 'mubes' => 'Acara', 'pemilu' => 'CO Logistik'],
        'Rachelia Mayfanda Putri' => ['kompak' => 'PDD', 'tic' => 'Sekretaris', 'tit' => 'Acara', 'sarasehan' => 'Logistik', 'itec' => 'Acara', 'mubes' => 'Humas'],
        'Mohammad Reihan Islami Wijaya' => ['skripsitalk' => 'PDD', 'sarasehan' => 'PDD', 'itec' => 'Sekretaris', 'pemilu' => 'Logistik'],
        'Septyan Alfaris Pasau' => ['kompak' => 'Sekretaris', 'tic' => 'PDD', 'tit' => 'Acara', 'diesgreet' => 'Bendahara', 'makrab' => 'Acara'],
        'Nafisa Trisna Tsania' => ['itdev' => 'Sekretaris', 'kompak' => 'Acara', 'itec' => 'PDD', 'oprec' => 'Acara', 'mubes' => 'CO PDD'],
        'Aulya Nurillah Rahma' => ['ithings' => 'CO Marketing', 'kompak' => 'Acara', 'tic' => 'CO Sponsor', 'tit' => 'CO Acara', 'itec' => 'CO Acara', 'oprec' => 'Bendahara', 'pemilu' => 'Logistik', 'makrab' => 'PDD'],
        'Najwa Dzakirah Fadiyah' => ['ithings' => 'KETUA', 'tic' => 'Sponsor', 'tit' => 'CO Sponsor', 'sarasehan' => 'CO Humas', 'itec' => 'Acara', 'oprec' => 'KETUA'],
        'Rona Salsabila Gita Pasya' => ['ithings' => 'Bendahara', 'skripsitalk' => 'Humas', 'tic' => 'Acara', 'diesgreet' => 'Humas', 'oprec' => 'CO Logistik', 'pemilu' => 'CO Acara', 'makrab' => 'Sekretaris'],
        'Bombi Bimantara' => ['ithings' => 'Produksi', 'tic' => 'Bendahara', 'tit' => 'PDD', 'diesgreet' => 'Acara', 'oprec' => 'SEKRETARIS', 'mubes' => 'CO Logistik'],
        'Adis Zalina Ali' => ['ithings' => 'Marketing', 'itdev' => 'Humas', 'tit' => 'Sponsor', 'oprec' => 'Acara', 'mubes' => 'Bendahara', 'pemilu' => 'Humas'],
        'Aurelia Imani Arindriaputri' => ['ithings' => 'Marketing', 'kompak' => 'Humas', 'tic' => 'Sponsor', 'diesgreet' => 'Acara', 'oprec' => 'Acara', 'mubes' => 'CO Humas', 'pemilu' => 'Bendahara', 'makrab' => 'Acara'],
        'Dina Trisnawati' => ['itdev' => 'CO PDD', 'skripsitalk' => 'CO Humas', 'tit' => 'KETUA', 'sarasehan' => 'CO PDD', 'diesgreet' => 'CO Acara', 'mubes' => 'Acara', 'makrab' => 'PDD'],
        'Meidhita Faulina' => ['skripsitalk' => 'KETUA', 'tit' => 'CO KSK', 'sarasehan' => 'CO Acara', 'oprec' => 'Acara'],
        "Dimas Rofi' Purnomo" => ['ithings' => 'CO Produksi', 'itdev' => 'Humas', 'kompak' => 'CO Humas', 'itec' => 'KETUA', 'mubes' => 'CO Acara', 'pemilu' => 'PDD', 'makrab' => 'Logistik'],
        'Rofiqoh Adawiyah' => ['ithings' => 'PDD', 'itdev' => 'PDD', 'kompak' => 'Humas', 'skripsitalk' => 'Acara', 'tit' => 'CO Humas', 'sarasehan' => 'Bendahara', 'makrab' => 'PDD'],
        'Queena Kayra Andhara' => ['itdev' => 'Logistik', 'kompak' => 'Humas', 'skripsitalk' => 'Bendahara', 'sarasehan' => 'Acara', 'diesgreet' => 'Acara', 'pemilu' => 'Sekretaris'],
        'Sari Oktaviani Pane' => ['itdev' => 'Bendahara', 'tit' => 'KSK', 'sarasehan' => 'Acara', 'diesgreet' => 'Sekretaris', 'itec' => 'KSK', 'mubes' => 'PDD'],
        'Rizky Rico Ananda Siagian' => ['itdev' => 'PDD', 'kompak' => 'PDD', 'itec' => 'PDD', 'pemilu' => 'CO Humas', 'makrab' => 'Bendahara'],
        'Tia Raisya Akni' => ['skripsitalk' => 'CO Acara', 'tic' => 'CO Acara', 'sarasehan' => 'Logistik', 'diesgreet' => 'KETUA', 'oprec' => 'CO Acara', 'mubes' => 'Logistik'],
        'Esteria Wahyu Pawitrasari Boru Sinaga' => ['ithings' => 'Produksi', 'itdev' => 'Acara', 'tic' => 'Humas', 'sarasehan' => 'Sekretaris', 'oprec' => 'CO Humas', 'pemilu' => 'Acara'],
        'Alifa Aura Arifyanto' => ['skripsitalk' => 'Acara', 'tit' => 'SEKRETARIS', 'sarasehan' => 'PDD', 'diesgreet' => 'Humas', 'makrab' => 'Humas'],
        'Richo Hanisyaputra' => ['ithings' => 'Marketing', 'sarasehan' => 'KETUA', 'diesgreet' => 'CO Logistik', 'itec' => 'Humas', 'mubes' => 'Sekretaris', 'makrab' => 'Logistik'],
        'M. Bintang Royyan' => ['medtra' => 'Acara', 'ithings' => 'CO PDD', 'tic' => 'Humas', 'tit' => 'Humas', 'diesgreet' => 'CO PDD', 'mubes' => 'KETUA'],
        'Rossalinda Dewi Angely' => ['medtra' => 'KETUA', 'itdev' => 'CO Acara', 'tic' => 'Acara', 'tit' => 'CO PDD', 'diesgreet' => 'CO Humas', 'oprec' => 'PDD', 'makrab' => 'Humas'],
        'Arfian Dzaki Izza Rabbani' => ['medtra' => 'Bendahara', 'ithings' => 'PDD', 'skripsitalk' => 'Sekretaris', 'tit' => 'Humas', 'diesgreet' => 'Logistik', 'pemilu' => 'CO PDD'],
        'Aqilah Shabrina Suryanti' => ['medtra' => 'Sekretaris', 'skripsitalk' => 'Logistik', 'tic' => 'CO PDD', 'diesgreet' => 'PDD', 'itec' => 'Humas', 'oprec' => 'CO PDD'],
        'Ahlul Fikri Firdaus' => ['medtra' => 'Acara', 'ithings' => 'Marketing', 'kompak' => 'CO PDD', 'tic' => 'PDD', 'tit' => 'BENDAHARA', 'itec' => 'CO PDD'],
        'Firsandi Andraw Febriansyah' => ['ithings' => 'Produksi', 'itdev' => 'CO Logistik', 'skripsitalk' => 'CO Logistik', 'itec' => 'CO Humas', 'pemilu' => 'Ketua', 'makrab' => 'Logistik'],
        'Taqiyyudin Robbani' => ['makrab' => 'KETUA'],
    ];

    public function run(): void
    {
        $period = Period::query()
            ->where('slug', '2025')
            ->orWhere('name', 'like', '%2025 / 2026%')
            ->first();

        if (! $period) {
            $period = Period::query()->create([
                'name' => 'HIMATIF PERIODE 2025 / 2026',
                'slug' => '2025',
                'is_active' => false,
            ]);
        }

        PlottingWindow::query()->updateOrCreate(
            ['period_id' => $period->id],
            [
                'is_open' => false,
                'is_finalized' => true,
                'max_same_division' => 2,
                'min_prokers' => 4,
                'max_prokers' => 6,
                'count_bph_proker_toward_limit' => true,
            ]
        );

        // Pastikan divisi standar tersedia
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

        // Warisi logo & division_id dari proker master/aktif yang bernama sama agar konsisten
        $masterProkers = Proker::query()
            ->where(function ($q) use ($period): void {
                $q->whereNull('period_id')->orWhere('period_id', '!=', $period->id);
            })
            ->whereNotNull('logo')
            ->get(['name', 'logo', 'division_id'])
            ->keyBy(fn (Proker $p): string => $this->normalizeName($p->name));

        // Buat / perbarui 14 proker arsip 2025/2026 (status = false agar tidak tercampur proker aktif 2026/2027)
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

        // Petakan semua user berdasarkan nama (case-insensitive & normalisasi spasi)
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

        $this->command?->info("Riwayat plotting {$period->name} selesai diimpor: ".count($prokerModels)." proker, {$importedCount} penugasan panitia ({$matchedUsers}/".count(self::MATRIX).' nama cocok dengan tabel users).');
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

        // SIE khusus proker arsip (Sponsor, KSK, Marketing, Produksi) agar tidak mengotori preset global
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
