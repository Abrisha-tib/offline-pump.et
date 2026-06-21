<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->json('pricing_slabs_government')->nullable()->after('meter_rent_company');
            $table->json('pricing_slabs_industry')->nullable()->after('pricing_slabs_government');
            $table->decimal('meter_rent_government', 10, 2)->default(0)->after('pricing_slabs_industry');
            $table->decimal('meter_rent_industry', 10, 2)->default(0)->after('meter_rent_government');
        });
    }

    public function down(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->dropColumn([
                'pricing_slabs_government',
                'pricing_slabs_industry',
                'meter_rent_government',
                'meter_rent_industry',
            ]);
        });
    }
};
