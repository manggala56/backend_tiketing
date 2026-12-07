<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Kiosk extends Model
{
    protected $fillable = [
        'airport_id',
        'device_code',
        'terminal_zone',
        'api_token_hash',
        'is_maintenance',
        'printer_status',
        'edc_status',
        'paper_remaining_pct',
        'app_version',
        'display_config',
        'last_heartbeat_at',
        'config_updated_at',
    ];

    protected $hidden = [
        'api_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_maintenance' => 'boolean',
            'paper_remaining_pct' => 'decimal:2',
            'display_config' => 'array',
            'last_heartbeat_at' => 'datetime',
            'config_updated_at' => 'datetime',
        ];
    }

    /**
     * @return array{plain: string, hash: string}
     */
    public static function generateToken(): array
    {
        $plain = 'klz_'.Str::random(32);

        return [
            'plain' => $plain,
            'hash' => hash('sha256', $plain),
        ];
    }

    public static function defaultDisplayConfig(): array
    {
        return [
            'aspect_ratio' => '9:16',
            'ui_scale' => 1.0,
            'safe_top_offset' => 0,
            'default_locale' => 'id',
            'supported_locales' => ['id', 'en'],
        ];
    }

    public function isOnline(): bool
    {
        return $this->last_heartbeat_at !== null
            && $this->last_heartbeat_at->greaterThanOrEqualTo(now()->subMinutes(3));
    }

    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(KioskLog::class);
    }

    public function technicianSessions(): HasMany
    {
        return $this->hasMany(TechnicianSession::class);
    }
}
