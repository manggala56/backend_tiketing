<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\IdempotencyKey;
use App\Models\Kiosk;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    use RespondsWithJson;

    public function lock(Request $request): JsonResponse
    {
        /** @var Kiosk $kiosk */
        $kiosk = $request->attributes->get('kiosk');

        $idempotencyKey = trim((string) $request->header('Idempotency-Key', ''));
        if ($idempotencyKey === '') {
            return $this->apiError(
                'VALIDATION_ERROR',
                'Header Idempotency-Key wajib disertakan.',
                422,
                ['Idempotency-Key' => ['The Idempotency-Key header is required.']]
            );
        }

        $endpoint = 'POST /api/v1/kiosk/bookings/lock';
        $existing = IdempotencyKey::query()
            ->where('kiosk_id', $kiosk->id)
            ->where('key', $idempotencyKey)
            ->where('endpoint', $endpoint)
            ->first();

        if ($existing) {
            return response()->json($existing->response_body, $existing->response_status);
        }

        $validated = $request->validate([
            'schedule_id' => ['required', 'integer'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:32'],
            'pax_count' => ['required', 'integer', 'min:1', 'max:5'],
            'extra_baggage_count' => ['nullable', 'integer', 'min:0', 'max:10'],
            'seat_preference' => ['nullable', 'string', 'in:front,middle,window'],
            'payment_method' => ['required', 'string', 'in:qris,edc'],
        ]);

        $paxCount = (int) $validated['pax_count'];
        $baggageCount = (int) ($validated['extra_baggage_count'] ?? 0);
        $timezone = $kiosk->airport?->timezone ?? config('app.timezone', 'Asia/Jakarta');

        $result = DB::transaction(function () use ($kiosk, $validated, $paxCount, $baggageCount, $timezone, $idempotencyKey, $endpoint): array {
            /** @var Schedule|null $schedule */
            $schedule = Schedule::with(['busOperator', 'busClass'])
                ->where('id', $validated['schedule_id'])
                ->lockForUpdate()
                ->first();

            if (! $schedule || $schedule->airport_id !== $kiosk->airport_id) {
                return [
                    'status' => 404,
                    'body' => [
                        'success' => false,
                        'error_code' => 'RESOURCE_NOT_FOUND',
                        'message' => 'Jadwal keberangkatan tidak ditemukan.',
                        'errors' => null,
                    ],
                    'cacheable' => false,
                ];
            }

            if ($schedule->status !== 'scheduled' || $schedule->departure_time->isPast() || $schedule->available_quota < $paxCount) {
                return [
                    'status' => 409,
                    'body' => [
                        'success' => false,
                        'error_code' => 'QUOTA_INSUFFICIENT',
                        'message' => 'Sisa kursi tidak mencukupi untuk jumlah penumpang yang dipilih.',
                        'errors' => null,
                    ],
                    'cacheable' => false,
                ];
            }

            $schedule->available_quota -= $paxCount;
            $schedule->save();

            $ticketSubtotal = $schedule->price * $paxCount;
            $baggageSubtotal = ($schedule->busClass?->extra_baggage_fee ?? 0) * $baggageCount;
            $totalAmount = $ticketSubtotal + $baggageSubtotal;
            $platformFee = $schedule->busOperator->calculateCommission($totalAmount);
            $netPoAmount = $totalAmount - $platformFee;

            $bookingCode = $this->generateUniqueBookingCode();
            $lockExpiresAt = now()->addMinutes(3);
            $paymentMethod = $validated['payment_method'];
            $qrisPayload = $paymentMethod === 'qris'
                ? $this->generateQrisPayload($bookingCode, $totalAmount)
                : null;

            $booking = Booking::create([
                'booking_code' => $bookingCode,
                'kiosk_id' => $kiosk->id,
                'airport_id' => $kiosk->airport_id,
                'schedule_id' => $schedule->id,
                'bus_operator_id' => $schedule->bus_operator_id,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'pax_count' => $paxCount,
                'extra_baggage_count' => $baggageCount,
                'seat_preference' => $validated['seat_preference'] ?? null,
                'ticket_subtotal' => $ticketSubtotal,
                'baggage_subtotal' => $baggageSubtotal,
                'total_amount' => $totalAmount,
                'platform_fee' => $platformFee,
                'net_po_amount' => $netPoAmount,
                'payment_method' => $paymentMethod,
                'qris_payload' => $qrisPayload,
                'status' => Booking::STATUS_LOCKED,
                'lock_expires_at' => $lockExpiresAt,
            ]);

            $responseBody = [
                'success' => true,
                'message' => 'Seats locked successfully',
                'data' => [
                    'booking_code' => $booking->booking_code,
                    'status' => $booking->status,
                    'lock_expires_at' => $lockExpiresAt->copy()->setTimezone($timezone)->toIso8601String(),
                    'lock_seconds_remaining' => 180,
                    'pricing' => [
                        'ticket_subtotal' => $ticketSubtotal,
                        'baggage_subtotal' => $baggageSubtotal,
                        'total_amount' => $totalAmount,
                    ],
                    'payment' => [
                        'method' => $paymentMethod,
                        'qris_payload' => $qrisPayload,
                        'ecr_amount' => $paymentMethod === 'edc' ? $totalAmount : null,
                        'ecr_invoice_no' => $paymentMethod === 'edc' ? str_replace('-', '', $bookingCode) : null,
                    ],
                ],
            ];

            IdempotencyKey::create([
                'kiosk_id' => $kiosk->id,
                'key' => $idempotencyKey,
                'endpoint' => $endpoint,
                'response_status' => 201,
                'response_body' => $responseBody,
            ]);

            return [
                'status' => 201,
                'body' => $responseBody,
                'cacheable' => true,
            ];
        });

        return response()->json($result['body'], $result['status']);
    }

    public function status(Request $request, string $bookingCode): JsonResponse
    {
        /** @var Kiosk $kiosk */
        $kiosk = $request->attributes->get('kiosk');

        $booking = Booking::query()
            ->where('booking_code', $bookingCode)
            ->where('kiosk_id', $kiosk->id)
            ->first();

        if (! $booking) {
            return $this->apiError('RESOURCE_NOT_FOUND', 'Kode booking tidak ditemukan.', 404);
        }

        $timezone = $kiosk->airport?->timezone ?? config('app.timezone', 'Asia/Jakarta');

        return $this->apiSuccess([
            'booking_code' => $booking->booking_code,
            'status' => $booking->status,
            'paid_at' => $booking->paid_at?->copy()->setTimezone($timezone)->toIso8601String(),
            'ticket' => $booking->isPaidOrPrinted() ? $booking->toTicketPayload() : null,
        ], 'Booking status retrieved');
    }

    public function confirm(Request $request, string $bookingCode): JsonResponse
    {
        /** @var Kiosk $kiosk */
        $kiosk = $request->attributes->get('kiosk');

        $idempotencyKey = trim((string) $request->header('Idempotency-Key', ''));
        if ($idempotencyKey === '') {
            return $this->apiError(
                'VALIDATION_ERROR',
                'Header Idempotency-Key wajib disertakan.',
                422,
                ['Idempotency-Key' => ['The Idempotency-Key header is required.']]
            );
        }

        $endpoint = "POST /api/v1/kiosk/bookings/{$bookingCode}/confirm";
        $existing = IdempotencyKey::query()
            ->where('kiosk_id', $kiosk->id)
            ->where('key', $idempotencyKey)
            ->where('endpoint', $endpoint)
            ->first();

        if ($existing) {
            return response()->json($existing->response_body, $existing->response_status);
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'in:edc,qris'],
            'payment_ref' => ['required', 'string', 'max:128'],
            'card_type' => ['nullable', 'string', 'max:64'],
            'ecr_trace_no' => ['nullable', 'string', 'max:64'],
            'ecr_raw_meta' => ['nullable', 'array'],
        ]);

        $timezone = $kiosk->airport?->timezone ?? config('app.timezone', 'Asia/Jakarta');

        $result = DB::transaction(function () use ($kiosk, $bookingCode, $validated, $timezone, $idempotencyKey, $endpoint): array {
            /** @var Booking|null $booking */
            $booking = Booking::query()
                ->where('booking_code', $bookingCode)
                ->where('kiosk_id', $kiosk->id)
                ->lockForUpdate()
                ->first();

            if (! $booking) {
                return [
                    'status' => 404,
                    'body' => [
                        'success' => false,
                        'error_code' => 'RESOURCE_NOT_FOUND',
                        'message' => 'Kode booking tidak ditemukan.',
                        'errors' => null,
                    ],
                ];
            }

            if ($booking->status === Booking::STATUS_EXPIRED || ($booking->status === Booking::STATUS_LOCKED && $booking->lock_expires_at->isPast())) {
                if ($booking->status === Booking::STATUS_LOCKED) {
                    $schedule = Schedule::query()->where('id', $booking->schedule_id)->lockForUpdate()->first();
                    if ($schedule) {
                        $schedule->increment('available_quota', $booking->pax_count);
                    }
                    $booking->update(['status' => Booking::STATUS_EXPIRED]);
                }

                return [
                    'status' => 410,
                    'body' => [
                        'success' => false,
                        'error_code' => 'LOCK_EXPIRED',
                        'message' => 'Batas waktu pembayaran 3 menit telah habis dan kuota sudah dilepas.',
                        'errors' => null,
                    ],
                ];
            }

            if ($booking->status === Booking::STATUS_CANCELLED) {
                return [
                    'status' => 409,
                    'body' => [
                        'success' => false,
                        'error_code' => 'BOOKING_CANCELLED',
                        'message' => 'Booking sudah dibatalkan.',
                        'errors' => null,
                    ],
                ];
            }

            if ($booking->status === Booking::STATUS_LOCKED) {
                $booking->update([
                    'status' => Booking::STATUS_PAID,
                    'payment_method' => $validated['payment_method'],
                    'payment_ref' => $validated['payment_ref'],
                    'card_type' => $validated['card_type'] ?? null,
                    'ecr_trace_no' => $validated['ecr_trace_no'] ?? null,
                    'ecr_raw_meta' => $validated['ecr_raw_meta'] ?? null,
                    'paid_at' => now(),
                ]);
            }

            $responseBody = [
                'success' => true,
                'message' => 'Payment confirmed',
                'data' => [
                    'booking_code' => $booking->booking_code,
                    'status' => $booking->status,
                    'paid_at' => $booking->paid_at?->copy()->setTimezone($timezone)->toIso8601String(),
                    'ticket' => $booking->toTicketPayload(),
                ],
            ];

            IdempotencyKey::create([
                'kiosk_id' => $kiosk->id,
                'key' => $idempotencyKey,
                'endpoint' => $endpoint,
                'response_status' => 200,
                'response_body' => $responseBody,
            ]);

            return [
                'status' => 200,
                'body' => $responseBody,
            ];
        });

        return response()->json($result['body'], $result['status']);
    }

    public function cancel(Request $request, string $bookingCode): JsonResponse
    {
        /** @var Kiosk $kiosk */
        $kiosk = $request->attributes->get('kiosk');

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $result = DB::transaction(function () use ($kiosk, $bookingCode, $validated): array {
            /** @var Booking|null $booking */
            $booking = Booking::query()
                ->where('booking_code', $bookingCode)
                ->where('kiosk_id', $kiosk->id)
                ->lockForUpdate()
                ->first();

            if (! $booking) {
                return [
                    'status' => 404,
                    'body' => [
                        'success' => false,
                        'error_code' => 'RESOURCE_NOT_FOUND',
                        'message' => 'Kode booking tidak ditemukan.',
                        'errors' => null,
                    ],
                ];
            }

            if ($booking->isPaidOrPrinted()) {
                return [
                    'status' => 409,
                    'body' => [
                        'success' => false,
                        'error_code' => 'BOOKING_ALREADY_PAID',
                        'message' => 'Transaksi yang sudah dibayar tidak dapat dibatalkan dari kiosk.',
                        'errors' => null,
                    ],
                ];
            }

            if ($booking->status === Booking::STATUS_LOCKED) {
                $schedule = Schedule::query()->where('id', $booking->schedule_id)->lockForUpdate()->first();
                if ($schedule) {
                    $schedule->increment('available_quota', $booking->pax_count);
                }

                $booking->update([
                    'status' => Booking::STATUS_CANCELLED,
                    'cancelled_at' => now(),
                    'cancel_reason' => $validated['reason'] ?? 'user_cancelled',
                ]);
            }

            return [
                'status' => 200,
                'body' => [
                    'success' => true,
                    'message' => 'Booking cancelled and seats released',
                    'data' => [
                        'booking_code' => $booking->booking_code,
                        'status' => $booking->status,
                    ],
                ],
            ];
        });

        return response()->json($result['body'], $result['status']);
    }

    public function printed(Request $request, string $bookingCode): JsonResponse
    {
        /** @var Kiosk $kiosk */
        $kiosk = $request->attributes->get('kiosk');

        $validated = $request->validate([
            'print_success' => ['required', 'boolean'],
            'paper_cut_count' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $cutCount = (int) ($validated['paper_cut_count'] ?? 1);
        $timezone = $kiosk->airport?->timezone ?? config('app.timezone', 'Asia/Jakarta');

        $result = DB::transaction(function () use ($kiosk, $bookingCode, $validated, $cutCount, $timezone): array {
            /** @var Booking|null $booking */
            $booking = Booking::query()
                ->where('booking_code', $bookingCode)
                ->where('kiosk_id', $kiosk->id)
                ->lockForUpdate()
                ->first();

            if (! $booking) {
                return [
                    'status' => 404,
                    'body' => [
                        'success' => false,
                        'error_code' => 'RESOURCE_NOT_FOUND',
                        'message' => 'Kode booking tidak ditemukan.',
                        'errors' => null,
                    ],
                ];
            }

            if (! $booking->isPaidOrPrinted()) {
                return [
                    'status' => 409,
                    'body' => [
                        'success' => false,
                        'error_code' => 'BOOKING_NOT_PAID',
                        'message' => 'Tiket hanya dapat dicetak setelah pembayaran terkonfirmasi.',
                        'errors' => null,
                    ],
                ];
            }

            /** @var Kiosk $lockedKiosk */
            $lockedKiosk = Kiosk::query()->where('id', $kiosk->id)->lockForUpdate()->first();

            if ($validated['print_success']) {
                if ($booking->status === Booking::STATUS_PAID) {
                    $booking->update([
                        'status' => Booking::STATUS_PRINTED,
                        'printed_at' => now(),
                    ]);
                }

                $remaining = max(0.0, (float) $lockedKiosk->paper_remaining_pct - (0.5 * $cutCount));
                $lockedKiosk->paper_remaining_pct = round($remaining, 2);
                if ($remaining < 20.0 && $lockedKiosk->printer_status !== 'error') {
                    $lockedKiosk->printer_status = 'low_paper';
                }
                $lockedKiosk->save();
            }

            return [
                'status' => 200,
                'body' => [
                    'success' => true,
                    'message' => 'Print status recorded',
                    'data' => [
                        'booking_code' => $booking->booking_code,
                        'status' => $booking->status,
                        'printed_at' => $booking->printed_at?->copy()->setTimezone($timezone)->toIso8601String(),
                        'paper_remaining_pct' => (int) round((float) $lockedKiosk->paper_remaining_pct),
                    ],
                ],
            ];
        });

        return response()->json($result['body'], $result['status']);
    }

    private function generateUniqueBookingCode(): string
    {
        do {
            $code = 'KLZ-'.strtoupper(Str::random(6));
        } while (Booking::query()->where('booking_code', $code)->exists());

        return $code;
    }

    private function generateQrisPayload(string $bookingCode, int $amount): string
    {
        return sprintf(
            '00020101021226580014ID.CO.KILATZ.WWW01189360091400000000010210%s520441125303360540%d5802ID5912KILATZ KIOSK6007JAKARTA62140110%s6304ABCD',
            substr(str_replace('-', '', $bookingCode), 0, 10),
            $amount,
            str_replace('-', '', $bookingCode)
        );
    }
}
