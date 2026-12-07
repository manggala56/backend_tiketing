<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bus_operator_id')->constrained('bus_operators')->cascadeOnDelete();
            $table->string('name');
            $table->string('seat_layout', 16)->default('2-2');
            $table->unsignedInteger('standard_capacity')->default(40);
            $table->unsignedBigInteger('extra_baggage_fee')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_classes');
    }
};
