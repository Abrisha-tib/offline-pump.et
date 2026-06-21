<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->string('org_name_en')->nullable();
            $table->string('org_name_am')->nullable();
            $table->string('org_phone')->nullable();
            $table->string('org_email')->nullable();
            $table->text('org_address_en')->nullable();
            $table->text('org_address_am')->nullable();
            $table->string('org_logo_path')->nullable();
            $table->string('org_stamp_path')->nullable();
            $table->string('org_tin')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('biller_settings', function (Blueprint $table) {
            $table->dropColumn([
                'org_name_en',
                'org_name_am',
                'org_phone',
                'org_email',
                'org_address_en',
                'org_address_am',
                'org_logo_path',
                'org_stamp_path',
                'org_tin',
            ]);
        });
    }
};
