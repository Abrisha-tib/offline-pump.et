<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('audit_logs', 'severity')) {
                $table->string('severity', 20)->default('low')->after('action');
            }
            if (! Schema::hasColumn('audit_logs', 'session_id')) {
                $table->string('session_id')->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('audit_logs', 'geolocation')) {
                $table->jsonb('geolocation')->nullable()->after('ip');
            }
            if (! Schema::hasColumn('audit_logs', 'device_info')) {
                $table->jsonb('device_info')->nullable()->after('user_agent');
            }
            if (! Schema::hasColumn('audit_logs', 'checksum')) {
                $table->string('checksum', 64)->nullable()->after('meta');
            }
            if (! Schema::hasColumn('audit_logs', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->after('updated_at');
            }
        });

        $this->addIndexIfNotExists('audit_logs', ['action']);
        $this->addIndexIfNotExists('audit_logs', ['severity']);
        $this->addIndexIfNotExists('audit_logs', ['session_id']);
        $this->addIndexIfNotExists('audit_logs', ['created_at']);
        $this->addIndexIfNotExists('audit_logs', ['user_id']);
        $this->addIndexIfNotExists('audit_logs', ['auditable_type', 'auditable_id']);
        $this->addIndexIfNotExists('audit_logs', ['created_at', 'user_id']);
    }

    public function down(): void
    {
        $this->dropIndexIfExists('audit_logs', ['action']);
        $this->dropIndexIfExists('audit_logs', ['severity']);
        $this->dropIndexIfExists('audit_logs', ['session_id']);
        $this->dropIndexIfExists('audit_logs', ['created_at']);
        $this->dropIndexIfExists('audit_logs', ['user_id']);
        $this->dropIndexIfExists('audit_logs', ['auditable_type', 'auditable_id']);
        $this->dropIndexIfExists('audit_logs', ['created_at', 'user_id']);

        Schema::table('audit_logs', function (Blueprint $table) {
            foreach (['severity', 'session_id', 'geolocation', 'device_info', 'checksum', 'archived_at'] as $column) {
                if (Schema::hasColumn('audit_logs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    private function indexExists(string $indexName): bool
    {
        return DB::selectOne(
            "SELECT 1 FROM pg_indexes WHERE indexname = ?",
            [$indexName]
        ) !== null;
    }

    private function addIndexIfNotExists(string $table, array $columns): void
    {
        $indexName = $table . '_' . implode('_', $columns) . '_index';

        if (! $this->indexExists($indexName)) {
            Schema::table($table, fn (Blueprint $t) => $t->index($columns));
        }
    }

    private function dropIndexIfExists(string $table, array $columns): void
    {
        $indexName = $table . '_' . implode('_', $columns) . '_index';

        if ($this->indexExists($indexName)) {
            Schema::table($table, fn (Blueprint $t) => $t->dropIndex($columns));
        }
    }
};
