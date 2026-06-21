<?php

declare(strict_types=1);

namespace App\Support;

use Stancl\Tenancy\Contracts\UniqueIdentifierGenerator;

/**
 * Stancl/tenancy ID generator that derives the tenant ID from the biller_code.
 *
 * Instead of a random UUID, the tenant ID becomes the lowercased, underscored
 * biller_code slug — e.g. "BAHIRDAR_WATER" → "bahirdar_water".
 *
 * This means:
 *   - tenant.id  = "bahirdar_water"
 *   - schema     = "t_bahirdar_water"   (via Tenant::getInternalDatabaseName())
 *   - cache tag  = "tenant_bahirdar_water"
 *   - filesystem = "storage/app/tenant_bahirdar_water/"
 *
 * Everything stancl tags with the tenant ID is now human-readable and
 * directly traceable to the biller, with zero UUIDs in play.
 *
 * Usage: set 'id_generator' => BillerCodeIdGenerator::class in config/tenancy.php
 *
 * The generator is called by stancl when you do Tenant::create([...]).
 * It receives the full attribute array, so we pull 'biller_code' out of
 * either the top-level array or the nested 'data' JSON blob.
 */
class BillerCodeIdGenerator implements UniqueIdentifierGenerator
{
    /**
     * Generate a stable, human-readable tenant ID from the biller_code.
     *
     * Stancl calls this with the full tenant attribute array, so $resource
     * is array<string, mixed>. The interface declares it untyped, so we
     * must match that signature and narrow the type ourselves.
     *
     * @param  array<string, mixed>  $resource  The tenant attribute array passed to Tenant::create()
     */
    public static function generate($resource): string
    {
        // Support biller_code at the top level or nested inside 'data'
        $billerCode = $resource['biller_code']
            ?? $resource['data']['biller_code']
            ?? null;

        if (! $billerCode || trim((string) $billerCode) === '') {
            throw new \InvalidArgumentException(
                'BillerCodeIdGenerator requires a non-empty biller_code. ' .
                'Pass it as a top-level key or inside the data[] array when creating a Tenant.'
            );
        }

        return self::slugify((string) $billerCode);
    }

    /**
     * Normalise a biller_code into a safe, lowercase identifier.
     * "BAHIRDAR_WATER" → "bahirdar_water"
     */
    public static function slugify(string $billerCode): string
    {
        $slug = strtolower(trim($billerCode));
        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);

        return trim($slug, '_');
    }
}
