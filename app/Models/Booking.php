<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    public const STATUS_LOCKED = 'locked';
    public const STATUS_PAID = 'paid';
    public const STATUS_PRINTED = 'printed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'booking_code',
        'kiosk_id',
        'airport_id',
        'schedule_id',
        'bus_operator_id',
        'settlement_id',
        'customer_name',
        'customer_phone',
        'pax_count',
        'extra_baggage_count',
        'seat_preference',
        'ticket_subtotal',
        'baggage_subtotal',
        'total_amount',
        'platform_fee',
        'net_po_amount',
        'payment_method',
        'payment_ref',
        'qris_payload',
        'card_type',
        'ecr_trace_no',
        'ecr_raw_meta',
        'status',
        'lock_expires_at',
        'paid_at',
        'printed_at',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'pax_count' => 'integer',
            'extra_baggage_count' => 'integer',
            'ticket_subtotal' => 'integer',
            'baggage_subtotal' => 'integer',
            'total_amount' => 'integer',
            'platform_fee' => 'integer',
            'net_po_amount' => 'integer',
            'ecr_raw_meta' => 'array',
            'lock_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'printed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isPaidOrPrinted(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_PRINTED], true);
    }

    public function toTicketPayload(): array
    {
        $this->loadMissing([
            'airport',
            'schedule.route',
            'schedule.busOperator',
            'schedule.busClass',
            'schedule.airportGate',
        ]);

        $timezone = $this->airport?->timezone ?? config('app.timezone', 'Asia/Jakarta');
        $departureLocal = $this->schedule?->departure_time?->copy()->setTimezone($timezone);

        $tzLabel = match ($timezone) {
            'Asia/Jakarta' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => $departureLocal?->format('T') ?? 'WIB',
        };

        return [
            'booking_code' => $this->booking_code,
            'qr_content' => sprintf(
                'KILATZ|%s|%d|%d',
                $this->booking_code,
                $this->schedule_id,
                $this->pax_count
            ),
            'passenger_name' => $this->customer_name,
            'pax_count' => $this->pax_count,
            'extra_baggage_count' => $this->extra_baggage_count,
            'operator_name' => $this->schedule?->busOperator?->name ?? '',
            'bus_class' => $this->schedule?->busClass?->name ?? '',
            'destination' => $this->schedule?->route?->destination_name ?? '',
            'departure_label' => $departureLocal ? $departureLocal->format('H:i').' '.$tzLabel : '',
            'gate_code' => $this->schedule?->airportGate?->gate_code ?? '',
            'seat_preference' => $this->seat_preference,
            'total_amount' => $this->total_amount,
        ];
    }

    public function kiosk(): BelongsTo
    {
        return $this->belongsTo(Kiosk::class);
    }

    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function busOperator(): BelongsTo
    {
        return $this->belongsTo(BusOperator::class);
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(Settlement::class);
    }
}
