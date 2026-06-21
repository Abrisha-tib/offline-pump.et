<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add charge_id to payments so a payment can be linked to either a
     * regular bill (bill_id) or a miscellaneous charge (charge_id).
     * Exactly one of the two should be set on any given payment.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('charge_id')
                ->nullable()
                ->after('bill_id')
                ->constrained('misc_charges')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['charge_id']);
            $table->dropColumn('charge_id');
        });
    }
};
