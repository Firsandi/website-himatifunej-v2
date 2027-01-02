<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Period extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'cabinet_name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public static function formatName(int $startYear): string
    {
        $nextYear = $startYear + 1;

        return "HIMATIF PERIODE {$startYear} / {$nextYear}";
    }

    public static function defaultCabinetName(int $startYear): string
    {
        $nextYear = $startYear + 1;

        return "Periode {$startYear}/{$nextYear}";
    }

    public static function ensureForYear(int $startYear, bool $activateIfNone = true): self
    {
        $slug = (string) $startYear;

        $existing = self::query()->where('slug', $slug)->first();
        if ($existing) {
            return $existing;
        }

        $shouldActivate = $activateIfNone && ! self::query()->where('is_active', true)->exists();

        return self::query()->firstOrCreate(
            ['slug' => $slug],
            [
                'name' => self::formatName($startYear),
                'cabinet_name' => self::defaultCabinetName($startYear),
                'is_active' => $shouldActivate,
            ],
        );
    }

    public static function ensureCurrentYearExists(): self
    {
        $active = self::query()->where('is_active', true)->first();
        if ($active !== null) {
            return $active;
        }

        return self::ensureForYear((int) now()->year);
    }

    public static function nextPreparableYear(): int
    {
        $activeStartYear = self::query()
            ->where('is_active', true)
            ->first()
            ?->startYear();

        if ($activeStartYear !== null) {
            return $activeStartYear + 1;
        }

        return (int) now()->year + 1;
    }

    public static function hasNextYearPeriod(): bool
    {
        return self::query()
            ->where('slug', (string) self::nextPreparableYear())
            ->exists();
    }

    public function startYear(): ?int
    {
        if (preg_match('/^(\d{4})/', (string) $this->slug, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    public function isCurrentYear(): bool
    {
        return $this->slug === (string) now()->year;
    }

    public function canBeDeleted(?User $actor = null): bool
    {
        if ($actor?->canManageCriticalSystem()) {
            return true;
        }

        if ($this->is_active || $this->isCurrentYear()) {
            return false;
        }

        $assignmentsCount = $this->assignments_count ?? $this->assignments()->count();
        $prokersCount = $this->prokers_count ?? $this->prokers()->count();
        $hasPlottingWindow = isset($this->plotting_window_exists)
            ? (bool) $this->plotting_window_exists
            : $this->plottingWindow()->exists();

        return $assignmentsCount === 0 && $prokersCount === 0 && ! $hasPlottingWindow;
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'period_user')
            ->withPivot(['division_id', 'position', 'sort_order'])
            ->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(PeriodUser::class);
    }

    public function prokers(): HasMany
    {
        return $this->hasMany(Proker::class);
    }

    public function plottingWindow(): HasOne
    {
        return $this->hasOne(PlottingWindow::class);
    }
}
