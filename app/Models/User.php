<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role',
        'name',
        'nim',
        'email',
        'password',
        'phone',
        'photo',
        'profile_video',
        'instagram',
        'linkedin',
        'year_entry',
        'is_active',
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

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isPengurus(): bool
    {
        return $this->role === UserRole::Pengurus;
    }
}
