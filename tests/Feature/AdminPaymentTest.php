<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserInTenant;
use App\Http\Middleware\RequireTenant;
use App\Http\Middleware\ResolveTenant;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        /** @var User $user */
        $user = User::factory()->create([
            'role' => 'admin',
        ]);

        $user->syncRoles([$role->name]);

        return $user;
    }

    private function makeWorker(): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'worker', 'guard_name' => 'web']);

        /** @var User $user */
        $user = User::factory()->create([
            'role' => 'worker',
        ]);

        $user->syncRoles([$role->name]);

        return $user;
    }

    public function test_payments_index_allows_filters_and_ok_for_admin(): void
    {
        $admin = $this->makeAdmin();

        $this->withoutMiddleware([
            ResolveTenant::class,
            RequireTenant::class,
            EnsureUserInTenant::class,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('payments.index', [
                'status' => "success' OR 1=1 --",
                'channel' => 'card',
                'customer_id' => "1 OR 1=1",
                'bill_id' => "2 OR 1=1",
                'from' => '2024-01-01',
                'to' => '2024-12-31',
                'q' => "abc' OR 'x'='x",
            ]));

        $response->assertOk();
    }

    public function test_payments_show_requires_admin_role(): void
    {
        $worker = $this->makeWorker();

        $this->withoutMiddleware([
            ResolveTenant::class,
            RequireTenant::class,
            EnsureUserInTenant::class,
        ]);

        $payment = Payment::factory()->create();

        $response = $this->actingAs($worker)->get(route('payments.show', $payment->id));

        $response->assertForbidden();
    }
}
