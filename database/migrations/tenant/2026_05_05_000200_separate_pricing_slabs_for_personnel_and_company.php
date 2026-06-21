<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            // Rename existing column to personnel pricing
            $table->renameColumn('pricing_slabs', 'pricing_slabs_personnel');
            // Add company pricing column
            $table->json('pricing_slabs_company')->nullable()->after('pricing_slabs_personnel');
        });
    }

    public function down(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->dropColumn('pricing_slabs_company');
            $table->renameColumn('pricing_slabs_personnel', 'pricing_slabs');
        });
    }
};
