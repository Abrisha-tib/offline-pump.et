<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            // When false, workers are forced to use the QR scanner and cannot
            // fall back to manual customer search on the meter reading form.
            $table->boolean('allow_manual_meter_entry')->default(false)->after('meter_rent_industry');
        });
    }

    public function down(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->dropColumn('allow_manual_meter_entry');
        });
    }
};
