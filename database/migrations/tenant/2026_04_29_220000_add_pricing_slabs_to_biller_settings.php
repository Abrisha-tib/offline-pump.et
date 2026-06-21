<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->json('pricing_slabs')->nullable()->after('currency_display');
        });
    }

    public function down(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->dropColumn('pricing_slabs');
        });
    }
};
