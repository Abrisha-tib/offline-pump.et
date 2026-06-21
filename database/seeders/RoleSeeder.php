<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'super-admin', 'guard_name' => 'web'],
            ['name' => 'admin', 'guard_name' => 'web'],
            ['name' => 'finance', 'guard_name' => 'web'],
            ['name' => 'worker', 'guard_name' => 'web'],
            ['name' => 'gov', 'guard_name' => 'web'],
            ['name' => 'registrar', 'guard_name' => 'web'],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(
                ['name' => $role['name'], 'guard_name' => $role['guard_name']],
                $role
            );
        }

        // Assign permissions to roles
        $this->assignRolePermissions();

        $this->command->info('Roles and permissions assigned successfully!');
    }

    private function assignRolePermissions(): void
    {
        // super-admin: all permissions
        $superAdmin = Role::findByName('super-admin', 'web');
        $superAdmin->syncPermissions([]); // clear first, then assign all
        $superAdmin->givePermissionTo(\Spatie\Permission\Models\Permission::all());

        // admin
        Role::findByName('admin', 'web')->syncPermissions([
            'view_dashboard',
            'view_customers', 'create_customers', 'edit_customers', 'delete_customers',
            'import_customers', 'export_customers', 'view_customer_qr', 'regenerate_customer_qr',
            'view_meter_readings', 'create_meter_readings', 'edit_meter_readings',
            'approve_meter_readings', 'generate_bills_from_readings', 'upload_meter_readings_csv',
            'view_bills', 'edit_bills', 'delete_bills',
            'view_inventory', 'manage_inventory',
            'view_payments',
            'view_reports', 'export_reports',
            'view_audits',
            'view_settings', 'edit_settings',
            'manage_tenant_settings',
            'view_misc_charges', 'create_misc_charges', 'edit_misc_charges', 'delete_misc_charges', 'void_misc_charges',
            'view_journal_entries', 'create_journal_entries',
            'view_financial_statements',
        ]);

        // worker
        Role::findByName('worker', 'web')->syncPermissions([
            'view_dashboard',
            'view_customers',
            'view_meter_readings', 'create_meter_readings', 'edit_meter_readings',
            'view_bills', 'assign_bills', 'apply_bill_penalties',
            'view_customer_qr',
        ]);

        // finance
        Role::findByName('finance', 'web')->syncPermissions([
            'view_dashboard',
            'view_customers',
            'view_bills',
            'view_payments',
            'view_reports', 'export_reports',
            'view_journal_entries', 'create_journal_entries', 'edit_journal_entries', 'delete_journal_entries',
            'export_journal_entries',
            'view_financial_statements',
            'view_chart_of_accounts',
        ]);

        // gov
        Role::findByName('gov', 'web')->syncPermissions([
            'view_dashboard',
            'view_customers',
            'view_reports',
            'view_audits',
        ]);

        // registrar
        Role::findByName('registrar', 'web')->syncPermissions([
            'view_dashboard',
            'view_customers', 'create_customers', 'edit_customers', 'delete_customers',
            'import_customers',
            'view_customer_qr', 'regenerate_customer_qr',
        ]);
    }
}
