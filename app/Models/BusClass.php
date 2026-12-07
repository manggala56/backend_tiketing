<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusClass extends Model
{
    protected $fillable = [
        'bus_operator_id',
        'name',
        'seat_layout',
        'standard_capacity',
        'extra_baggage_fee',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'standard_capacity' => 'integer',
            'extra_baggage_fee' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function busOperator(): BelongsTo
    {
        return $this->belongsTo(BusOperator::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }
}
