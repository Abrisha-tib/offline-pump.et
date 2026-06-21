<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserInTenant;
use App\Http\Middleware\RequireTenant;
use App\Http\Middleware\ResolveTenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminReportFilterTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdminUser(): User
    {
        $adminRole = Role::query()->firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        /** @var User $user */
        $user = User::factory()->create([
            'role' => 'admin',
        ]);

        $user->syncRoles([$adminRole->name]);

        return $user;
    }

    private function makeWorkerUser(): User
    {
        $workerRole = Role::query()->firstOrCreate([
            'name' => 'worker',
            'guard_name' => 'web',
        ]);

        /** @var User $user */
        $user = User::factory()->create([
            'role' => 'worker',
        ]);

        $user->syncRoles([$workerRole->name]);

        return $user;
    }

    public function test_admin_reports_index_accepts_filters_and_returns_ok(): void
    {
        $user = $this->makeAdminUser();

        $this->withoutMiddleware([
            ResolveTenant::class,
            RequireTenant::class,
            EnsureUserInTenant::class,
        ]);

        $response = $this->actingAs($user)
            ->get(route('admin.reports.index', [
                'from' => '2024-01-01',
                'to' => '2024-12-31',
                'payment_status' => "success'; DROP TABLE payments;--",
                'channel' => 'card',
                'customer_id' => "1 OR 1=1",
                'bill_status' => 'pending',
            ]));

        $response->assertOk();
    }

    public function test_admin_reports_requires_admin_role(): void
    {
        $user = $this->makeWorkerUser();

        $this->withoutMiddleware([
            ResolveTenant::class,
            RequireTenant::class,
            EnsureUserInTenant::class,
        ]);

        $response = $this->actingAs($user)->get(route('admin.reports.index'));

        $response->assertForbidden();
    }
}
