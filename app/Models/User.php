<?php

namespace App\Models;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const int MAX_ACTIVE_PERIODS = 3;

    /**
     * Normalize a NIM string and return null for blank or placeholder values ("-", "0", "n/a", etc.).
     */
    public static function normalizeValidNim(?string $nim): ?string
    {
        $normalized = preg_replace('/\s+/', '', trim((string) $nim)) ?? '';
        if ($normalized === '') {
            return null;
        }

        if (! preg_match('/^(?=.*\d)(?!0+$)[A-Za-z0-9]{6,20}$/', $normalized)) {
            return null;
        }

        return $normalized;
    }

    /**
     * In-memory per-request cache of resolved PeriodUser assignments keyed by period_id.
     *
     * @var array<int, PeriodUser>
     */
    protected array $resolvedPeriodAssignments = [];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'must_change_password' => false,
    ];

    protected $fillable = [
        'role',
        'name',
        'nim',
        'email',
        'password',
        'phone',
        'photo',
        'avatar',
        'profile_video',
        'instagram',
        'linkedin',
        'year_entry',
        'is_active',
        'must_change_password',
        'onboarded_at',
        'tour_completed_at',
        'last_login_at',
        'password_set_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'onboarded_at' => 'datetime',
            'tour_completed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password_set_at' => 'datetime',
        ];
    }

    public function periods(): BelongsToMany
    {
        return $this->belongsToMany(Period::class, 'period_user')
            ->withPivot(['division_id', 'position', 'sort_order'])
            ->withTimestamps();
    }

    public function periodAssignments(): HasMany
    {
        return $this->hasMany(PeriodUser::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function prokerAssignments(): HasMany
    {
        return $this->hasMany(ProkerUser::class);
    }

    public function portalNotifications(): HasMany
    {
        return $this->hasMany(PortalNotification::class)->latest('id');
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isPengurus(): bool
    {
        return $this->role === UserRole::Pengurus;
    }

    public function isExternal(): bool
    {
        return $this->role === UserRole::External;
    }

    public function hasActiveExternalAccess(): bool
    {
        if (! $this->isExternal() || ! $this->is_active) {
            return false;
        }

        return $this->prokerAssignments()
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->whereHas('proker', fn ($query) => $query->where('status', true))
            ->exists();
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            UserRole::Admin => route('dashboard.admin.index'),
            UserRole::External => route('dashboard.external.index'),
            default => route('dashboard.pengurus.index'),
        };
    }

    public function refresh(): static
    {
        $this->resolvedPeriodAssignments = [];

        return parent::refresh();
    }

    public function activePeriodAssignment(?Period $period = null): ?PeriodUser
    {
        if ($this->isExternal()) {
            return null;
        }

        $periodId = $period?->id ?? Period::query()->where('is_active', true)->value('id');

        if (! $periodId) {
            return null;
        }

        if (isset($this->resolvedPeriodAssignments[$periodId])) {
            return $this->resolvedPeriodAssignments[$periodId];
        }

        if ($this->relationLoaded('periodAssignments')) {
            $found = $this->periodAssignments->firstWhere('period_id', $periodId);
            if ($found) {
                $this->resolvedPeriodAssignments[$periodId] = $found;
            }

            return $found;
        }

        $found = $this->periodAssignments()
            ->with('division')
            ->where('period_id', $periodId)
            ->first();

        if ($found) {
            $this->resolvedPeriodAssignments[$periodId] = $found;
        }

        return $found;
    }

    public function isBphInti(?Period $period = null): bool
    {
        $assignment = $this->activePeriodAssignment($period);

        return in_array($assignment?->position, [
            DivisionPosition::KetuaUmum,
            DivisionPosition::Sekretaris,
            DivisionPosition::Bendahara,
        ], true);
    }

    public function isBphUmum(?Period $period = null): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $assignment = $this->activePeriodAssignment($period);

        return in_array($assignment?->position, [
            DivisionPosition::KetuaUmum,
            DivisionPosition::Sekretaris,
            DivisionPosition::Bendahara,
            DivisionPosition::KepalaDivisi,
            DivisionPosition::KepalaSubdivisi,
        ], true);
    }

    public function isPemtek(?Period $period = null): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $assignment = $this->activePeriodAssignment($period);
        $division = $assignment?->division;
        if (! $division || $assignment?->position === DivisionPosition::Demisioner) {
            return false;
        }

        if ($division->slug === 'pengembangan-teknologi'
            || strtoupper((string) $division->short_name) === 'PEMTEK'
            || str_contains(strtolower((string) $division->name), 'pengembangan teknologi')) {
            return true;
        }

        // Kepala Divisi Media & Teknologi membawahi PEMTEK & Media Informasi
        return $assignment?->position === DivisionPosition::KepalaDivisi
            && ($division->slug === 'media-teknologi' || strtoupper((string) $division->short_name) === 'MEDIATEK');
    }

    public function isPemtekLeader(?Period $period = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        $assignment = $this->activePeriodAssignment($period);
        $division = $assignment?->division;
        if (! $division || $assignment?->position === DivisionPosition::Demisioner) {
            return false;
        }

        $divisionName = strtolower((string) $division->name);
        $isPemtekDivision = $division->slug === 'pengembangan-teknologi'
            || strtoupper((string) $division->short_name) === 'PEMTEK'
            || str_contains($divisionName, 'pengembangan teknologi');

        if ($isPemtekDivision && in_array($assignment?->position, [DivisionPosition::KepalaSubdivisi, DivisionPosition::KepalaDivisi], true)) {
            return true;
        }

        $isMediatekDivision = $division->slug === 'media-teknologi'
            || strtoupper((string) $division->short_name) === 'MEDIATEK'
            || (str_contains($divisionName, 'media') && str_contains($divisionName, 'teknologi'));

        return $assignment?->position === DivisionPosition::KepalaDivisi && $isMediatekDivision;
    }

    public function canManageSystem(?Period $period = null): bool
    {
        return $this->is_active && ($this->isAdmin() || $this->isPemtek($period));
    }

    public function canManageCriticalSystem(?Period $period = null): bool
    {
        return $this->is_active && ($this->isAdmin() || $this->isPemtekLeader($period));
    }

    public function canParticipateInPlotting(?Period $period = null): bool
    {
        if (! $this->isPengurus() || ! $this->is_active) {
            return false;
        }

        if ($this->isBphUmum($period)) {
            return false;
        }

        if ($this->isLateEntrySecondPeriod($period)) {
            return false;
        }

        return $this->tenureInPeriod($period) <= 2;
    }

    public function isMedsos(?Period $period = null): bool
    {
        $assignment = $this->activePeriodAssignment($period);

        return $assignment?->position !== DivisionPosition::Demisioner
            && $assignment?->division?->slug === 'media-sosial';
    }

    public function isMedfo(?Period $period = null): bool
    {
        $assignment = $this->activePeriodAssignment($period);

        return $assignment?->position !== DivisionPosition::Demisioner
            && $assignment?->division?->slug === 'media-informasi';
    }

    public function officialProkerMembership(Proker $proker): ?ProkerUser
    {
        return $proker->prokerUsers()
            ->with('prokerDivision')
            ->where('user_id', $this->id)
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->visibleToParticipant($this)
            ->first();
    }

    public function isBphProker(Proker $proker): bool
    {
        return $this->officialProkerMembership($proker)?->level === ProkerMemberLevel::BphProker;
    }

    public function isKetuaPanitia(Proker $proker): bool
    {
        $membership = $this->officialProkerMembership($proker);

        return $membership?->level === ProkerMemberLevel::BphProker
            && $membership->prokerDivision?->slug === 'ketua-panitia';
    }

    /**
     * Only Admin, PEMTEK (superadmin), and BPH Umum can create, edit, or disable iThings promo codes.
     */
    public function canManageIthingsPromos(): bool
    {
        return $this->canManageSystem() || $this->isBphUmum();
    }

    /**
     * Only Admin, PEMTEK, BPH Umum, or official BPH Proker of an active iThings proker
     * can modify store settings (QRIS payment image, WhatsApp admin number, open/close toggle).
     */
    private function applyActivePeriodScope(Builder $query): void
    {
        $activePeriodId = Period::query()->where('is_active', true)->value('id');
        if ($activePeriodId === null) {
            return;
        }

        $query->where(function (Builder $periodQuery) use ($activePeriodId): void {
            $periodQuery->where('period_id', $activePeriodId)
                ->orWhereNull('period_id');
        });
    }

    public function canManageIthingsSettings(): bool
    {
        if ($this->isExternal()) {
            return false;
        }

        if ($this->canManageIthingsPromos()) {
            return true;
        }

        return $this->prokerAssignments()
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->where('level', ProkerMemberLevel::BphProker)
            ->whereHas('proker', function (Builder $query): void {
                $query->where('status', true);
                $this->applyActivePeriodScope($query);
                $query->where(function (Builder $q): void {
                    $q->whereRaw('LOWER(slug) LIKE ?', ['%ithings%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%ithings%']);
                });
            })
            ->exists();
    }

    /**
     * Admin, PEMTEK (superadmin), BPH Umum, or any official (Ditetapkan) committee member
     * on an active iThings proker automatically unlocks the iThings management module.
     */
    public function canManageIthings(): bool
    {
        if ($this->isExternal()) {
            return false;
        }

        if ($this->canManageSystem() || $this->isBphUmum()) {
            return true;
        }

        return $this->prokerAssignments()
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->visibleToParticipant($this)
            ->whereHas('proker', function (Builder $query): void {
                $query->where('status', true);
                $this->applyActivePeriodScope($query);
                $query->where(function (Builder $q): void {
                    $q->whereRaw('LOWER(slug) LIKE ?', ['%ithings%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%ithings%']);
                });
            })
            ->exists();
    }

    /**
     * Admin, BPH Umum, or official BPH Proker / CO Divisi on an active Pemilu proker
     * automatically unlocks the Pemilu management module.
     */
    public function canManagePemilu(): bool
    {
        if ($this->isExternal()) {
            return false;
        }

        if ($this->canManagePemiluFull()) {
            return true;
        }

        return $this->prokerAssignments()
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->visibleToParticipant($this)
            ->where('level', ProkerMemberLevel::Co)
            ->whereHas('proker', function (Builder $query): void {
                $query->where('status', true);
                $this->applyActivePeriodScope($query);
                $query->where(function (Builder $q): void {
                    $q->whereRaw('LOWER(slug) LIKE ?', ['%pemilu%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%pemilu%']);
                });
            })
            ->exists();
    }

    /**
     * Full Pemilu access (viewing vote tallies/results, creating/deleting/activating elections,
     * toggling public results, and resetting all voters) is restricted to Admin, BPH Umum,
     * and official BPH Proker Pemilu. CO Divisi only gets operational election management.
     */
    public function canManagePemiluFull(): bool
    {
        if ($this->isExternal()) {
            return false;
        }

        if ($this->isAdmin() || $this->isBphUmum()) {
            return true;
        }

        return $this->prokerAssignments()
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->where('level', ProkerMemberLevel::BphProker)
            ->whereHas('proker', function (Builder $query): void {
                $query->where('status', true);
                $this->applyActivePeriodScope($query);
                $query->where(function (Builder $q): void {
                    $q->whereRaw('LOWER(slug) LIKE ?', ['%pemilu%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%pemilu%']);
                });
            })
            ->exists();
    }

    public function canViewPemiluResults(): bool
    {
        return $this->canManagePemiluFull();
    }

    /**
     * @return array<int, int>
     */
    public function managedBphProkerIds(): array
    {
        if ($this->isExternal()) {
            return [];
        }

        return $this->prokerAssignments()
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->where('level', ProkerMemberLevel::BphProker)
            ->whereHas('proker', function (Builder $query): void {
                $query->where('status', true);
                $this->applyActivePeriodScope($query);
            })
            ->pluck('proker_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function canManagePublication(): bool
    {
        return $this->isAdmin() || $this->isBphUmum() || $this->isPemtek() || $this->isMedfo() || $this->isMedsos();
    }

    /**
     * Sidebar visibility for Approval Publikasi: Admin, BPH Umum, PEMTEK, Medfo, Medsos,
     * active BPH Proker, or active CO Divisi in Humas / PDD / Publikasi / Media.
     */
    public function canAccessPublicationTickets(): bool
    {
        if ($this->isExternal()) {
            return false;
        }

        if ($this->canManagePublication() || $this->managedBphProkerIds() !== []) {
            return true;
        }

        return $this->prokerAssignments()
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->visibleToParticipant($this)
            ->where('level', ProkerMemberLevel::Co)
            ->whereHas('proker', function (Builder $query): void {
                $query->where('status', true);
                $this->applyActivePeriodScope($query);
            })
            ->whereHas('prokerDivision', function ($query): void {
                $query->where(function ($sub): void {
                    foreach (['humas', 'hubungan', 'pdd', 'publikasi', 'dekorasi', 'dokumentasi', 'media'] as $keyword) {
                        $sub->orWhereRaw('LOWER(slug) LIKE ?', ["%{$keyword}%"])
                            ->orWhereRaw('LOWER(name) LIKE ?', ["%{$keyword}%"]);
                    }
                });
            })
            ->exists();
    }

    public function canManageAllShortUrls(): bool
    {
        return $this->isAdmin() || $this->isBphUmum() || $this->isPemtek() || $this->isMedfo() || $this->isMedsos();
    }

    public function canManageShortUrls(): bool
    {
        return $this->isAdmin() || ($this->isPengurus() && $this->is_active);
    }

    public function canManageAllFormsAndCertificates(): bool
    {
        return $this->isAdmin() || $this->isBphUmum() || $this->isPemtek();
    }

    public function canAccessForms(): bool
    {
        return $this->isAdmin() || ($this->isPengurus() && $this->is_active);
    }

    public function canManageFormsAndCertificates(): bool
    {
        return $this->canManageAllFormsAndCertificates() || $this->managedBphProkerIds() !== [];
    }

    public function isCoInProker(Proker $proker, ?int $prokerDivisionId = null): bool
    {
        $membership = $this->officialProkerMembership($proker);

        if (! $membership || $membership->level !== ProkerMemberLevel::Co) {
            return false;
        }

        return $prokerDivisionId === null || (int) $membership->proker_division_id === $prokerDivisionId;
    }

    public function resolvedYearEntry(): ?int
    {
        if ($this->year_entry) {
            return (int) $this->year_entry;
        }

        if ($this->nim && preg_match('/^(\d{2})/', (string) $this->nim, $matches)) {
            return 2000 + (int) $matches[1];
        }

        return null;
    }

    /**
     * Determine which period of kepengurusan (1st, 2nd, 3rd) this user is in for the given period.
     * Supports HIMATIF's 2-cohort oprek: if angkatan 25 & 26 both newly joined in 2026/2027,
     * both have 1 previous period in 2027/2028 -> both are in their 2nd period (tenure = 2).
     */
    public function tenureInPeriod(?Period $period = null): int
    {
        $period ??= Period::query()->where('is_active', true)->first();
        $activeYear = $period?->startYear() ?? (int) now()->year;

        $hasHistoricalPeriods = Period::query()
            ->get(['id', 'slug'])
            ->contains(fn (Period $p): bool => ($p->startYear() ?? PHP_INT_MAX) < $activeYear);

        if ($hasHistoricalPeriods) {
            $assignments = $this->relationLoaded('periodAssignments')
                ? $this->periodAssignments
                : $this->periodAssignments()->with('period:id,slug')->get();

            $previousPeriodsCount = $assignments
                ->map(fn (PeriodUser $assignment): ?int => $assignment->period?->startYear())
                ->filter(fn (?int $year): bool => $year !== null && $year < $activeYear)
                ->unique()
                ->count();

            return $previousPeriodsCount + 1;
        }

        $yearEntry = $this->resolvedYearEntry();
        if ($yearEntry !== null) {
            return max(1, ($activeYear - $yearEntry) + 1);
        }

        return 1;
    }

    /**
     * Detect pengurus who joined HIMATIF in their 2nd year of university (late-entry cohort)
     * and are now in their 2nd period of kepengurusan (e.g. angkatan 2023 on period 2025/2026
     * with tenure = 2, or angkatan 2025 on period 2027/2028 with tenure = 2).
     * By HIMATIF policy, they are exempt from regular plotting and only appointed as Ketupel on 1 proker.
     */
    public function isLateEntrySecondPeriod(?Period $period = null): bool
    {
        $period ??= Period::query()->where('is_active', true)->first();
        if (! $period || ! $this->isPengurus() || ! $this->is_active || $this->isBphUmum($period)) {
            return false;
        }

        if ($this->tenureInPeriod($period) !== 2) {
            return false;
        }

        $activeYear = $period->startYear();
        $yearEntry = $this->resolvedYearEntry();

        return $activeYear !== null && $yearEntry !== null && ($activeYear - $yearEntry) >= 2;
    }

    /**
     * Check whether a pengurus has exceeded the maximum 3-period tenure.
     * Example: angkatan 2024 serves 2024/2025, 2025/2026, 2026/2027 (3 periods).
     * Once active period reaches 2027/2028 (2027 - 2024 = 3), they are automatically inactive.
     */
    public function hasExceededMaxPeriods(?Period $activePeriod = null): bool
    {
        if (! $this->isPengurus()) {
            return false;
        }

        $activePeriod ??= Period::query()->where('is_active', true)->first();
        $activeYear = $activePeriod?->startYear() ?? (int) now()->year;
        $yearEntry = $this->resolvedYearEntry();

        if ($yearEntry !== null) {
            return ($activeYear - $yearEntry) >= self::MAX_ACTIVE_PERIODS;
        }

        $pastPeriodsCount = $this->periodAssignments()
            ->with('period:id,slug')
            ->get()
            ->map(fn (PeriodUser $assignment): ?int => $assignment->period?->startYear())
            ->filter(fn (?int $year): bool => $year !== null && $year < $activeYear)
            ->unique()
            ->count();

        return $pastPeriodsCount >= self::MAX_ACTIVE_PERIODS;
    }

    /**
     * Automatically deactivate active pengurus who have exceeded 3 periods.
     */
    public static function deactivateExpiredPengurus(?Period $activePeriod = null): int
    {
        $activePeriod ??= Period::query()->where('is_active', true)->first();

        $expiredIds = self::query()
            ->where('role', UserRole::Pengurus)
            ->where('is_active', true)
            ->get()
            ->filter(fn (self $user): bool => $user->hasExceededMaxPeriods($activePeriod))
            ->pluck('id')
            ->all();

        if ($expiredIds === []) {
            return 0;
        }

        return self::query()
            ->whereIn('id', $expiredIds)
            ->update(['is_active' => false]);
    }

    /**
     * Dashboard-only personal avatar URL (separate from public website `photo`).
     */
    public function avatarUrl(): ?string
    {
        if (! filled($this->avatar)) {
            return null;
        }

        return str_starts_with($this->avatar, 'http')
            ? $this->avatar
            : asset('storage/'.ltrim($this->avatar, '/'));
    }

    /**
     * Official UNEJ student campus email derived from NIM (<NIM>@mail.unej.ac.id).
     */
    public function campusEmail(): ?string
    {
        $nim = preg_replace('/\s+/', '', (string) $this->nim);
        if ($nim !== '' && ctype_digit($nim)) {
            return strtolower($nim).'@mail.unej.ac.id';
        }

        $email = strtolower(trim((string) $this->email));
        if (str_ends_with($email, '@mail.unej.ac.id')) {
            return $email;
        }

        return null;
    }

    /**
     * Personal email stored in users.email if distinct from campusEmail().
     */
    public function personalEmail(): ?string
    {
        $email = trim((string) $this->email);
        if ($email === '') {
            return null;
        }

        if ($this->campusEmail() !== null && strtolower($email) === strtolower($this->campusEmail())) {
            return null;
        }

        return $email;
    }

    public function canViewAdoptionMonitor(): bool
    {
        return $this->isAdmin() || $this->isBphUmum() || $this->isPemtek();
    }

    public function hasCompletedPersonalProfile(): bool
    {
        return filled($this->phone) && (filled($this->instagram) || filled($this->linkedin));
    }

    public function profileCompletionPercent(): int
    {
        $checks = [
            filled($this->avatar),
            filled($this->phone),
            filled($this->instagram) || filled($this->linkedin),
            $this->password_set_at !== null,
            $this->onboarded_at !== null,
        ];

        $done = count(array_filter($checks));

        return (int) round(($done / count($checks)) * 100);
    }
}
