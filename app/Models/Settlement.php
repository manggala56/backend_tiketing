<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Settlement extends Model
{
    protected $fillable = [
        'settlement_code',
        'bus_operator_id',
        'airport_id',
        'period_start',
        'period_end',
        'total_bookings',
        'gross_amount',
        'platform_fee_total',
        'net_po_amount',
        'status',
        'transfer_proof_path',
        'paid_at',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'total_bookings' => 'integer',
            'gross_amount' => 'integer',
            'platform_fee_total' => 'integer',
            'net_po_amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function busOperator(): BelongsTo
    {
        return $this->belongsTo(BusOperator::class);
    }

    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
