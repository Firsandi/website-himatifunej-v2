<?php

namespace App\Console\Commands;

use App\Enums\DivisionPosition;
use App\Enums\EmailStatus;
use App\Enums\PostStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\AlumniReview;
use App\Models\Category;
use App\Models\Division;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionVoter;
use App\Models\IthingsCategory;
use App\Models\IthingsProduct;
use App\Models\NimRecord;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Post;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\SiteSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportV1Data extends Command
{
    protected $signature = 'himatif:import-v1 {--source=himatif1_himatifunej : Source MySQL database name}';

    protected $description = 'Import data dari database HIMATIF v1 ke skema multi-periode v2';

    public function handle(): int
    {
        $sourceDb = (string) $this->option('source');

        $baseConfig = Config::get('database.connections.mysql');
        Config::set('database.connections.v1_source', array_merge($baseConfig, [
            'database' => $sourceDb,
        ]));

        $src = DB::connection('v1_source');

        try {
            $src->getPdo();
        } catch (\Throwable $e) {
            $this->error("Gagal terhubung ke database sumber '{$sourceDb}': ".$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Memulai impor data dari '{$sourceDb}'...");

        Model::unguarded(function () use ($src): void {
            DB::transaction(function () use ($src): void {
                $this->importDivisions($src);
                $this->importUsersAndPeriods($src);
                $this->importProkers($src);
                $this->importPosts($src);
                $this->importAlumniReviews($src);
                $this->importIthings($src);
                $this->importNimRecords($src);
                $this->importElection($src);
                $this->importSiteSettings($src);
            });
        });

        $this->info('Impor data HIMATIF v1 selesai dengan sukses.');

        return self::SUCCESS;
    }

    private function importDivisions($src): void
    {
        $shortNames = [
            'Badan Pengurus Harian' => 'BPH',
            'Pengembangan Sumber Daya Mahasiswa' => 'PSDM',
            'Penelitian dan Pengembangan' => 'LITBANG',
            'Hubungan Mahasiswa' => 'HUMAS',
            'Media & Teknologi' => 'MEDIATEK',
        ];

        $logos = [
            'Badan Pengurus Harian' => 'Badan Pengurus Harian.png',
            'Pengembangan Sumber Daya Mahasiswa' => 'Pengembangan Sumber Daya Mahasiswa.png',
            'Penelitian dan Pengembangan' => 'Penelitian dan Pengembangan.png',
            'Hubungan Mahasiswa' => 'Hubungan Mahasiswa.png',
            'Media & Teknologi' => 'Media & Teknologi.png',
        ];

        $rows = $src->table('divisions')->orderBy('id')->get();
        foreach ($rows as $index => $row) {
            Division::query()->updateOrCreate(
                ['id' => $row->id],
                [
                    'parent_id' => $row->parent_id,
                    'name' => $row->name,
                    'slug' => Str::slug($row->name_slug ?: $row->name),
                    'short_name' => $shortNames[$row->name] ?? null,
                    'description' => $row->description,
                    'logo' => $logos[$row->name] ?? null,
                    'sort_order' => $index + 1,
                    'is_active' => (string) $row->status === '1',
                ]
            );
        }

        $this->line(' - Divisions: '.$rows->count());
    }

    private function importUsersAndPeriods($src): void
    {
        $roles = $src->table('roles')->pluck('slug', 'id');
        $users = $src->table('users')->orderBy('id')->get();
        $years = [];

        foreach ($users as $row) {
            $roleSlug = $roles[$row->role_id] ?? 'pengurus';
            $role = $roleSlug === 'admin' ? UserRole::Admin : UserRole::Pengurus;

            $user = User::query()->updateOrCreate(
                ['id' => $row->id],
                [
                    'role' => $role,
                    'name' => $row->name,
                    'nim' => $row->nim ?: null,
                    'email' => $row->email,
                    'password' => $row->password,
                    'phone' => $row->phone,
                    'photo' => $row->photo,
                    'profile_video' => $row->profile_video ?? null,
                    'instagram' => $row->instagram ?? null,
                    'linkedin' => $row->linkedin ?? null,
                    'year_entry' => ($row->year_entry ?? null) ?: null,
                    'is_active' => (string) $row->status === '1',
                    'remember_token' => $row->remember_token,
                ]
            );

            $periodeList = json_decode((string) $row->periode, true);
            if (! is_array($periodeList)) {
                continue;
            }

            foreach ($periodeList as $entry) {
                $year = (string) ($entry['year'] ?? '');
                if ($year === '') {
                    continue;
                }
                $years[$year] = $year;
            }
        }

        krsort($years);
        $activeYear = array_key_first($years) ?? '2025';
        $periodMap = [];

        foreach ($years as $year) {
            $nextYear = is_numeric($year) ? (string) ((int) $year + 1) : '';
            $name = $nextYear !== '' ? "HIMATIF PERIODE {$year} / {$nextYear}" : "HIMATIF PERIODE {$year}";
            $period = Period::query()->updateOrCreate(
                ['slug' => $year],
                [
                    'name' => $name,
                    'cabinet_name' => $nextYear !== '' ? "Periode {$year}/{$nextYear}" : "Periode {$year}",
                    'is_active' => $year === $activeYear,
                ]
            );
            $periodMap[$year] = $period->id;
        }

        foreach ($users as $row) {
            $periodeList = json_decode((string) $row->periode, true);
            if (! is_array($periodeList)) {
                continue;
            }

            foreach ($periodeList as $entry) {
                $year = (string) ($entry['year'] ?? '');
                if (! isset($periodMap[$year])) {
                    continue;
                }

                $posName = (string) ($entry['position'] ?? 'Anggota');
                $position = DivisionPosition::tryFrom($posName) ?? DivisionPosition::Anggota;
                $divisionId = ! empty($entry['division_id']) ? (int) $entry['division_id'] : null;

                if ($divisionId && ! Division::query()->whereKey($divisionId)->exists()) {
                    $divisionId = null;
                }

                PeriodUser::query()->updateOrCreate(
                    [
                        'period_id' => $periodMap[$year],
                        'user_id' => $row->id,
                    ],
                    [
                        'division_id' => $divisionId,
                        'position' => $position,
                        'sort_order' => $position->priority(),
                    ]
                );
            }
        }

        $this->line(' - Users: '.$users->count().' | Periods: '.count($periodMap));
    }

    private function importProkers($src): void
    {
        $prokerDivisions = $src->table('proker_divisions')->orderBy('id')->get();
        foreach ($prokerDivisions as $index => $row) {
            ProkerDivision::query()->updateOrCreate(
                ['id' => $row->id],
                [
                    'name' => $row->name,
                    'slug' => Str::slug($row->name_slug ?: $row->name),
                    'description' => $row->description,
                    'sort_order' => $index + 1,
                    'is_active' => (string) $row->status === '1',
                ]
            );
        }

        $prokers = $src->table('prokers')->orderBy('id')->get();
        foreach ($prokers as $row) {
            $slug = Str::slug($row->name);
            if (Proker::query()->where('slug', $slug)->where('id', '!=', $row->id)->exists()) {
                $slug .= '-'.$row->id;
            }

            Proker::query()->updateOrCreate(
                ['id' => $row->id],
                [
                    'name' => $row->name,
                    'slug' => $slug,
                    'logo' => $row->logo,
                    'description' => $row->description,
                    'is_registration_open' => (string) $row->is_registration_open === '1',
                    'status' => (string) $row->status === '1',
                    'link_registration' => $row->link_registration,
                    'link_instagram' => $row->link_instagram,
                    'link_storage_document' => $row->link_storage_document,
                    'link_storage_certificate' => $row->link_storage_certificate,
                    'link_storage_pdd_documentation' => $row->link_storage_pdd_documentation,
                    'link_contact_person' => $row->link_contact_person,
                    'timeline' => json_decode((string) $row->timeline, true),
                    'is_timeline_open' => (bool) ($row->is_timeline_open ?? false),
                    'dokumentasi' => json_decode((string) $row->dokumentasi, true),
                    'is_dokumentasi_open' => (bool) ($row->is_dokumentasi_open ?? false),
                ]
            );
        }

        $prokerUsers = $src->table('proker_users')->orderBy('id')->get();
        foreach ($prokerUsers as $row) {
            if (! Proker::query()->whereKey($row->proker_id)->exists() || ! ProkerDivision::query()->whereKey($row->proker_division_id)->exists()) {
                continue;
            }

            ProkerUser::query()->updateOrCreate(
                ['id' => $row->id],
                [
                    'proker_id' => $row->proker_id,
                    'proker_division_id' => $row->proker_division_id,
                    'user_id' => $row->user_id && User::query()->whereKey($row->user_id)->exists() ? $row->user_id : null,
                    'name' => $row->name,
                    'nim' => $row->nim,
                    'phone' => $row->phone,
                    'note' => $row->note,
                ]
            );
        }

        $this->line(' - Prokers: '.$prokers->count().' | ProkerUsers: '.$prokerUsers->count());
    }

    private function importPosts($src): void
    {
        $categories = $src->table('categories')->orderBy('id')->get();
        foreach ($categories as $row) {
            Category::query()->updateOrCreate(
                ['id' => $row->id],
                [
                    'name' => $row->name,
                    'slug' => Str::slug($row->slug ?: $row->name),
                ]
            );
        }

        $posts = $src->table('posts')->orderBy('id')->get();
        foreach ($posts as $row) {
            $status = (string) $row->status === '1' ? PostStatus::Published : PostStatus::Draft;
            $slug = $row->slug ?: Str::slug($row->title);
            if (Post::query()->where('slug', $slug)->where('id', '!=', $row->id)->exists()) {
                $slug .= '-'.$row->id;
            }

            Post::query()->updateOrCreate(
                ['id' => $row->id],
                [
                    'user_id' => $row->user_id && User::query()->whereKey($row->user_id)->exists() ? $row->user_id : null,
                    'category_id' => $row->category_id && Category::query()->whereKey($row->category_id)->exists() ? $row->category_id : null,
                    'title' => $row->title,
                    'slug' => $slug,
                    'photo' => $row->photo,
                    'body' => $row->body ?? '',
                    'status' => $status,
                    'is_featured' => (string) ($row->is_featured ?? '0') === '1',
                    'published_at' => $status === PostStatus::Published ? ($row->created_at ?? now()) : null,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]
            );
        }

        $this->line(' - Posts: '.$posts->count());
    }

    private function importAlumniReviews($src): void
    {
        $reviews = $src->table('reviews')->orderBy('id')->get();
        foreach ($reviews as $row) {
            AlumniReview::query()->updateOrCreate(
                ['nim' => $row->nim],
                [
                    'name' => $row->name,
                    'phone' => $row->phone,
                    'angkatan' => (int) $row->angkatan,
                    'tempat_kerja' => $row->tempat_kerja,
                    'experience' => $row->experience,
                    'motivation' => $row->motivation,
                    'instagram' => $row->instagram,
                    'photo' => $row->photo,
                    'is_active' => true,
                ]
            );
        }

        $this->line(' - Alumni Reviews: '.$reviews->count());
    }

    private function importIthings($src): void
    {
        $cats = $src->table('ithings_categories')->orderBy('id')->get();
        foreach ($cats as $row) {
            IthingsCategory::query()->updateOrCreate(
                ['id' => $row->id],
                [
                    'name' => $row->name,
                    'slug' => Str::slug($row->slug ?: $row->name),
                    'description' => $row->description,
                ]
            );
        }

        $products = $src->table('ithings_products')->orderBy('id')->get();
        foreach ($products as $row) {
            IthingsProduct::query()->updateOrCreate(
                ['id' => $row->id],
                [
                    'category_id' => $row->category_id,
                    'name' => $row->name,
                    'slug' => Str::slug($row->slug ?: $row->name),
                    'photo' => $row->photo,
                    'price' => $row->price,
                    'size' => $row->size,
                    'description' => $row->description,
                    'status' => (bool) $row->status,
                ]
            );
        }

        $this->line(' - iThings Products: '.$products->count());
    }

    private function importNimRecords($src): void
    {
        $rows = $src->table('n_i_m_checkers')->get();
        $batch = [];

        foreach ($rows as $row) {
            $status = StudentStatus::tryFrom((string) $row->status) ?? StudentStatus::Aktif;
            $batch[] = [
                'nim' => $row->nim,
                'name' => $row->name,
                'angkatan' => (string) $row->angkatan,
                'status' => $status->value,
                'created_at' => $row->created_at ?? now(),
                'updated_at' => $row->updated_at ?? now(),
            ];
        }

        foreach (array_chunk($batch, 250) as $chunk) {
            NimRecord::query()->upsert($chunk, ['nim'], ['name', 'angkatan', 'status', 'updated_at']);
        }

        $this->line(' - NIM Records: '.$rows->count());
    }

    private function importElection($src): void
    {
        $settingRow = $src->table('page_contents')->where('slug', 'pemilu-settings')->first();
        $settingData = $settingRow ? (json_decode((string) $settingRow->data, true) ?? []) : [];

        $year = $settingData['tahun']['content'] ?? '2026';
        $theme = $settingData['tema']['content'] ?? 'Mewujudkan Kepemimpinan Berintegritas, Visioner, dan Kolaboratif untuk Teknologi Informasi';
        $campaignStart = Carbon::parse($settingData['campaign']['content'] ?? '2026-11-24 08:00:00');
        $votingStart = Carbon::parse($settingData['start']['content'] ?? '2026-11-30 08:00:00');
        $votingEnd = Carbon::parse($settingData['end']['content'] ?? '2026-11-30 15:00:00');

        Election::query()->update(['is_active' => false]);

        $election = Election::query()->updateOrCreate(
            ['year' => $year],
            [
                'theme' => $theme,
                'campaign_start_at' => $campaignStart,
                'voting_start_at' => $votingStart,
                'voting_end_at' => $votingEnd,
                'is_active' => true,
            ]
        );

        $candidates = $src->table('pemilu_candidates')->orderBy('id')->get();
        $candidateIdMap = [];
        foreach ($candidates as $index => $row) {
            $candidate = ElectionCandidate::query()->updateOrCreate(
                ['election_id' => $election->id, 'nim' => $row->nim],
                [
                    'nomor_urut' => $index + 1,
                    'nama' => $row->nama,
                    'photo' => $row->photo,
                    'visi' => $row->visi,
                    'misi' => json_decode((string) $row->misi, true) ?? [],
                ]
            );
            $candidateIdMap[$row->id] = $candidate->id;
        }

        $voters = $src->table('pemilu_vote')->orderBy('id')->get();
        $ballots = 0;

        foreach ($voters as $row) {
            $hasVoted = (int) $row->vote_status > 0;
            $emailStatus = EmailStatus::tryFrom((int) $row->email_status) ?? EmailStatus::Pending;

            ElectionVoter::query()->updateOrCreate(
                ['election_id' => $election->id, 'nim' => $row->nim],
                [
                    'token' => $row->token,
                    'has_voted' => $hasVoted,
                    'voted_at' => $hasVoted ? ($row->updated_at ?? now()) : null,
                    'email_status' => $emailStatus,
                ]
            );

            if ($hasVoted && isset($candidateIdMap[(int) $row->vote_status])) {
                ElectionBallot::query()->create([
                    'election_id' => $election->id,
                    'candidate_id' => $candidateIdMap[(int) $row->vote_status],
                ]);
                $ballots++;
            }
        }

        $this->line(' - Election '.$year.': '.$candidates->count().' candidates, '.$voters->count().' voters, '.$ballots.' ballots');
    }

    private function importSiteSettings($src): void
    {
        $rows = $src->table('page_contents')->where('slug', '!=', 'pemilu-settings')->get();
        foreach ($rows as $row) {
            SiteSetting::query()->updateOrCreate(
                ['key' => $row->slug],
                [
                    'group' => 'frontpage',
                    'label' => $row->name,
                    'data' => json_decode((string) $row->data, true) ?? [],
                ]
            );
        }

        $this->line(' - Site Settings: '.$rows->count());
    }
}
