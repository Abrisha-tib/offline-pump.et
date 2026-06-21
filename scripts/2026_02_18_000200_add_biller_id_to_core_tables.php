<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Definitive biller_id migration for column-based multi-tenancy.
 * DISABLED: Schema-based multi-tenancy no longer uses biller_id columns.
 * This migration is kept as a no-op for migration history compatibility.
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
