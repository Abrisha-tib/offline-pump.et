<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->string('locale', 10)->default('en')->after('penalty_percentage');
            $table->string('timezone', 50)->default('Africa/Addis_Ababa')->after('locale');
            $table->string('date_format', 20)->default('d/m/Y')->after('timezone');
            $table->string('currency_display', 10)->default('symbol')->after('date_format');
        });
    }

    public function down(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->dropColumn(['locale', 'timezone', 'date_format', 'currency_display']);
        });
    }
};
