<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('biller_id')->nullable()->constrained('public.billers')->nullOnDelete();
            $table->uuid('batch_id');
            $table->string('event');

            $table->string('account');
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);

            $table->nullableMorphs('reference');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->foreignId('bill_id')->nullable()->constrained('bills')->nullOnDelete();

            $table->timestamp('occurred_at');
            $table->text('description')->nullable();
            $table->text('meta')->nullable();        // stored encrypted — must be text, not json

            $table->timestamps();

            $table->index(['biller_id', 'occurred_at']);
            $table->index(['account', 'occurred_at']);
            $table->index(['event', 'reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
