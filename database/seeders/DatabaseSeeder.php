<?php

namespace Database\Seeders;

use App\Models\Airport;
use App\Models\AirportGate;
use App\Models\BusClass;
use App\Models\BusOperator;
use App\Models\BusRoute;
use App\Models\Kiosk;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $cgk = Airport::updateOrCreate(
            ['code' => 'CGK'],
            [
                'name' => 'Bandara Soekarno-Hatta',
                'city' => 'Tangerang',
                'timezone' => 'Asia/Jakarta',
                'latitude' => -6.125556,
                'longitude' => 106.655833,
                'is_active' => true,
            ]
        );

        $sub = Airport::updateOrCreate(
            ['code' => 'SUB'],
            [
                'name' => 'Bandara Juanda',
                'city' => 'Surabaya',
                'timezone' => 'Asia/Jakarta',
                'latitude' => -7.379831,
                'longitude' => 112.786858,
                'is_active' => true,
            ]
        );

        $cgkGateT3 = AirportGate::updateOrCreate(
            ['airport_id' => $cgk->id, 'terminal_name' => 'Terminal 3', 'gate_code' => 'Shelter B2'],
            ['zone_description' => 'Terminal 3 — Kedatangan Domestik', 'is_active' => true]
        );

        $cgkGateT2 = AirportGate::updateOrCreate(
            ['airport_id' => $cgk->id, 'terminal_name' => 'Terminal 2', 'gate_code' => 'Shelter A1'],
            ['zone_description' => 'Terminal 2 — Kedatangan', 'is_active' => true]
        );

        $subGateT1 = AirportGate::updateOrCreate(
            ['airport_id' => $sub->id, 'terminal_name' => 'Terminal 1', 'gate_code' => 'Gate Bus 1'],
            ['zone_description' => 'Terminal 1 — Area Bus DAMRI', 'is_active' => true]
        );

        $damri = BusOperator::updateOrCreate(
            ['code' => 'DAMRI'],
            [
                'name' => 'DAMRI Airport',
                'contact_name' => 'Hendra Wijaya',
                'contact_phone' => '+628111000222',
                'commission_type' => 'percentage',
                'commission_value' => 10.00,
                'bank_name' => 'Bank Mandiri',
                'bank_account_number' => '1230009988776',
                'bank_account_name' => 'PERUM DAMRI',
                'is_active' => true,
            ]
        );

        $primajasa = BusOperator::updateOrCreate(
            ['code' => 'PRIMJ'],
            [
                'name' => 'Primajasa Airport',
                'contact_name' => 'Dedi Kurniawan',
                'contact_phone' => '+628111000333',
                'commission_type' => 'flat',
                'commission_value' => 5000.00,
                'bank_name' => 'Bank BCA',
                'bank_account_number' => '5430011223344',
                'bank_account_name' => 'PT PRIMAJASA PERDANARAYA UTAMA',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@kilatz.id'],
            [
                'name' => 'Super Admin KILATZ',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SUPER_ADMIN,
                'airport_id' => null,
                'bus_operator_id' => null,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin.cgk@kilatz.id'],
            [
                'name' => 'Admin Lokal CGK',
                'password' => Hash::make('password'),
                'role' => User::ROLE_LOCAL_ADMIN,
                'airport_id' => $cgk->id,
                'bus_operator_id' => null,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin.sub@kilatz.id'],
            [
                'name' => 'Admin Lokal SUB',
                'password' => Hash::make('password'),
                'role' => User::ROLE_LOCAL_ADMIN,
                'airport_id' => $sub->id,
                'bus_operator_id' => null,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'mitra.damri@kilatz.id'],
            [
                'name' => 'Mitra DAMRI',
                'password' => Hash::make('password'),
                'role' => User::ROLE_PO_ADMIN,
                'airport_id' => null,
                'bus_operator_id' => $damri->id,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'mitra.primajasa@kilatz.id'],
            [
                'name' => 'Mitra Primajasa',
                'password' => Hash::make('password'),
                'role' => User::ROLE_PO_ADMIN,
                'airport_id' => null,
                'bus_operator_id' => $primajasa->id,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'tech.cgk01@kilatz.id'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => User::ROLE_TECHNICIAN,
                'airport_id' => $cgk->id,
                'bus_operator_id' => null,
                'employee_code' => 'TECH-CGK-01',
                'pin_hash' => Hash::make('482910'),
                'is_active' => true,
            ]
        );

        $routeBandung = BusRoute::updateOrCreate(
            ['airport_id' => $cgk->id, 'destination_name' => 'Stasiun Bandung'],
            [
                'destination_area' => 'Bandung',
                'estimated_minutes' => 180,
                'latitude' => -6.912556,
                'longitude' => 107.602389,
                'is_popular' => true,
                'is_active' => true,
            ]
        );

        $routeGambir = BusRoute::updateOrCreate(
            ['airport_id' => $cgk->id, 'destination_name' => 'Gambir — Jakarta Pusat'],
            [
                'destination_area' => 'DKI Jakarta',
                'estimated_minutes' => 55,
                'latitude' => -6.176656,
                'longitude' => 106.830583,
                'is_popular' => true,
                'is_active' => true,
            ]
        );

        $routePurabaya = BusRoute::updateOrCreate(
            ['airport_id' => $sub->id, 'destination_name' => 'Terminal Purabaya'],
            [
                'destination_area' => 'Sidoarjo / Surabaya',
                'estimated_minutes' => 30,
                'latitude' => -7.351639,
                'longitude' => 112.724417,
                'is_popular' => true,
                'is_active' => true,
            ]
        );

        $damriRoyal = BusClass::updateOrCreate(
            ['bus_operator_id' => $damri->id, 'name' => 'Royal Class'],
            [
                'seat_layout' => '2-1',
                'standard_capacity' => 24,
                'extra_baggage_fee' => 25000,
                'is_active' => true,
            ]
        );

        $damriExec = BusClass::updateOrCreate(
            ['bus_operator_id' => $damri->id, 'name' => 'Eksekutif'],
            [
                'seat_layout' => '2-2',
                'standard_capacity' => 40,
                'extra_baggage_fee' => 15000,
                'is_active' => true,
            ]
        );

        $primajasaShuttle = BusClass::updateOrCreate(
            ['bus_operator_id' => $primajasa->id, 'name' => 'Shuttle'],
            [
                'seat_layout' => '1-1',
                'standard_capacity' => 14,
                'extra_baggage_fee' => 10000,
                'is_active' => true,
            ]
        );

        $appTz = config('app.timezone', 'Asia/Jakarta');
        $nowLocal = now('Asia/Jakarta');
        $endOfDay = $nowLocal->copy()->endOfDay()->subMinutes(5);
        $slot1 = $nowLocal->copy()->addMinutes(45)->min($endOfDay)->setTimezone($appTz);
        $slot2 = $nowLocal->copy()->addMinutes(90)->min($endOfDay)->setTimezone($appTz);
        $slot3 = $nowLocal->copy()->addMinutes(120)->min($endOfDay)->setTimezone($appTz);

        if (Schedule::query()->count() === 0) {
            Schedule::create([
                'airport_id' => $cgk->id,
                'route_id' => $routeBandung->id,
                'bus_operator_id' => $damri->id,
                'bus_class_id' => $damriRoyal->id,
                'airport_gate_id' => $cgkGateT3->id,
                'departure_time' => $slot1,
                'price' => 125000,
                'total_quota' => 12,
                'available_quota' => 12,
                'status' => 'scheduled',
            ]);

            Schedule::create([
                'airport_id' => $cgk->id,
                'route_id' => $routeBandung->id,
                'bus_operator_id' => $primajasa->id,
                'bus_class_id' => $primajasaShuttle->id,
                'airport_gate_id' => $cgkGateT2->id,
                'departure_time' => $slot2,
                'price' => 150000,
                'total_quota' => 10,
                'available_quota' => 10,
                'status' => 'scheduled',
            ]);

            Schedule::create([
                'airport_id' => $cgk->id,
                'route_id' => $routeGambir->id,
                'bus_operator_id' => $damri->id,
                'bus_class_id' => $damriExec->id,
                'airport_gate_id' => $cgkGateT3->id,
                'departure_time' => $slot3,
                'price' => 80000,
                'total_quota' => 20,
                'available_quota' => 20,
                'status' => 'scheduled',
            ]);

            Schedule::create([
                'airport_id' => $sub->id,
                'route_id' => $routePurabaya->id,
                'bus_operator_id' => $damri->id,
                'bus_class_id' => $damriExec->id,
                'airport_gate_id' => $subGateT1->id,
                'departure_time' => $slot1,
                'price' => 35000,
                'total_quota' => 20,
                'available_quota' => 20,
                'status' => 'scheduled',
            ]);
        }

        Kiosk::updateOrCreate(
            ['device_code' => 'KLZ-CGK-T3-04'],
            [
                'airport_id' => $cgk->id,
                'terminal_zone' => 'Terminal 3 — Kedatangan',
                'api_token_hash' => hash('sha256', 'klz_dev_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c'),
                'is_maintenance' => false,
                'printer_status' => 'ok',
                'edc_status' => 'ok',
                'paper_remaining_pct' => 85.00,
                'app_version' => '1.0.2',
                'display_config' => Kiosk::defaultDisplayConfig(),
                'last_heartbeat_at' => now(),
                'config_updated_at' => now(),
            ]
        );

        Kiosk::updateOrCreate(
            ['device_code' => 'KLZ-SUB-T1-01'],
            [
                'airport_id' => $sub->id,
                'terminal_zone' => 'Terminal 1 — Kedatangan',
                'api_token_hash' => hash('sha256', 'klz_dev_sub_1234567890abcdef12345678'),
                'is_maintenance' => false,
                'printer_status' => 'ok',
                'edc_status' => 'ok',
                'paper_remaining_pct' => 92.00,
                'app_version' => '1.0.2',
                'display_config' => Kiosk::defaultDisplayConfig(),
                'last_heartbeat_at' => now(),
                'config_updated_at' => now(),
            ]
        );
    }
}
