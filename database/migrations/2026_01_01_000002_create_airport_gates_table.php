<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airport_gates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('airport_id')->constrained('airports')->cascadeOnDelete();
            $table->string('terminal_name');
            $table->string('gate_code');
            $table->string('zone_description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['airport_id', 'terminal_name', 'gate_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airport_gates');
    }
};
