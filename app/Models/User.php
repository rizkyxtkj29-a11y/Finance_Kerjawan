<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'unit_id',
        'phone',
        'position',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function hasRole(string|array $slugs): bool
    {
        $slug = $this->role?->slug;
        if (! $slug) {
            return false;
        }

        return is_array($slugs) ? in_array($slug, $slugs, true) : $slug === $slugs;
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if (! $this->role) {
            return false;
        }

        if ($this->role->slug === 'direktur') {
            return true;
        }

        return $this->role->permissions()->where('slug', $permissionSlug)->exists();
    }

    public function isDirektur(): bool
    {
        return $this->hasRole('direktur');
    }

    public function isPengawas(): bool
    {
        return $this->hasRole('pengawas');
    }

    public function isPengelolaUnit(): bool
    {
        return $this->hasRole('pengelola_unit');
    }

    public function canAccessUnit(?int $unitId): bool
    {
        if (! $this->isPengelolaUnit()) {
            return true;
        }

        return $this->unit_id !== null && $this->unit_id === $unitId;
    }
}
