<?php

namespace Tests\Feature;

use App\Filament\Admin\Pages\FinancialReport;
use App\Filament\Mitra\Pages\MitraFinancialReport;
use App\Models\Booking;
use App\Models\BusOperator;
use App\Models\Kiosk;
use App\Models\Schedule;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinancialReportAndMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_and_mitra_dashboards_render_route_network_map(): void
    {
        $superAdmin = User::where('email', 'admin@kilatz.id')->firstOrFail();
        $poAdmin = User::where('email', 'mitra.damri@kilatz.id')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('klz-map-canvas')
            ->assertSee('tile.openstreetmap.org')
            ->assertSee('kilatzRouteMap')
            ->assertDontSee("OpenStreetMap</a> contributors',")
            ->assertSee('Peta Jaringan Rute Bus Bandara')
            ->assertSee('Stasiun Bandung');

        $this->flushSession();

        $this->actingAs($poAdmin)
            ->get('/mitra')
            ->assertOk()
            ->assertSee('klz-map-canvas')
            ->assertSee('tile.openstreetmap.org')
            ->assertSee('kilatzRouteMap')
            ->assertDontSee("OpenStreetMap</a> contributors',")
            ->assertSee('Peta Rute Layanan Armada PO')
            ->assertSee('Stasiun Bandung');
    }

    public function test_financial_report_computes_commissions_and_enforces_scoping(): void
    {
        $superAdmin = User::where('email', 'admin@kilatz.id')->firstOrFail();
        $cgkAdmin = User::where('email', 'admin.cgk@kilatz.id')->firstOrFail();
        $damriUser = User::where('email', 'mitra.damri@kilatz.id')->firstOrFail();
        $primajasaUser = User::where('email', 'mitra.primajasa@kilatz.id')->firstOrFail();

        $damri = BusOperator::where('code', 'DAMRI')->firstOrFail();
        $primajasa = BusOperator::where('code', 'PRIMJ')->firstOrFail();

        $cgkKiosk = Kiosk::where('device_code', 'KLZ-CGK-T3-04')->firstOrFail();
        $subKiosk = Kiosk::where('device_code', 'KLZ-SUB-T1-01')->firstOrFail();

        $cgkDamriSchedule = Schedule::where('airport_id', $cgkKiosk->airport_id)
            ->where('bus_operator_id', $damri->id)
            ->firstOrFail();
        $cgkPrimajasaSchedule = Schedule::where('airport_id', $cgkKiosk->airport_id)
            ->where('bus_operator_id', $primajasa->id)
            ->firstOrFail();
        $subDamriSchedule = Schedule::where('airport_id', $subKiosk->airport_id)
            ->where('bus_operator_id', $damri->id)
            ->firstOrFail();

        // DAMRI CGK: 200,000 gross -> 10% = 20,000 fee, 180,000 net
        Booking::create([
            'booking_code' => 'KLZ-FIN001',
            'kiosk_id' => $cgkKiosk->id,
            'airport_id' => $cgkKiosk->airport_id,
            'schedule_id' => $cgkDamriSchedule->id,
            'bus_operator_id' => $damri->id,
            'customer_name' => 'Fin DAMRI CGK',
            'customer_phone' => '+6281110001',
            'pax_count' => 2,
            'ticket_subtotal' => 200000,
            'baggage_subtotal' => 0,
            'total_amount' => 200000,
            'platform_fee' => $damri->calculateCommission(200000),
            'net_po_amount' => 200000 - $damri->calculateCommission(200000),
            'payment_method' => 'qris',
            'status' => Booking::STATUS_PAID,
            'lock_expires_at' => now()->addMinutes(3),
            'paid_at' => now(),
        ]);

        // PRIMJ CGK: 150,000 gross -> flat 5,000 fee, 145,000 net
        Booking::create([
            'booking_code' => 'KLZ-FIN002',
            'kiosk_id' => $cgkKiosk->id,
            'airport_id' => $cgkKiosk->airport_id,
            'schedule_id' => $cgkPrimajasaSchedule->id,
            'bus_operator_id' => $primajasa->id,
            'customer_name' => 'Fin PRIMJ CGK',
            'customer_phone' => '+6281110002',
            'pax_count' => 1,
            'ticket_subtotal' => 150000,
            'baggage_subtotal' => 0,
            'total_amount' => 150000,
            'platform_fee' => $primajasa->calculateCommission(150000),
            'net_po_amount' => 150000 - $primajasa->calculateCommission(150000),
            'payment_method' => 'edc',
            'status' => Booking::STATUS_PRINTED,
            'lock_expires_at' => now()->addMinutes(3),
            'paid_at' => now(),
            'printed_at' => now(),
        ]);

        // DAMRI SUB: 70,000 gross -> 10% = 7,000 fee, 63,000 net
        Booking::create([
            'booking_code' => 'KLZ-FIN003',
            'kiosk_id' => $subKiosk->id,
            'airport_id' => $subKiosk->airport_id,
            'schedule_id' => $subDamriSchedule->id,
            'bus_operator_id' => $damri->id,
            'customer_name' => 'Fin DAMRI SUB',
            'customer_phone' => '+6281110003',
            'pax_count' => 2,
            'ticket_subtotal' => 70000,
            'baggage_subtotal' => 0,
            'total_amount' => 70000,
            'platform_fee' => $damri->calculateCommission(70000),
            'net_po_amount' => 70000 - $damri->calculateCommission(70000),
            'payment_method' => 'qris',
            'status' => Booking::STATUS_PAID,
            'lock_expires_at' => now()->addMinutes(3),
            'paid_at' => now(),
        ]);

        // Super Admin sees global totals: Gross 420,000 | Fee 32,000 | Net 388,000
        $this->actingAs($superAdmin)
            ->get('/admin/financial-report')
            ->assertOk()
            ->assertSee('420.000')
            ->assertSee('32.000')
            ->assertSee('388.000');

        $this->flushSession();

        // CGK Local Admin sees only CGK totals: Gross 350,000 | Fee 25,000 | Net 325,000
        $this->actingAs($cgkAdmin)
            ->get('/admin/financial-report')
            ->assertOk()
            ->assertSee('350.000')
            ->assertSee('25.000')
            ->assertSee('325.000')
            ->assertDontSee('KLZ-FIN003');

        $this->flushSession();

        // DAMRI PO Admin sees only DAMRI totals: Gross 270,000 | Fee 27,000 | Net 243,000
        $this->actingAs($damriUser)
            ->get('/mitra/mitra-financial-report')
            ->assertOk()
            ->assertSee('270.000')
            ->assertSee('27.000')
            ->assertSee('243.000')
            ->assertDontSee('Primajasa Airport');

        $this->flushSession();

        // PRIMJ PO Admin sees only PRIMJ totals: Gross 150,000 | Fee 5,000 | Net 145,000
        $this->actingAs($primajasaUser)
            ->get('/mitra/mitra-financial-report')
            ->assertOk()
            ->assertSee('150.000')
            ->assertSee('5.000')
            ->assertSee('145.000')
            ->assertDontSee('DAMRI Airport');

        // Verify CSV export actions work cleanly via Livewire
        $this->actingAs($superAdmin);
        Livewire::test(FinancialReport::class)->callAction('export_csv')->assertFileDownloaded();

        $this->actingAs($damriUser);
        Livewire::test(MitraFinancialReport::class)->callAction('export_csv')->assertFileDownloaded();
    }
}
