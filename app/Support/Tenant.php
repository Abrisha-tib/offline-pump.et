<?php

namespace App\Support;

use App\Models\Biller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Tenant
{
    private static ?Biller $biller = null;

    /**
     * Set the current tenant and switch the PostgreSQL search_path.
     * Pass null to reset to the public (landlord) schema.
     */
    public static function set(?Biller $biller): void
    {
        self::$biller = $biller;
        self::applySearchPath();
    }

    public static function get(): ?Biller
    {
        return self::$biller;
    }

    public static function id(): ?int
    {
        return self::$biller?->id;
    }

    /**
     * The PostgreSQL schema name for the current tenant.
     * Returns 'public' when no tenant is active (landlord context).
     */
    public static function schema(): string
    {
        if (self::$biller === null) {
            return 'public';
        }

        return self::schemaForBiller(self::$biller);
    }

    /**
     * Derive the schema name for a given Biller model.
     * Format: t_{biller_code_lowercase_underscored}
     * e.g. "BAHIRDAR_WATER" → "t_bahirdar_water"
     */
    public static function schemaForBiller(Biller $biller): string
    {
        $slug = Str::lower($biller->biller_code);
        // Replace any non-alphanumeric characters with underscores
        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
        $slug = trim($slug, '_');

        return 't_' . $slug;
    }

    /**
     * Derive the schema name for a given biller code string.
     * Format: t_{biller_code_lowercase_underscored}
     * e.g. "BAHIRDAR_WATER" → "t_bahirdar_water"
     */
    public static function schemaForBillerCode(string $billerCode): string
    {
        $slug = Str::lower($billerCode);
        // Replace any non-alphanumeric characters with underscores
        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
        $slug = trim($slug, '_');

        return 't_' . $slug;
    }

    /**
     * Execute a callback in the context of a specific biller,
     * then restore the previous tenant context.
     */
    public static function runAs(Biller $biller, callable $callback): mixed
    {
        $previous = self::$biller;

        try {
            self::set($biller);
            return $callback($biller);
        } finally {
            self::set($previous);
        }
    }

    /**
     * Execute a callback in the landlord (public schema) context,
     * then restore the previous tenant context.
     */
    public static function runAsLandlord(callable $callback): mixed
    {
        $previous = self::$biller;

        try {
            self::set(null);
            return $callback();
        } finally {
            self::set($previous);
        }
    }

    /**
     * Apply the correct search_path to the active database connection.
     * Tenant schema is searched first, then public (for shared tables like
     * roles, permissions, personal_access_tokens, etc.).
     */
    private static function applySearchPath(): void
    {
        try {
            $schema = self::schema();

            if ($schema === 'public') {
                DB::statement('SET search_path TO public');
            } else {
                // Tenant schema first, then public for shared/landlord tables
                DB::statement("SET search_path TO {$schema}, public");
            }
        } catch (\Throwable) {
            // Silently ignore during early boot (before DB is available)
        }
    }
}
