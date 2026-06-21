<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Miscellaneous charges — payments that are separate from monthly water bills.
     *
     * Examples: registration fee, connection fee, reconnection fee, illegal
     * connection penalty, meter replacement fee, administrative fine, etc.
     *
     * Each charge gets a unique charge_code (e.g. CHG-2026-00142) which is used
     * as the Telebirr merch_order_id so the webhook can resolve it independently
     * of the regular bill payment flow.
     *
     * Payment flow:
     *   1. Admin/Registrar creates a MiscCharge → status = pending
     *   2. Customer pays via Telebirr (merch_order_id = "CHG-{charge_id}")
     *   3. Webhook resolves the charge, creates a Payment record, marks charge paid
     */
    public function up(): void
    {
        Schema::create('misc_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();

            // Human-readable unique code used as Telebirr reference
            $table->string('charge_code', 30)->unique();

            $table->string('charge_type', 50)
                ->comment('registration, connection, reconnection, penalty, meter_replacement, other');

            $table->string('description')->nullable()
                ->comment('Free-text detail, e.g. "Illegal connection fine – kebele 05"');

            $table->decimal('amount', 12, 2);

            $table->enum('status', ['pending', 'paid', 'cancelled'])->default('pending');

            // Set when paid
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('paid_at')->nullable();

            $table->foreignId('charged_by')->nullable()->constrained('public.users')->nullOnDelete();
            $table->timestamps();

            $table->index('customer_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('misc_charges');
    }
};
