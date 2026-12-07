<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\AirportResource;
use App\Filament\Admin\Resources\BookingResource;
use App\Filament\Admin\Resources\BusOperatorResource;
use App\Filament\Admin\Resources\KioskResource;
use App\Filament\Admin\Resources\SettlementResource;
use App\Filament\Mitra\Resources\ManifestBookingResource;
use App\Filament\Mitra\Resources\ScheduleResource;
use App\Filament\Teknisi\Resources\TeknisiKioskResource;
use App\Models\Booking;
use App\Models\Kiosk;
use App\Models\Schedule;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelScopingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_can_access_panel_enforces_role_isolation(): void
    {
        $adminPanel = Filament::getPanel('admin');
        $mitraPanel = Filament::getPanel('mitra');
        $teknisiPanel = Filament::getPanel('teknisi');

        $superAdmin = User::where('email', 'admin@kilatz.id')->firstOrFail();
        $localAdmin = User::where('email', 'admin.cgk@kilatz.id')->firstOrFail();
        $poAdmin = User::where('email', 'mitra.damri@kilatz.id')->firstOrFail();
        $technician = User::where('email', 'tech.cgk01@kilatz.id')->firstOrFail();

        $this->assertTrue($superAdmin->canAccessPanel($adminPanel));
        $this->assertFalse($superAdmin->canAccessPanel($mitraPanel));
        $this->assertFalse($superAdmin->canAccessPanel($teknisiPanel));

        $this->assertTrue($localAdmin->canAccessPanel($adminPanel));
        $this->assertFalse($localAdmin->canAccessPanel($mitraPanel));
        $this->assertFalse($localAdmin->canAccessPanel($teknisiPanel));

        $this->assertFalse($poAdmin->canAccessPanel($adminPanel));
        $this->assertTrue($poAdmin->canAccessPanel($mitraPanel));
        $this->assertFalse($poAdmin->canAccessPanel($teknisiPanel));

        $this->assertFalse($technician->canAccessPanel($adminPanel));
        $this->assertFalse($technician->canAccessPanel($mitraPanel));
        $this->assertTrue($technician->canAccessPanel($teknisiPanel));
    }

    public function test_admin_panel_resources_are_scoped_for_local_admin(): void
    {
        $superAdmin = User::where('email', 'admin@kilatz.id')->firstOrFail();
        $cgkAdmin = User::where('email', 'admin.cgk@kilatz.id')->firstOrFail();

        $cgkKiosk = Kiosk::where('device_code', 'KLZ-CGK-T3-04')->firstOrFail();
        $subKiosk = Kiosk::where('device_code', 'KLZ-SUB-T1-01')->firstOrFail();

        $cgkSchedule = Schedule::where('airport_id', $cgkKiosk->airport_id)->firstOrFail();
        $subSchedule = Schedule::where('airport_id', $subKiosk->airport_id)->firstOrFail();

        Booking::create([
            'booking_code' => 'KLZ-CGK001',
            'kiosk_id' => $cgkKiosk->id,
            'airport_id' => $cgkKiosk->airport_id,
            'schedule_id' => $cgkSchedule->id,
            'bus_operator_id' => $cgkSchedule->bus_operator_id,
            'customer_name' => 'CGK Pax',
            'customer_phone' => '+628111111',
            'pax_count' => 1,
            'ticket_subtotal' => 100000,
            'baggage_subtotal' => 0,
            'total_amount' => 100000,
            'platform_fee' => 10000,
            'net_po_amount' => 90000,
            'payment_method' => 'edc',
            'status' => Booking::STATUS_PAID,
            'lock_expires_at' => now()->addMinutes(3),
            'paid_at' => now(),
        ]);

        Booking::create([
            'booking_code' => 'KLZ-SUB001',
            'kiosk_id' => $subKiosk->id,
            'airport_id' => $subKiosk->airport_id,
            'schedule_id' => $subSchedule->id,
            'bus_operator_id' => $subSchedule->bus_operator_id,
            'customer_name' => 'SUB Pax',
            'customer_phone' => '+628222222',
            'pax_count' => 1,
            'ticket_subtotal' => 35000,
            'baggage_subtotal' => 0,
            'total_amount' => 35000,
            'platform_fee' => 3500,
            'net_po_amount' => 31500,
            'payment_method' => 'qris',
            'status' => Booking::STATUS_PAID,
            'lock_expires_at' => now()->addMinutes(3),
            'paid_at' => now(),
        ]);

        $this->actingAs($superAdmin);
        $this->assertTrue(AirportResource::canAccess());
        $this->assertTrue(BusOperatorResource::canAccess());
        $this->assertTrue(SettlementResource::canAccess());
        $this->assertSame(2, KioskResource::getEloquentQuery()->count());
        $this->assertSame(2, BookingResource::getEloquentQuery()->count());

        $this->actingAs($cgkAdmin);
        $this->assertFalse(AirportResource::canAccess());
        $this->assertFalse(BusOperatorResource::canAccess());
        $this->assertFalse(SettlementResource::canAccess());
        $this->assertSame(['KLZ-CGK-T3-04'], KioskResource::getEloquentQuery()->pluck('device_code')->all());
        $this->assertSame(['KLZ-CGK001'], BookingResource::getEloquentQuery()->pluck('booking_code')->all());
    }

    public function test_mitra_and_teknisi_panels_are_strictly_scoped(): void
    {
        $damriUser = User::where('email', 'mitra.damri@kilatz.id')->firstOrFail();
        $primajasaUser = User::where('email', 'mitra.primajasa@kilatz.id')->firstOrFail();
        $cgkTech = User::where('email', 'tech.cgk01@kilatz.id')->firstOrFail();

        $cgkKiosk = Kiosk::where('device_code', 'KLZ-CGK-T3-04')->firstOrFail();
        $damriSchedule = Schedule::where('bus_operator_id', $damriUser->bus_operator_id)->firstOrFail();
        $primajasaSchedule = Schedule::where('bus_operator_id', $primajasaUser->bus_operator_id)->firstOrFail();

        Booking::create([
            'booking_code' => 'KLZ-DMR001',
            'kiosk_id' => $cgkKiosk->id,
            'airport_id' => $cgkKiosk->airport_id,
            'schedule_id' => $damriSchedule->id,
            'bus_operator_id' => $damriUser->bus_operator_id,
            'customer_name' => 'DAMRI Pax',
            'customer_phone' => '+628111112',
            'pax_count' => 1,
            'ticket_subtotal' => 125000,
            'baggage_subtotal' => 0,
            'total_amount' => 125000,
            'platform_fee' => 12500,
            'net_po_amount' => 112500,
            'payment_method' => 'edc',
            'status' => Booking::STATUS_PAID,
            'lock_expires_at' => now()->addMinutes(3),
            'paid_at' => now(),
        ]);

        Booking::create([
            'booking_code' => 'KLZ-PRM001',
            'kiosk_id' => $cgkKiosk->id,
            'airport_id' => $cgkKiosk->airport_id,
            'schedule_id' => $primajasaSchedule->id,
            'bus_operator_id' => $primajasaUser->bus_operator_id,
            'customer_name' => 'PRIMJ Pax',
            'customer_phone' => '+628111113',
            'pax_count' => 1,
            'ticket_subtotal' => 150000,
            'baggage_subtotal' => 0,
            'total_amount' => 150000,
            'platform_fee' => 5000,
            'net_po_amount' => 145000,
            'payment_method' => 'qris',
            'status' => Booking::STATUS_PRINTED,
            'lock_expires_at' => now()->addMinutes(3),
            'paid_at' => now(),
            'printed_at' => now(),
        ]);

        $this->actingAs($damriUser);
        $this->assertTrue(ScheduleResource::getEloquentQuery()->pluck('bus_operator_id')->unique()->all() === [$damriUser->bus_operator_id]);
        $this->assertSame(['KLZ-DMR001'], ManifestBookingResource::getEloquentQuery()->pluck('booking_code')->all());

        $this->actingAs($primajasaUser);
        $this->assertTrue(ScheduleResource::getEloquentQuery()->pluck('bus_operator_id')->unique()->all() === [$primajasaUser->bus_operator_id]);
        $this->assertSame(['KLZ-PRM001'], ManifestBookingResource::getEloquentQuery()->pluck('booking_code')->all());

        $this->actingAs($cgkTech);
        $this->assertSame(['KLZ-CGK-T3-04'], TeknisiKioskResource::getEloquentQuery()->pluck('device_code')->all());
    }

    public function test_filament_panel_login_pages_render_without_errors(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('kilatz-theme.css')->assertSee('KILATZ');
        $this->get('/mitra/login')->assertOk()->assertSee('kilatz-theme.css')->assertSee('KILATZ');
        $this->get('/teknisi/login')->assertOk()->assertSee('kilatz-theme.css')->assertSee('KILATZ');
    }

    public function test_all_panels_support_dark_mode_and_render_dashboards(): void
    {
        $this->assertTrue(Filament::getPanel('admin')->hasDarkMode());
        $this->assertTrue(Filament::getPanel('mitra')->hasDarkMode());
        $this->assertTrue(Filament::getPanel('teknisi')->hasDarkMode());

        $superAdmin = User::where('email', 'admin@kilatz.id')->firstOrFail();
        $poAdmin = User::where('email', 'mitra.damri@kilatz.id')->firstOrFail();
        $technician = User::where('email', 'tech.cgk01@kilatz.id')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('kilatz-theme.css')
            ->assertSee('KILATZ');

        $this->actingAs($superAdmin)->get('/admin/kiosks')->assertOk();
        $this->actingAs($superAdmin)->get('/admin/bookings')->assertOk();

        $this->flushSession();

        $this->actingAs($poAdmin)
            ->get('/mitra')
            ->assertOk()
            ->assertSee('kilatz-theme.css')
            ->assertSee('KILATZ');

        $this->actingAs($poAdmin)->get('/mitra/schedules')->assertOk();
        $this->actingAs($poAdmin)->get('/mitra/manifest-bookings')->assertOk();

        $this->flushSession();

        $this->actingAs($technician)
            ->get('/teknisi')
            ->assertOk()
            ->assertSee('kilatz-theme.css')
            ->assertSee('KILATZ');

        $this->actingAs($technician)->get('/teknisi/teknisi-kiosks')->assertOk();
    }
}
