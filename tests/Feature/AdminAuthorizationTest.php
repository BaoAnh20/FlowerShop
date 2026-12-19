<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_access_admin_api(): void
    {
        $customer = User::factory()->create(['user_type' => 'customer']);
        Sanctum::actingAs($customer);

        $this->getJson('/api/admin/dashboard')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_unauthenticated_user_cannot_access_admin_api(): void
    {
        $this->getJson('/api/admin/dashboard')
            ->assertUnauthorized();
    }

    public function test_admin_can_access_admin_api(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin']);
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_admin_login_rejects_customer(): void
    {
        $customer = User::factory()->create([
            'user_type' => 'customer',
            'password' => bcrypt('User@123'),
        ]);

        $this->postJson('/api/admin/login', [
            'email' => $customer->email,
            'password' => 'User@123',
        ])->assertForbidden()
            ->assertJsonPath('success', false);
    }
}
