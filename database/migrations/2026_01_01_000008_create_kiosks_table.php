<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kiosks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('airport_id')->constrained('airports')->cascadeOnDelete();
            $table->string('device_code', 64)->unique();
            $table->string('terminal_zone');
            $table->string('api_token_hash', 64);
            $table->boolean('is_maintenance')->default(false);
            $table->string('printer_status', 20)->default('ok');
            $table->string('edc_status', 20)->default('ok');
            $table->decimal('paper_remaining_pct', 5, 2)->default(100.00);
            $table->string('app_version', 32)->nullable();
            $table->json('display_config');
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('config_updated_at')->nullable();
            $table->timestamps();

            $table->index(['airport_id', 'device_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kiosks');
    }
};
