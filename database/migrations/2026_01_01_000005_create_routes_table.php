<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('airport_id')->constrained('airports')->cascadeOnDelete();
            $table->string('destination_name');
            $table->string('destination_area');
            $table->unsignedInteger('estimated_minutes');
            $table->boolean('is_popular')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['airport_id', 'is_active', 'is_popular']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routes');
    }
};
