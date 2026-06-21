<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            // When enabled, workers must upload a meter photo on every reading submission.
            // If Tesseract is available, the photo is OCR-verified against the entered value.
            // If OCR is unavailable or the meter is unreadable, the reading is saved as
            // pending_review for supervisor audit instead of being rejected outright.
            $table->boolean('require_meter_photo')->default(false)->after('allow_manual_meter_entry');
        });
    }

    public function down(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->dropColumn('require_meter_photo');
        });
    }
};
