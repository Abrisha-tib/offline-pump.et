<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserInTenant;
use App\Http\Middleware\RequireTenant;
use App\Http\Middleware\ResolveTenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WorkerAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeWorker(): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'worker', 'guard_name' => 'web']);
        /** @var User $user */
        $user = User::factory()->create(['role' => 'worker']);
        $user->syncRoles([$role->name]);

        return $user;
    }

    private function makeAdmin(): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        /** @var User $user */
        $user = User::factory()->create(['role' => 'admin']);
        $user->syncRoles([$role->name]);

        return $user;
    }

    public function test_worker_can_access_unified_dashboard(): void
    {
        $user = $this->makeWorker();
        $user->givePermissionTo('view_dashboard');

        $this->withoutMiddleware([
            ResolveTenant::class,
            RequireTenant::class,
            EnsureUserInTenant::class,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
    }

    public function test_admin_can_access_unified_dashboard(): void
    {
        $user = $this->makeAdmin();
        $user->givePermissionTo('view_dashboard');

        $this->withoutMiddleware([
            ResolveTenant::class,
            RequireTenant::class,
            EnsureUserInTenant::class,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
    }
}
