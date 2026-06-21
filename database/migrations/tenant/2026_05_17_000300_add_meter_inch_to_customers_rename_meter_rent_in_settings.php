<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add meter_inch to customers
        Schema::table('customers', function (Blueprint $table) {
            // Standard meter sizes in inches: 0.5 (½"), 0.75 (¾"), 1, 1.5, 2, 3, 4
            // Stored as decimal so 0.5 = ½ inch, 1.0 = 1 inch, etc.
            $table->decimal('meter_inch', 4, 2)->nullable()->after('meter_no');
        });

        // Rename meter_rent_* columns to meter_rent_per_inch_* in biller_settings
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->renameColumn('meter_rent_personnel', 'meter_rent_per_inch_personnel');
            $table->renameColumn('meter_rent_company',   'meter_rent_per_inch_company');
            $table->renameColumn('meter_rent_government','meter_rent_per_inch_government');
            $table->renameColumn('meter_rent_industry',  'meter_rent_per_inch_industry');
        });
    }

    public function down(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->renameColumn('meter_rent_per_inch_personnel', 'meter_rent_personnel');
            $table->renameColumn('meter_rent_per_inch_company',   'meter_rent_company');
            $table->renameColumn('meter_rent_per_inch_government','meter_rent_government');
            $table->renameColumn('meter_rent_per_inch_industry',  'meter_rent_industry');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('meter_inch');
        });
    }
};
