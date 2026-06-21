<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('biller_code')->unique();
            $table->string('merchant_id')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        DB::table('billers')->insert([
            [
                'name' => 'Bahir Dar Water Utility',
                'biller_code' => 'BAHIRDAR',
                'merchant_id' => 'TBRR_MERCHANT_123456',
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Adama Water Utility',
                'biller_code' => 'ADAMA',
                'merchant_id' => 'TBRR_MERCHANT_123456',
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Hawassa Water Utility',
                'biller_code' => 'HAWASSA',
                'merchant_id' => 'TBRR_MERCHANT_123456',
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('billers');
    }
};
