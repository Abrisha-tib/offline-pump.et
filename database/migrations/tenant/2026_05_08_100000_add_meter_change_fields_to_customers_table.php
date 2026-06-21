<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->boolean('meter_changed')->default(false)->after('status');
            $table->decimal('meter_change_previous_reading', 10, 2)->nullable()->after('meter_changed');
            $table->string('meter_change_reason')->nullable()->after('meter_change_previous_reading');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['meter_changed', 'meter_change_previous_reading', 'meter_change_reason']);
        });
    }
};
