<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('airport_id')->constrained('airports')->cascadeOnDelete();
            $table->foreignId('route_id')->constrained('routes')->cascadeOnDelete();
            $table->foreignId('bus_operator_id')->constrained('bus_operators')->cascadeOnDelete();
            $table->foreignId('bus_class_id')->constrained('bus_classes')->cascadeOnDelete();
            $table->foreignId('airport_gate_id')->constrained('airport_gates')->cascadeOnDelete();
            $table->timestamp('departure_time');
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('total_quota');
            $table->unsignedInteger('available_quota');
            $table->string('status', 20)->default('scheduled');
            $table->timestamps();

            $table->index(['airport_id', 'route_id', 'departure_time']);
            $table->index(['bus_operator_id', 'departure_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
