<?php

namespace Database\Seeders;

use App\Models\Biller;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{

    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
        ]);

        // ── Super Admin ───────────────────────────────────────────────────────
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@palabapay.com'],
            [
                'name'      => 'Super Admin',
                'password'  => Hash::make('Admin@1234'),
                'role'      => 'super-admin',
                'status'    => 'active',
                'tenant_id' => null,
            ]
        );

        if (! $superAdmin->hasRole('super-admin')) {
            $superAdmin->assignRole('super-admin');
        }

        // ── Tenants (formerly Billers) ───────────────────────────────────────────────
        // Note: Tenant schemas are created by MigrateWithSchema command based on billers table.
        // This seeder creates tenant records in the tenants table directly (without triggering schema creation)
        // and then seeds users within those schemas.
        $billers = Biller::all();

        foreach ($billers as $biller) {
            $tenantId = \App\Support\BillerCodeIdGenerator::slugify($biller->biller_code);

            // Insert directly into tenants table to avoid triggering database creation
            // Note: tenants table only has id, data, timestamps - name is stored in data JSON
            DB::table('tenants')->insertOrIgnore([
                'id' => $tenantId,
                'data' => json_encode([
                    'name' => $biller->name,
                    'biller_code' => $biller->biller_code,
                    'active' => $biller->active,
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $tenant = \App\Models\Tenant::find($tenantId);
            $this->seedTenantUsers($tenant);
        }
    }

    /**
     * Seed admin users for a given tenant.
     */
    private function seedTenantUsers(\App\Models\Tenant $tenant): void
    {
        $users = [
            [
                'name'     => 'Abebe Girma',
                'username' => "admin_{$tenant->id}",
            ],
        ];

        foreach ($users as $userData) {
            $user = User::firstOrCreate(
                ['username' => $userData['username']],
                [
                    'name'      => $userData['name'],
                    'password'  => Hash::make('Admin@1234'),
                    'role'      => 'admin',
                    'status'    => 'active',
                    'tenant_id' => $tenant->id,
                ]
            );

            if (! $user->hasRole('admin')) {
                $user->assignRole('admin');
            }
        }

        $this->command->info("  Seeded 1 admin user for [{$tenant->name}] — admin_{$tenant->id}");
    }
}
