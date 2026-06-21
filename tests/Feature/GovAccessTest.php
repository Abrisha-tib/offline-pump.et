<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserInTenant;
use App\Http\Middleware\RequireTenant;
use App\Http\Middleware\ResolveTenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GovAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeGov(): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'gov', 'guard_name' => 'web']);
        /** @var User $user */
        $user = User::factory()->create(['role' => 'gov']);
        $user->syncRoles([$role->name]);

        return $user;
    }

    private function makeWorker(): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'worker', 'guard_name' => 'web']);
        /** @var User $user */
        $user = User::factory()->create(['role' => 'worker']);
        $user->syncRoles([$role->name]);

        return $user;
    }

    public function test_gov_can_access_unified_dashboard(): void
    {
        $user = $this->makeGov();
        $user->givePermissionTo('view_dashboard');

        $this->withoutMiddleware([
            ResolveTenant::class,
            RequireTenant::class,
            EnsureUserInTenant::class,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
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
}
