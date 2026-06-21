<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct()
    {
        // Permission checks handled via route middleware
    }

    public function index(): View
    {
        $roles = Role::where('guard_name', 'web')
            ->withCount('permissions', 'users')
            ->orderBy('name')
            ->get();

        return view('super.roles.index', compact('roles'));
    }

    public function create(): View
    {
        $permissions = $this->getPermissionsByCategory();
        return view('super.roles.create', compact('permissions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:roles,name,NULL,id,guard_name,web'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
            'mfa_required' => ['nullable', 'boolean'],
        ]);

        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => 'web',
            'mfa_required' => $data['mfa_required'] ?? false,
        ]);

        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('roles.index')->with('status', "Role '{$role->name}' created successfully.");
    }

    public function edit(Role $role): View
    {
        $permissions = $this->getPermissionsByCategory();
        $rolePermissions = $role->permissions->pluck('name')->toArray();
        $usersWithRole = User::whereHas('roles', fn ($q) => $q->where('id', $role->id))
            ->select('id', 'name', 'email')
            ->limit(20)
            ->get();

        return view('super.roles.edit', compact('role', 'permissions', 'rolePermissions', 'usersWithRole'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:roles,name,' . $role->id . ',id,guard_name,web'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
            'mfa_required' => ['nullable', 'boolean'],
        ]);

        $role->update([
            'name' => $data['name'],
            'mfa_required' => $data['mfa_required'] ?? false,
        ]);
        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('roles.index')->with('status', "Role '{$role->name}' updated successfully.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if (in_array($role->name, ['super-admin', 'admin'], true)) {
            return redirect()->route('roles.index')->with('error', 'Cannot delete system roles (super-admin, admin).');
        }

        if ($role->users()->count() > 0) {
            return redirect()->route('roles.index')->with('error', 'Cannot delete role with assigned users. Remove users first.');
        }

        $name = $role->name;
        $role->delete();

        return redirect()->route('roles.index')->with('status', "Role '{$name}' deleted successfully.");
    }

    /**
     * Group permissions by category for the checkbox UI
     */
    private function getPermissionsByCategory(): array
    {
        $all = Permission::where('guard_name', 'web')->orderBy('name')->get();

        $categories = [
            'Dashboard' => [
                'view_dashboard',
                'view_worker_stats',
                'dashboard_quick_customer',
                'dashboard_quick_bill',
                'dashboard_quick_reading',
                'dashboard_quick_lookup',
                'dashboard_quick_payments',
                'dashboard_quick_reports',
            ],
            'Customers' => ['view_customers', 'create_customers', 'edit_customers', 'delete_customers', 'import_customers', 'export_customers', 'view_customer_qr', 'regenerate_customer_qr'],
            'Meter Readings' => ['view_meter_readings', 'create_meter_readings', 'edit_meter_readings', 'approve_meter_readings', 'generate_bills_from_readings', 'upload_meter_readings_csv'],
            'Bills' => ['view_bills', 'edit_bills', 'delete_bills', 'assign_bills', 'apply_bill_penalties'],
            'Inventory' => ['view_inventory', 'manage_inventory'],
            'Payments' => ['view_payments', 'create_payments', 'edit_payments', 'delete_payments'],
            'Misc Charges' => ['view_misc_charges', 'create_misc_charges', 'edit_misc_charges', 'delete_misc_charges', 'void_misc_charges'],
            'Reports' => ['view_reports', 'export_reports'],
            'Audits' => ['view_audits'],
            'Settings' => ['view_settings', 'edit_settings'],
            'Accounting' => ['view_journal_entries', 'create_journal_entries', 'edit_journal_entries', 'delete_journal_entries', 'export_journal_entries', 'view_financial_statements', 'view_chart_of_accounts'],
        ];

        $result = [];
        foreach ($categories as $category => $permissionNames) {
            $items = $all->whereIn('name', $permissionNames)->values();
            if ($items->isNotEmpty()) {
                $result[$category] = $items;
            }
        }

        // Catch any uncategorized permissions
        $categorized = array_merge(...array_values($categories));
        $uncategorized = $all->reject(fn ($p) => in_array($p->name, $categorized, true))->values();
        if ($uncategorized->isNotEmpty()) {
            $result['Other'] = $uncategorized;
        }

        return $result;
    }
}
