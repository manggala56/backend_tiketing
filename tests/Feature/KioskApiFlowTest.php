<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Kiosk;
use App\Models\Schedule;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class KioskApiFlowTest extends TestCase
{
    use RefreshDatabase;

    private string $kioskCode = 'KLZ-CGK-T3-04';

    private string $kioskToken = 'klz_dev_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function kioskHeaders(array $extra = []): array
    {
        return array_merge([
            'Accept' => 'application/json',
            'X-Kiosk-Code' => $this->kioskCode,
            'Authorization' => 'Bearer '.$this->kioskToken,
        ], $extra);
    }

    public function test_unauthenticated_kiosk_request_returns_401(): void
    {
        $this->getJson('/api/v1/kiosk/bootstrap')
            ->assertStatus(401)
            ->assertJsonPath('error_code', 'UNAUTHENTICATED');

        $this->withHeaders([
            'X-Kiosk-Code' => $this->kioskCode,
            'Authorization' => 'Bearer invalid_token',
        ])->getJson('/api/v1/kiosk/bootstrap')
            ->assertStatus(401)
            ->assertJsonPath('error_code', 'UNAUTHENTICATED');
    }

    public function test_bootstrap_and_heartbeat_work(): void
    {
        $this->withHeaders($this->kioskHeaders())
            ->getJson('/api/v1/kiosk/bootstrap')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.kiosk.device_code', $this->kioskCode)
            ->assertJsonPath('data.kiosk.airport.code', 'CGK')
            ->assertJsonCount(2, 'data.popular_routes');

        $this->withHeaders($this->kioskHeaders())
            ->postJson('/api/v1/kiosk/heartbeat', [
                'printer_status' => 'ok',
                'edc_status' => 'ok',
                'paper_remaining_pct' => 77,
                'app_version' => '1.0.3',
            ])
            ->assertOk()
            ->assertJsonPath('data.is_maintenance', false);

        $this->assertDatabaseHas('kiosks', [
            'device_code' => $this->kioskCode,
            'paper_remaining_pct' => 77,
            'app_version' => '1.0.3',
        ]);
    }

    public function test_maintenance_mode_blocks_operational_endpoints_with_503(): void
    {
        Kiosk::where('device_code', $this->kioskCode)->update(['is_maintenance' => true]);

        $this->withHeaders($this->kioskHeaders())
            ->getJson('/api/v1/kiosk/bootstrap')
            ->assertOk()
            ->assertJsonPath('data.kiosk.is_maintenance', true);

        $this->withHeaders($this->kioskHeaders())
            ->getJson('/api/v1/kiosk/routes')
            ->assertStatus(503)
            ->assertJsonPath('error_code', 'MAINTENANCE_MODE');
    }

    public function test_routes_schedules_and_full_booking_flow_with_idempotency(): void
    {
        $routesRes = $this->withHeaders($this->kioskHeaders())
            ->getJson('/api/v1/kiosk/routes?q=bandung')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $routeId = $routesRes->json('data.0.id');

        $schedulesRes = $this->withHeaders($this->kioskHeaders())
            ->getJson("/api/v1/kiosk/schedules?route_id={$routeId}&pax=1&class_name=Royal")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $scheduleId = $schedulesRes->json('data.0.schedule_id');
        $initialQuota = $schedulesRes->json('data.0.available_quota');

        $lockKey = (string) Str::uuid();
        $lockPayload = [
            'schedule_id' => $scheduleId,
            'customer_name' => 'Manggala Putra',
            'customer_phone' => '+6281234567890',
            'pax_count' => 2,
            'extra_baggage_count' => 1,
            'seat_preference' => 'window',
            'payment_method' => 'edc',
        ];

        $lockRes = $this->withHeaders($this->kioskHeaders(['Idempotency-Key' => $lockKey]))
            ->postJson('/api/v1/kiosk/bookings/lock', $lockPayload)
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'locked')
            ->assertJsonPath('data.pricing.ticket_subtotal', 250000)
            ->assertJsonPath('data.pricing.baggage_subtotal', 25000)
            ->assertJsonPath('data.pricing.total_amount', 275000);

        $bookingCode = $lockRes->json('data.booking_code');

        // Idempotency replay returns identical booking without decrementing quota again
        $this->withHeaders($this->kioskHeaders(['Idempotency-Key' => $lockKey]))
            ->postJson('/api/v1/kiosk/bookings/lock', $lockPayload)
            ->assertStatus(201)
            ->assertJsonPath('data.booking_code', $bookingCode);

        $this->assertSame($initialQuota - 2, Schedule::find($scheduleId)->available_quota);

        // Status before paid has null ticket
        $this->withHeaders($this->kioskHeaders())
            ->getJson("/api/v1/kiosk/bookings/{$bookingCode}/status")
            ->assertOk()
            ->assertJsonPath('data.status', 'locked')
            ->assertJsonPath('data.ticket', null);

        // Confirm payment with Idempotency-Key
        $confirmKey = (string) Str::uuid();
        $confirmPayload = [
            'payment_method' => 'edc',
            'payment_ref' => 'APPROVAL-772819',
            'card_type' => 'DEBIT_BCA',
            'ecr_trace_no' => '000142',
            'ecr_raw_meta' => ['response_code' => '00'],
        ];

        $this->withHeaders($this->kioskHeaders(['Idempotency-Key' => $confirmKey]))
            ->postJson("/api/v1/kiosk/bookings/{$bookingCode}/confirm", $confirmPayload)
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.ticket.booking_code', $bookingCode);

        // Replay confirm idempotency
        $this->withHeaders($this->kioskHeaders(['Idempotency-Key' => $confirmKey]))
            ->postJson("/api/v1/kiosk/bookings/{$bookingCode}/confirm", $confirmPayload)
            ->assertOk()
            ->assertJsonPath('data.booking_code', $bookingCode);

        // Printed reduces paper and transitions status to printed
        $this->withHeaders($this->kioskHeaders())
            ->postJson("/api/v1/kiosk/bookings/{$bookingCode}/printed", [
                'print_success' => true,
                'paper_cut_count' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'printed')
            ->assertJsonPath('data.paper_remaining_pct', 84);
    }

    public function test_quota_insufficient_returns_409(): void
    {
        $schedule = Schedule::where('airport_id', 1)->firstOrFail();
        $schedule->update(['available_quota' => 1]);

        $this->withHeaders($this->kioskHeaders(['Idempotency-Key' => (string) Str::uuid()]))
            ->postJson('/api/v1/kiosk/bookings/lock', [
                'schedule_id' => $schedule->id,
                'customer_name' => 'Penumpang 1',
                'customer_phone' => '+628111111111',
                'pax_count' => 1,
                'payment_method' => 'qris',
            ])
            ->assertStatus(201);

        $this->withHeaders($this->kioskHeaders(['Idempotency-Key' => (string) Str::uuid()]))
            ->postJson('/api/v1/kiosk/bookings/lock', [
                'schedule_id' => $schedule->id,
                'customer_name' => 'Penumpang 2',
                'customer_phone' => '+628222222222',
                'pax_count' => 1,
                'payment_method' => 'qris',
            ])
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'QUOTA_INSUFFICIENT');
    }

    public function test_confirm_on_expired_lock_returns_410_and_cancel_restores_quota(): void
    {
        $schedule = Schedule::where('airport_id', 1)->firstOrFail();
        $initialQuota = $schedule->available_quota;

        $lockRes = $this->withHeaders($this->kioskHeaders(['Idempotency-Key' => (string) Str::uuid()]))
            ->postJson('/api/v1/kiosk/bookings/lock', [
                'schedule_id' => $schedule->id,
                'customer_name' => 'Timeout User',
                'customer_phone' => '+628123456789',
                'pax_count' => 2,
                'payment_method' => 'edc',
            ])
            ->assertStatus(201);

        $bookingCode = $lockRes->json('data.booking_code');
        Booking::where('booking_code', $bookingCode)->update([
            'lock_expires_at' => now()->subMinute(),
        ]);

        $this->withHeaders($this->kioskHeaders(['Idempotency-Key' => (string) Str::uuid()]))
            ->postJson("/api/v1/kiosk/bookings/{$bookingCode}/confirm", [
                'payment_method' => 'edc',
                'payment_ref' => 'LATE-001',
            ])
            ->assertStatus(410)
            ->assertJsonPath('error_code', 'LOCK_EXPIRED');

        $this->assertSame($initialQuota, $schedule->fresh()->available_quota);

        // Now test cancel restoring quota
        $cancelLock = $this->withHeaders($this->kioskHeaders(['Idempotency-Key' => (string) Str::uuid()]))
            ->postJson('/api/v1/kiosk/bookings/lock', [
                'schedule_id' => $schedule->id,
                'customer_name' => 'Cancel User',
                'customer_phone' => '+628123456788',
                'pax_count' => 3,
                'payment_method' => 'qris',
            ])
            ->assertStatus(201);

        $cancelCode = $cancelLock->json('data.booking_code');
        $this->assertSame($initialQuota - 3, $schedule->fresh()->available_quota);

        $this->withHeaders($this->kioskHeaders())
            ->postJson("/api/v1/kiosk/bookings/{$cancelCode}/cancel", ['reason' => 'user_cancelled'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame($initialQuota, $schedule->fresh()->available_quota);
    }

    public function test_release_expired_command_restores_quota_and_low_paper_triggers_warning(): void
    {
        $schedule = Schedule::where('airport_id', 1)->firstOrFail();
        $initialQuota = $schedule->available_quota;

        $lockRes = $this->withHeaders($this->kioskHeaders(['Idempotency-Key' => (string) Str::uuid()]))
            ->postJson('/api/v1/kiosk/bookings/lock', [
                'schedule_id' => $schedule->id,
                'customer_name' => 'Cron User',
                'customer_phone' => '+628123456700',
                'pax_count' => 2,
                'payment_method' => 'qris',
            ])
            ->assertStatus(201);

        $bookingCode = $lockRes->json('data.booking_code');
        Booking::where('booking_code', $bookingCode)->update([
            'lock_expires_at' => now()->subMinutes(2),
        ]);

        $this->artisan('bookings:release-expired')->assertExitCode(0);

        $this->assertSame('expired', Booking::where('booking_code', $bookingCode)->value('status'));
        $this->assertSame($initialQuota, $schedule->fresh()->available_quota);

        // Low paper test
        Kiosk::where('device_code', $this->kioskCode)->update(['paper_remaining_pct' => 20.00]);

        $lockPaid = $this->withHeaders($this->kioskHeaders(['Idempotency-Key' => (string) Str::uuid()]))
            ->postJson('/api/v1/kiosk/bookings/lock', [
                'schedule_id' => $schedule->id,
                'customer_name' => 'Paper User',
                'customer_phone' => '+628123456701',
                'pax_count' => 1,
                'payment_method' => 'edc',
            ])
            ->assertStatus(201);

        $paidCode = $lockPaid->json('data.booking_code');
        $this->withHeaders($this->kioskHeaders(['Idempotency-Key' => (string) Str::uuid()]))
            ->postJson("/api/v1/kiosk/bookings/{$paidCode}/confirm", [
                'payment_method' => 'edc',
                'payment_ref' => 'APPROVAL-99',
            ])
            ->assertOk();

        $this->withHeaders($this->kioskHeaders())
            ->postJson("/api/v1/kiosk/bookings/{$paidCode}/printed", [
                'print_success' => true,
                'paper_cut_count' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('data.paper_remaining_pct', 19);

        $this->assertSame('low_paper', Kiosk::where('device_code', $this->kioskCode)->value('printer_status'));
    }
}
