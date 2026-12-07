<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 32)->default('local_admin')->after('password');
            $table->foreignId('airport_id')->nullable()->after('role')->constrained('airports')->nullOnDelete();
            $table->foreignId('bus_operator_id')->nullable()->after('airport_id')->constrained('bus_operators')->nullOnDelete();
            $table->string('employee_code', 64)->nullable()->unique()->after('bus_operator_id');
            $table->string('pin_hash')->nullable()->after('employee_code');
            $table->boolean('is_active')->default(true)->after('pin_hash');

            $table->index(['role', 'airport_id']);
            $table->index(['role', 'bus_operator_id']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'airport_id']);
            $table->dropIndex(['role', 'bus_operator_id']);
            $table->dropConstrainedForeignId('airport_id');
            $table->dropConstrainedForeignId('bus_operator_id');
            $table->dropColumn(['role', 'employee_code', 'pin_hash', 'is_active']);
        });
    }
};
