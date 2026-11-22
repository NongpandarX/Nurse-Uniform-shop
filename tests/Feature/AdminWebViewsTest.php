<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\ChecklistTemplateSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWebViewsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            SettingSeeder::class,
            BranchSeeder::class,
            UserSeeder::class,
            ProductSeeder::class,
            ChecklistTemplateSeeder::class,
        ]);

        $this->admin = User::where('role', 'admin')->first();
    }

    public function test_all_admin_pages_render_successfully(): void
    {
        $urls = [
            '/admin/dashboard',
            '/admin/branches',
            '/admin/employees',
            '/admin/devices',
            '/admin/products',
            '/admin/stock',
            '/admin/stock-counts',
            '/admin/attendances',
            '/admin/attendances/attempts',
            '/admin/attendances/monthly',
            '/admin/checklist-templates',
            '/admin/checklist-reviews',
            '/admin/closings',
            '/admin/sales',
            '/admin/sales/orders',
            '/admin/settings',
        ];

        foreach ($urls as $url) {
            $response = $this->actingAs($this->admin)->get($url);
            $response->assertOk();
        }
    }
}
