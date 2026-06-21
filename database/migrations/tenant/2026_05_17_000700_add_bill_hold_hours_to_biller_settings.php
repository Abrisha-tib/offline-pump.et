<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add bill_hold_hours to biller_settings.
     *
     * When > 0, newly recorded meter readings are held for this many hours
     * before a bill is generated. This gives supervisors a review window to
     * catch data-entry errors and anomalous readings before customers are billed.
     *
     * Default: 48 hours.
     * Set to 0 to disable the hold and generate bills immediately (old behaviour).
     */
    public function up(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('bill_hold_hours')
                ->default(48)
                ->after('due_date_offset_days')
                ->comment('Hours to hold a reading before auto-generating its bill. 0 = immediate.');
        });
    }

    public function down(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->dropColumn('bill_hold_hours');
        });
    }
};
