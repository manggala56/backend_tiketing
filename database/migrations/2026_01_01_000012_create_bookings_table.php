<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 32)->unique();
            $table->foreignId('kiosk_id')->constrained('kiosks')->cascadeOnDelete();
            $table->foreignId('airport_id')->constrained('airports')->cascadeOnDelete();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->foreignId('bus_operator_id')->constrained('bus_operators')->cascadeOnDelete();
            $table->foreignId('settlement_id')->nullable()->constrained('settlements')->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone', 32);
            $table->unsignedTinyInteger('pax_count');
            $table->unsignedTinyInteger('extra_baggage_count')->default(0);
            $table->string('seat_preference', 16)->nullable();
            $table->unsignedBigInteger('ticket_subtotal');
            $table->unsignedBigInteger('baggage_subtotal')->default(0);
            $table->unsignedBigInteger('total_amount');
            $table->unsignedBigInteger('platform_fee')->default(0);
            $table->unsignedBigInteger('net_po_amount');
            $table->string('payment_method', 16);
            $table->string('payment_ref')->nullable();
            $table->text('qris_payload')->nullable();
            $table->string('card_type', 64)->nullable();
            $table->string('ecr_trace_no', 64)->nullable();
            $table->json('ecr_raw_meta')->nullable();
            $table->string('status', 20)->default('locked');
            $table->timestamp('lock_expires_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'lock_expires_at']);
            $table->index(['schedule_id', 'status']);
            $table->index(['airport_id', 'created_at']);
            $table->index(['bus_operator_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
