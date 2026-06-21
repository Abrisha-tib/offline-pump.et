<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_logs', 'biller_id')) {
                // Note: No foreign key constraint because billers table is in public schema
                // and this migration runs in tenant schemas. In schema-based multi-tenancy,
                // each tenant schema represents a single biller, so biller_id is redundant.
                // This column is kept for backward compatibility but has no FK constraint.
                $table->unsignedBigInteger('biller_id')->nullable()->after('id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            if (Schema::hasColumn('audit_logs', 'biller_id')) {
                $table->dropColumn('biller_id');
            }
        });
    }
};
