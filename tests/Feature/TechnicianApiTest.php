<?php

namespace Tests\Feature;

use App\Models\Kiosk;
use App\Models\TechnicianSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TechnicianApiTest extends TestCase
{
    use RefreshDatabase;

    private string $cgkCode = 'KLZ-CGK-T3-04';

    private string $cgkToken = 'klz_dev_9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c';

    private string $subCode = 'KLZ-SUB-T1-01';

    private string $subToken = 'klz_dev_sub_1234567890abcdef12345678';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_technician_auth_and_airport_scoping(): void
    {
        // Wrong PIN returns 401
        $this->withHeaders([
            'X-Kiosk-Code' => $this->cgkCode,
            'Authorization' => 'Bearer '.$this->cgkToken,
        ])->postJson('/api/v1/kiosk/technician/auth', [
            'identifier' => 'tech.cgk01@kilatz.id',
            'pin' => '000000',
        ])->assertStatus(401)
            ->assertJsonPath('error_code', 'UNAUTHENTICATED');

        // CGK technician rejected at SUB kiosk
        $this->withHeaders([
            'X-Kiosk-Code' => $this->subCode,
            'Authorization' => 'Bearer '.$this->subToken,
        ])->postJson('/api/v1/kiosk/technician/auth', [
            'identifier' => 'tech.cgk01@kilatz.id',
            'pin' => '482910',
        ])->assertStatus(401)
            ->assertJsonPath('error_code', 'UNAUTHENTICATED');

        // Valid CGK technician succeeds
        $this->withHeaders([
            'X-Kiosk-Code' => $this->cgkCode,
            'Authorization' => 'Bearer '.$this->cgkToken,
        ])->postJson('/api/v1/kiosk/technician/auth', [
            'identifier' => 'TECH-CGK-01',
            'pin' => '482910',
        ])->assertOk()
            ->assertJsonPath('data.expires_in_seconds', 900)
            ->assertJsonPath('data.technician.airport_code', 'CGK');
    }

    public function test_invalid_or_expired_tech_token_returns_403(): void
    {
        $this->withHeaders([
            'X-Kiosk-Code' => $this->cgkCode,
            'Authorization' => 'Bearer '.$this->cgkToken,
            'X-Technician-Token' => 'klz_tech_invalid',
        ])->patchJson('/api/v1/kiosk/technician/config', [
            'is_maintenance' => true,
        ])->assertStatus(403)
            ->assertJsonPath('error_code', 'TECH_TOKEN_INVALID');

        $authRes = $this->withHeaders([
            'X-Kiosk-Code' => $this->cgkCode,
            'Authorization' => 'Bearer '.$this->cgkToken,
        ])->postJson('/api/v1/kiosk/technician/auth', [
            'identifier' => 'tech.cgk01@kilatz.id',
            'pin' => '482910',
        ])->assertOk();

        $techToken = $authRes->json('data.tech_token');
        TechnicianSession::query()->update(['expires_at' => now()->subMinute()]);

        $this->withHeaders([
            'X-Kiosk-Code' => $this->cgkCode,
            'Authorization' => 'Bearer '.$this->cgkToken,
            'X-Technician-Token' => $techToken,
        ])->patchJson('/api/v1/kiosk/technician/config', [
            'is_maintenance' => true,
        ])->assertStatus(403)
            ->assertJsonPath('error_code', 'TECH_TOKEN_INVALID');
    }

    public function test_technician_can_update_config_and_refill_paper(): void
    {
        $authRes = $this->withHeaders([
            'X-Kiosk-Code' => $this->cgkCode,
            'Authorization' => 'Bearer '.$this->cgkToken,
        ])->postJson('/api/v1/kiosk/technician/auth', [
            'identifier' => 'tech.cgk01@kilatz.id',
            'pin' => '482910',
        ])->assertOk();

        $techToken = $authRes->json('data.tech_token');

        $this->withHeaders([
            'X-Kiosk-Code' => $this->cgkCode,
            'Authorization' => 'Bearer '.$this->cgkToken,
            'X-Technician-Token' => $techToken,
        ])->patchJson('/api/v1/kiosk/technician/config', [
            'is_maintenance' => false,
            'display_config' => [
                'aspect_ratio' => '4:5',
                'ui_scale' => 0.95,
                'safe_top_offset' => 40,
                'default_locale' => 'id',
                'supported_locales' => ['id', 'en'],
            ],
        ])->assertOk()
            ->assertJsonPath('data.display_config.aspect_ratio', '4:5')
            ->assertJsonPath('data.display_config.safe_top_offset', 40);

        $kiosk = Kiosk::where('device_code', $this->cgkCode)->firstOrFail();
        $this->assertSame('4:5', $kiosk->display_config['aspect_ratio']);
        $this->assertNotNull($kiosk->config_updated_at);

        $kiosk->update(['paper_remaining_pct' => 12.00, 'printer_status' => 'low_paper']);

        $this->withHeaders([
            'X-Kiosk-Code' => $this->cgkCode,
            'Authorization' => 'Bearer '.$this->cgkToken,
            'X-Technician-Token' => $techToken,
        ])->postJson('/api/v1/kiosk/technician/maintenance-log', [
            'action_type' => 'refill_paper',
            'notes' => 'Ganti roll thermal 80mm baru.',
        ])->assertStatus(201)
            ->assertJsonPath('data.paper_remaining_pct', 100);

        $kiosk->refresh();
        $this->assertSame(100.0, (float) $kiosk->paper_remaining_pct);
        $this->assertSame('ok', $kiosk->printer_status);
    }
}
