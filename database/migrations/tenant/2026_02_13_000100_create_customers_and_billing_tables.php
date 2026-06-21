<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code')->unique();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('kebele')->nullable();
            $table->string('address')->nullable();
            $table->string('meter_no')->unique();
            $table->string('status')->default('active');
            $table->foreignId('created_by')->nullable()->constrained('public.users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->date('billing_month');
            $table->decimal('amount', 12, 2);
            $table->decimal('penalty_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->string('status')->default('pending');
            $table->date('due_date')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('public.users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['customer_id', 'billing_month']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('telebirr_txn_id')->nullable()->unique();
            $table->decimal('amount_paid', 12, 2);
            $table->string('channel')->default('telebirr');
            $table->string('status')->default('initiated');
            $table->timestamp('paid_at')->nullable();
            $table->string('receipt_number')->nullable()->unique();
            $table->text('raw_payload')->nullable();  // stored encrypted — must be text, not json
            $table->foreignId('created_by')->nullable()->constrained('public.users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->longText('html');
            $table->string('pdf_path')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('public.users')->nullOnDelete();
            $table->string('action');
            $table->nullableMorphs('auditable');
            $table->text('ip')->nullable();          // stored encrypted
            $table->text('user_agent')->nullable();  // stored encrypted
            $table->text('meta')->nullable();        // stored encrypted — must be text, not json
            $table->timestamps();
        });

        Schema::create('telebirr_callbacks', function (Blueprint $table) {
            $table->id();
            $table->string('telebirr_txn_id')->unique();
            $table->string('status');
            $table->text('payload');                 // stored encrypted — must be text, not json
            $table->string('signature')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telebirr_callbacks');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('bills');
        Schema::dropIfExists('customers');
    }
};
