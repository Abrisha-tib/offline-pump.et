<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop any existing unique constraint/index on meter_no (PostgreSQL syntax)
        // Schema builder unique() creates a constraint, so we drop the constraint first.
        DB::statement('ALTER TABLE "customers" DROP CONSTRAINT IF EXISTS "customers_meter_no_unique"');
        DB::statement('DROP INDEX IF EXISTS "meter_no"');
        DB::statement('DROP INDEX IF EXISTS "customers_meter_no_unique"');

        // Make the column nullable
        Schema::table('customers', function (Blueprint $table) {
            $table->string('meter_no')->nullable()->change();
        });

        // PostgreSQL allows multiple NULLs in a unique index natively,
        // so we can add the unique constraint directly.
        // The biller-scoped unique (biller_id, meter_no) is handled by
        // 2026_02_18_000200, so we only add the simple unique here if
        // the biller_id column doesn't exist yet.
        if (! Schema::hasColumn('customers', 'biller_id')) {
            if (! $this->indexExists('customers_meter_no_unique')) {
                Schema::table('customers', function (Blueprint $table) {
                    $table->unique('meter_no');
                });
            }
        }
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS "customers_meter_no_unique"');

        Schema::table('customers', function (Blueprint $table) {
            $table->string('meter_no')->nullable(false)->change();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->unique('meter_no');
        });
    }

    private function indexExists(string $indexName): bool
    {
        return DB::selectOne(
            "SELECT 1 FROM pg_indexes WHERE indexname = ?",
            [$indexName]
        ) !== null;
    }
};
