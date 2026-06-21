<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Dashboard
            'view_dashboard',
            'view_worker_stats',
            'view_super_dashboard',

            // Dashboard Quick Actions (separate from CRUD permissions)
            'dashboard_quick_customer',
            'dashboard_quick_bill',
            'dashboard_quick_reading',
            'dashboard_quick_lookup',
            'dashboard_quick_payments',
            'dashboard_quick_reports',

            // Customers
            'view_customers',
            'create_customers',
            'edit_customers',
            'delete_customers',
            'import_customers',
            'export_customers',
            'view_customer_qr',
            'regenerate_customer_qr',

            // Meter Readings
            'view_meter_readings',
            'create_meter_readings',
            'edit_meter_readings',
            'delete_meter_readings',
            'approve_meter_readings',
            'generate_bills_from_readings',
            'upload_meter_readings_csv',

            // Bills
            'view_bills',
            'create_bills',
            'edit_bills',
            'delete_bills',
            'assign_bills',
            'apply_bill_penalties',

            // Inventory
            'view_inventory',
            'manage_inventory',

            // Payments
            'view_payments',
            'create_payments',
            'edit_payments',
            'delete_payments',

            // Misc Charges
            'view_misc_charges',
            'create_misc_charges',
            'edit_misc_charges',
            'delete_misc_charges',
            'void_misc_charges',

            // Reports
            'view_reports',
            'export_reports',
            'view_financial_reports',

            // Audits
            'view_audits',
            'view_super_audits',

            // Settings
            'view_settings',
            'edit_settings',
            'manage_tenant_settings',

            // Accounting
            'view_journal_entries',
            'create_journal_entries',
            'edit_journal_entries',
            'delete_journal_entries',
            'export_journal_entries',
            'view_financial_statements',
            'view_chart_of_accounts',

            // Super Admin
            'view_billers',
            'create_billers',
            'edit_billers',
            'delete_billers',
            'view_users',
            'create_users',
            'edit_users',
            'delete_users',
            'view_roles',
            'create_roles',
            'edit_roles',
            'delete_roles',
            'manage_platform_settings',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $this->command->info('Permissions created successfully!');
    }
}
