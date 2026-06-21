<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            // When false: photo is used for OCR verification only, then discarded.
            // When true:  photo is stored on disk as a permanent audit record.
            // Keeping this off saves significant storage at scale (100k+ readings/month).
            $table->boolean('store_meter_photos')->default(false)->after('require_meter_photo');
        });
    }

    public function down(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->dropColumn('store_meter_photos');
        });
    }
};
