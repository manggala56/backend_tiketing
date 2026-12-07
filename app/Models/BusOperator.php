<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusOperator extends Model
{
    protected $fillable = [
        'code',
        'name',
        'contact_name',
        'contact_phone',
        'commission_type',
        'commission_value',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'commission_value' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function calculateCommission(int $grossAmount): int
    {
        if ($grossAmount <= 0) {
            return 0;
        }

        $fee = $this->commission_type === 'flat'
            ? (int) round((float) $this->commission_value)
            : (int) round($grossAmount * ((float) $this->commission_value / 100));

        return min(max($fee, 0), $grossAmount);
    }

    public function busClasses(): HasMany
    {
        return $this->hasMany(BusClass::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
