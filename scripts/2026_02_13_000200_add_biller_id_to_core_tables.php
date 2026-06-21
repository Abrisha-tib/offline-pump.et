<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Early biller_id migration — rewritten for PostgreSQL compatibility.
 * The definitive biller_id migration is 2026_02_18_000200 which supersedes this.
 * This migration is kept as a no-op guard so the migration history stays intact.
 * DISABLED: Schema-based multi-tenancy no longer uses biller_id columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        // No-op - biller_id columns are no longer used in schema-based multi-tenancy
    }

    public function down(): void
    {
        // No-op
    }
};
