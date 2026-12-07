<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_LOCAL_ADMIN = 'local_admin';
    public const ROLE_PO_ADMIN = 'po_admin';
    public const ROLE_TECHNICIAN = 'technician';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'airport_id',
        'bus_operator_id',
        'employee_code',
        'pin_hash',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'pin_hash',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_LOCAL_ADMIN], true),
            'mitra' => $this->role === self::ROLE_PO_ADMIN && $this->bus_operator_id !== null,
            'teknisi' => $this->role === self::ROLE_TECHNICIAN && $this->airport_id !== null,
            default => false,
        };
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isLocalAdmin(): bool
    {
        return $this->role === self::ROLE_LOCAL_ADMIN;
    }

    public function isPoAdmin(): bool
    {
        return $this->role === self::ROLE_PO_ADMIN;
    }

    public function isTechnician(): bool
    {
        return $this->role === self::ROLE_TECHNICIAN;
    }

    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class);
    }

    public function busOperator(): BelongsTo
    {
        return $this->belongsTo(BusOperator::class);
    }

    public function kioskLogs(): HasMany
    {
        return $this->hasMany(KioskLog::class);
    }

    public function technicianSessions(): HasMany
    {
        return $this->hasMany(TechnicianSession::class);
    }
}
