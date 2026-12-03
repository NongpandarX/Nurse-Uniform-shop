<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BranchSeeder::class);
        $this->seed(UserSeeder::class);
    }

    public function test_admin_can_login_via_api(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'employee_code' => 'ADMIN-001',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['token', 'user' => ['id', 'employee_code', 'role']])
            ->assertJsonPath('user.role', 'admin');
    }

    public function test_employee_can_login_via_api(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'employee_code' => 'KKC-001',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['token', 'user' => ['id', 'employee_code', 'role', 'branch_id']])
            ->assertJsonPath('user.role', 'employee');
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'employee_code' => 'ADMIN-001',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422);
    }

    public function test_admin_web_login_redirects_to_admin_dashboard(): void
    {
        $response = $this->post('/login', [
            'employee_code' => 'ADMIN-001',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_employee_web_login_redirects_to_checkin(): void
    {
        $response = $this->post('/login', [
            'employee_code' => 'KKC-001',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('test.checkin'));
        $this->assertAuthenticated();
    }

    public function test_root_url_redirects_unauthenticated_user_to_login(): void
    {
        $response = $this->get('/');
        $response->assertRedirect(route('login'));
    }

    public function test_root_url_redirects_admin_to_dashboard(): void
    {
        $admin = User::where('employee_code', 'ADMIN-001')->first();
        $response = $this->actingAs($admin)->get('/');
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_root_url_redirects_employee_to_checkin(): void
    {
        $employee = User::where('employee_code', 'KKC-001')->first();
        $response = $this->actingAs($employee)->get('/');
        $response->assertRedirect(route('test.checkin'));
    }

    public function test_employee_accessing_admin_route_is_forbidden(): void
    {
        $employee = User::where('employee_code', 'KKC-001')->first();
        $response = $this->actingAs($employee)->get('/admin/dashboard');

        $response->assertForbidden();
    }

    public function test_admin_can_logout_via_post_without_419(): void
    {
        $admin = User::where('employee_code', 'ADMIN-001')->first();

        $response = $this->actingAs($admin)->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_can_logout_via_get_without_419(): void
    {
        $admin = User::where('employee_code', 'ADMIN-001')->first();

        $response = $this->actingAs($admin)->get('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_guest_calling_logout_redirects_cleanly_to_login(): void
    {
        $response = $this->post('/logout');
        $response->assertRedirect(route('login'));
    }
}
