<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\GuideCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canSeeSystemTab = $user->canManageSystem() || $user->isBphUmum();

        $categories = GuideCatalog::categories($canSeeSystemTab);
        $allowedCategoryIds = array_column($categories, 'id');

        $rawTab = (string) ($request->query('category') ?? $request->query('tab') ?? '');
        $initialTab = in_array($rawTab, $allowedCategoryIds, true) ? $rawTab : 'all';

        $allowedSections = ['forms', 'sertifikat', 'pemilu', 'ithings'];
        $rawSection = (string) $request->query('section', '');
        $initialSection = in_array($rawSection, $allowedSections, true) ? $rawSection : '';

        $initialQuery = trim((string) $request->query('q', ''));

        $articles = GuideCatalog::articles($canSeeSystemTab)
            ->map(fn (array $article): array => $this->hydrateArticle($article, $categories, $user))
            ->values();

        $categoryCounts = $articles->groupBy('category')->map->count()->all();

        $roleProfile = $this->buildGuideRoleProfile($user, $canSeeSystemTab);

        $searchableArticles = $articles->map(fn (array $a): array => [
            'slug' => $a['slug'],
            'category' => $a['category'],
            'category_label' => $a['category_label'],
            'section' => $a['section'] ?? '',
            'title' => $a['title'],
            'short_description' => $a['short_description'],
            'reading_time' => $a['reading_time'],
            'roles' => $a['roles'],
            'walkthrough_id' => $a['walkthrough_id'] ?? null,
            'has_walkthrough' => (bool) ($a['walkthrough_id'] ?? false),
            'url' => route('dashboard.guide.show', $a['slug']),
            'search_blob' => strtolower(implode(' ', array_merge(
                [$a['title'], $a['short_description'], $a['category_label']],
                $a['roles'],
                $a['keywords'] ?? []
            ))),
        ])->values()->all();

        return view('dashboard.guide.index', compact(
            'user',
            'categories',
            'categoryCounts',
            'articles',
            'searchableArticles',
            'initialTab',
            'initialSection',
            'initialQuery',
            'canSeeSystemTab',
            'roleProfile',
        ));
    }

    public function show(Request $request, string $slug): View
    {
        $user = $request->user();
        $canSeeSystemTab = $user->canManageSystem() || $user->isBphUmum();

        $rawArticle = GuideCatalog::findBySlug($slug);
        abort_if($rawArticle === null, 404);

        if (($rawArticle['restricted'] ?? false) && ! $canSeeSystemTab) {
            abort(403, 'Panduan sistem hanya dapat diakses oleh PEMTEK, BPH Umum, dan Admin.');
        }

        $categories = GuideCatalog::categories($canSeeSystemTab);
        $allArticles = GuideCatalog::articles($canSeeSystemTab)
            ->map(fn (array $item): array => $this->hydrateArticle($item, $categories, $user))
            ->values();

        $currentIndex = $allArticles->search(fn (array $item): bool => $item['slug'] === $slug);
        $article = $allArticles->get($currentIndex);

        $prevArticle = $currentIndex > 0 ? $allArticles->get($currentIndex - 1) : null;
        $nextArticle = $currentIndex < ($allArticles->count() - 1) ? $allArticles->get($currentIndex + 1) : null;

        $relatedSlugs = $article['related'] ?? [];
        $relatedArticles = $allArticles
            ->filter(fn (array $item): bool => in_array($item['slug'], $relatedSlugs, true))
            ->values();

        $sidebarCategories = collect($categories)->map(function (array $cat) use ($allArticles): array {
            $cat['articles'] = $allArticles->where('category', $cat['id'])->values()->all();

            return $cat;
        })->values()->all();

        // Filter optional screenshots to only files that genuinely exist in public/
        $validScreenshots = collect($article['screenshots'] ?? [])
            ->filter(fn (array $shot): bool => ! empty($shot['path']) && file_exists(public_path(ltrim($shot['path'], '/'))))
            ->values()
            ->all();

        $tocItems = [
            ['id' => 'pengenalan', 'label' => 'Pengenalan Fitur'],
            ['id' => 'persyaratan', 'label' => 'Persyaratan & Hak Akses'],
            ['id' => 'langkah', 'label' => 'Tutorial Langkah demi Langkah'],
        ];
        if (! empty($validScreenshots)) {
            $tocItems[] = ['id' => 'tampilan', 'label' => 'Tampilan Aktual Dashboard'];
        }
        if (! empty($article['important_notes'])) {
            $tocItems[] = ['id' => 'catatan', 'label' => 'Catatan Penting'];
        }
        if (! empty($article['faqs'])) {
            $tocItems[] = ['id' => 'faq', 'label' => 'FAQ & Troubleshooting'];
        }
        if ($relatedArticles->isNotEmpty()) {
            $tocItems[] = ['id' => 'terkait', 'label' => 'Artikel Terkait'];
        }

        $waSopSummary = ($article['has_wa_sop'] ?? false) ? $this->buildWaSopSummary() : null;

        return view('dashboard.guide.show', compact(
            'user',
            'article',
            'sidebarCategories',
            'prevArticle',
            'nextArticle',
            'relatedArticles',
            'validScreenshots',
            'tocItems',
            'waSopSummary',
            'canSeeSystemTab',
        ));
    }

    /**
     * Enrich article with resolved category label and permission-checked route URLs.
     *
     * @param  array<string, mixed>  $article
     * @param  array<int, array<string, mixed>>  $categories
     * @return array<string, mixed>
     */
    private function hydrateArticle(array $article, array $categories, User $user): array
    {
        $catMap = collect($categories)->keyBy('id');
        $cat = $catMap->get($article['category']);

        $article['category_label'] = $cat['label'] ?? ucfirst((string) $article['category']);
        $article['category_title'] = $cat['title'] ?? $article['category_label'];
        $article['category_icon'] = $cat['icon'] ?? '';

        $actionRoute = $article['action_route'] ?? null;
        $canOpenAction = $actionRoute && Route::has($actionRoute) && $this->userCanAccessRoute($user, $actionRoute);

        $article['action_url'] = $canOpenAction ? route($actionRoute) : null;

        $walkthroughId = $article['walkthrough_id'] ?? null;
        $article['walkthrough_url'] = ($walkthroughId && $article['action_url'])
            ? $article['action_url'].'?walkthrough='.urlencode($walkthroughId)
            : null;

        return $article;
    }

    /**
     * Verify the authenticated user actually has permission to open the linked feature route
     * so guide CTA / walkthrough links never lead to 403 Forbidden.
     */
    private function userCanAccessRoute(User $user, string $routeName): bool
    {
        return match ($routeName) {
            'dashboard.account.show', 'dashboard.meetings.index' => true,
            'dashboard.pengurus.plotting.index' => $user->isPengurus() && $user->canParticipateInPlotting(),
            'dashboard.plotting.index' => $user->can('manage-plotting'),
            'dashboard.pengurus.prokers.index' => $user->isPengurus(),
            'dashboard.publications.index', 'dashboard.publications.timeline.index' => $user->canAccessPublicationTickets(),
            'dashboard.admin.forms.index' => $user->can('manage-forms'),
            'dashboard.admin.certificates.index' => $user->can('manage-certificates'),
            'dashboard.admin.elections.index' => $user->can('manage-pemilu'),
            'dashboard.admin.ithings-orders.index' => $user->can('manage-ithings'),
            'dashboard.adoption.index' => $user->canManageSystem() || $user->isBphUmum(),
            default => false,
        };
    }

    private function buildWaSopSummary(): string
    {
        return implode("\n", [
            'RINGKASAN SOP PUBLIKASI & TIMELINE SHARE HIMATIF',
            '',
            '1. Seluruh pengajuan & revisi konten wajib lewat Portal: Menu Approval Publikasi (Tiket 7 Tahap).',
            '   Urutan: CO Humas (Skrip) -> Medsos -> CO PDD (Desain) -> Medfo -> Ketupel -> BPH Umum -> Tayang.',
            '2. Seluruh jadwal upload IG & WA Story wajib diajukan lewat menu Timeline Share (IG & WA) maksimal H-5.',
            '3. Review jadwal Timeline Share dilakukan eksklusif oleh Tim Medsos.',
            '4. Jam konsultasi konten bersama Medsos: 07.00 - 21.00 WIB. Hari-H, CO Humas kirim reminder ke Medsos sesuai jadwal ACC.',
            '5. Reminder otomatis tiket berjalan di 6 jam / 24 jam / eskalasi 48 jam (jam tenang 22.00 - 07.00 WIB).',
            '6. WA Story mengikuti jadwal pembagian divisi: BPH, LITBANG, PSDM, HUMAS, MEDIATEK.',
            '',
            'Panduan lengkap: '.route('dashboard.guide.show', 'sop-publikasi-7-tahap'),
        ]);
    }

    /**
     * Detect the authenticated user's active organizational and committee roles
     * to surface at most 3 concise role-relevant guide shortcuts.
     *
     * @return array{badges: array<int, string>, quickTasks: array<int, array<string, mixed>>, canSeeSystemTab: bool}
     */
    private function buildGuideRoleProfile(User $user, bool $canSeeSystemTab): array
    {
        $badges = [];
        $quickTasks = [];

        $assignment = $user->activePeriodAssignment();
        if ($user->isAdmin()) {
            $badges[] = 'Admin Darurat';
        } elseif ($assignment) {
            $divLabel = $assignment->division?->short_name ?: ($assignment->division?->name ?? 'HIMATIF');
            $posLabel = $assignment->position?->label() ?? 'Pengurus';
            $badges[] = "{$posLabel} - {$divLabel}";
        } else {
            $badges[] = 'Pengurus HIMATIF';
        }

        $activeCommittees = $user->prokerAssignments()
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->visibleToParticipant($user)
            ->whereHas('proker', fn ($q) => $q->where('status', true))
            ->with(['proker:id,name', 'prokerDivision:id,name,slug'])
            ->get();

        $hasBphProker = $activeCommittees->contains(fn ($m): bool => $m->level === ProkerMemberLevel::BphProker);
        $hasCoHumas = false;
        $hasCoPdd = false;

        foreach ($activeCommittees as $membership) {
            $prokerName = $membership->proker?->name ?? 'Proker';
            $divName = strtolower((string) ($membership->prokerDivision?->name ?? ''));
            $divSlug = strtolower((string) ($membership->prokerDivision?->slug ?? ''));

            if ($membership->level === ProkerMemberLevel::BphProker) {
                $badges[] = "BPH Proker - {$prokerName}";
            } elseif ($membership->level === ProkerMemberLevel::Co) {
                $badges[] = "CO {$membership->prokerDivision?->shortName()} - {$prokerName}";
                if (str_contains($divSlug, 'humas') || str_contains($divName, 'humas') || str_contains($divName, 'hubungan')) {
                    $hasCoHumas = true;
                }
                if (str_contains($divSlug, 'pdd') || str_contains($divName, 'pdd') || str_contains($divName, 'publikasi') || str_contains($divName, 'dekorasi') || str_contains($divName, 'dokumentasi') || str_contains($divName, 'media')) {
                    $hasCoPdd = true;
                }
            }
        }

        if ($user->isMedsos()) {
            $quickTasks[] = [
                'badge' => 'Medsos',
                'title' => 'Review Skrip & Timeline Share',
                'desc' => 'ACC skrip Tahap 2 dan kelola jadwal upload IG & WA (H-5).',
                'slug' => 'timeline-share-ig-wa',
                'reading_time' => '4 menit baca',
            ];
        }

        if ($user->isMedfo()) {
            $quickTasks[] = [
                'badge' => 'Medfo',
                'title' => 'Review Visual Desain (Tahap 4)',
                'desc' => 'Cek visual & brand guideline CO PDD sebelum ke BPH Umum.',
                'slug' => 'sop-publikasi-7-tahap',
                'reading_time' => '5 menit baca',
            ];
        }

        if ($user->isBphUmum()) {
            $quickTasks[] = [
                'badge' => 'BPH Umum',
                'title' => 'Panel Plotting & ACC Final',
                'desc' => 'Atur jadwal plotting, BPH Proker, dan ACC final publikasi.',
                'slug' => 'panel-plotting-bph',
                'reading_time' => '5 menit baca',
            ];
        } elseif ($user->canParticipateInPlotting()) {
            $quickTasks[] = [
                'badge' => 'Periode '.$user->tenureInPeriod(),
                'title' => 'Pilih Divisi (SIE) Proker',
                'desc' => 'Cek kuota & tupoksi tiap SIE saat jadwal plotting dibuka.',
                'slug' => 'plotting-mandiri',
                'reading_time' => '4 menit baca',
            ];
        }

        if ($hasCoHumas) {
            $quickTasks[] = [
                'badge' => 'CO Humas',
                'title' => 'Ajukan Skrip & Jadwal H-5',
                'desc' => 'Buat tiket publikasi Tahap 1 dan booking slot Timeline Share.',
                'slug' => 'sop-publikasi-7-tahap',
                'reading_time' => '5 menit baca',
            ];
        }

        if ($hasCoPdd) {
            $quickTasks[] = [
                'badge' => 'CO PDD',
                'title' => 'Setor Desain & Template Sertifikat',
                'desc' => 'Konsulkan link desain Tahap 3 ke Medfo & template 2000 x 1414 px.',
                'slug' => 'e-sertifikat-dinamis',
                'reading_time' => '4 menit baca',
            ];
        }

        if ($hasBphProker) {
            $quickTasks[] = [
                'badge' => 'BPH Proker',
                'title' => 'Kelola Kepanitiaan & Arsip',
                'desc' => 'Atur SIE, panitia eksternal, review jobdesk, dan 6 slot arsip.',
                'slug' => 'kelola-proker-4-tab',
                'reading_time' => '5 menit baca',
            ];
        }

        if ($user->canManageSystem()) {
            $quickTasks[] = [
                'badge' => 'PEMTEK',
                'title' => 'Pantau Adopsi & Kelola Sistem',
                'desc' => 'Cek kesiapan login, password NIM, notifikasi, dan data master.',
                'slug' => 'administrasi-sistem-pemtek',
                'reading_time' => '5 menit baca',
            ];
        }

        if ($user->canManagePemilu()) {
            $quickTasks[] = [
                'badge' => 'Pemilu',
                'title' => 'DPT TI Aktif, TPS & Bilik Suara',
                'desc' => 'Kelola pemilih Online/Offline, token H-1 jam, dan Bilik Suara.',
                'slug' => 'pemilu-tps-kiosk',
                'reading_time' => '5 menit baca',
            ];
        }

        if ($user->canManageIthings()) {
            $quickTasks[] = [
                'badge' => 'iThings',
                'title' => 'Kelola Batch PO & Pesanan',
                'desc' => 'Atur katalog, verifikasi bukti bayar, dan rekap produksi.',
                'slug' => 'ithings-marketplace',
                'reading_time' => '4 menit baca',
            ];
        }

        if (count($quickTasks) < 3 && $user->isPengurus()) {
            $quickTasks[] = [
                'badge' => 'Proker & Rapat',
                'title' => 'Setor Jobdesk & Cek Rapat',
                'desc' => 'Kumpulkan tugas per tahap acara dan pantau jadwal rapat.',
                'slug' => 'kelola-proker-4-tab',
                'reading_time' => '5 menit baca',
            ];
        }

        if (count($quickTasks) < 3) {
            $quickTasks[] = [
                'badge' => 'Akun & Notif',
                'title' => 'Pasang Aplikasi HP & Notifikasi',
                'desc' => 'Login email kampus, pasang ke layar utama, dan nyalakan notifikasi.',
                'slug' => 'akun-pwa-notifikasi',
                'reading_time' => '3 menit baca',
            ];
        }

        // Deduplicate by slug and cap at 3 concise shortcuts
        $uniqueTasks = collect($quickTasks)->unique('slug')->take(3)->values()->all();

        return [
            'badges' => array_slice(array_values(array_unique($badges)), 0, 3),
            'quickTasks' => $uniqueTasks,
            'canSeeSystemTab' => $canSeeSystemTab,
        ];
    }
}
