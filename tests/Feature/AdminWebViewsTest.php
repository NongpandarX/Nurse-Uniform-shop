<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\AttendanceAttempt;
use App\Models\Branch;
use App\Models\DailyClosing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\StockLevel;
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
        $branch = Branch::where('code', 'KKC')->firstOrFail();
        $employee = User::where('branch_id', $branch->id)->where('role', Role::EMPLOYEE)->firstOrFail();
        $variant = ProductVariant::where('sku', 'TOP-002-XL')->firstOrFail();

        StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $branch->id, 'variant_id' => $variant->id],
            ['qty' => 3, 'min_qty' => 7]
        );

        $order = Order::withoutGlobalScopes()->create([
            'order_no' => 'ORD-KKC-202612-0001',
            'branch_id' => $branch->id,
            'user_id' => $employee->id,
            'total_amount' => 750.00,
            'total_items' => 1,
            'payment_method' => 'qr_scan',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_name' => $variant->full_name,
            'unit_price' => 750.00,
            'qty' => 1,
            'subtotal' => 750.00,
        ]);

        $stockCount = StockCount::withoutGlobalScopes()->create([
            'branch_id' => $branch->id,
            'count_date' => now()->toDateString(),
            'status' => 'submitted',
            'revision' => 1,
            'started_by' => $employee->id,
            'submitted_by' => $employee->id,
            'submitted_at' => now(),
        ]);

        StockCountItem::create([
            'stock_count_id' => $stockCount->id,
            'variant_id' => $variant->id,
            'prev_qty' => 5,
            'counted_qty' => 3,
            'diff' => -2,
            'is_confirmed' => true,
            'counted_by' => $employee->id,
            'reason' => 'ขายออกหน้าร้าน',
        ]);

        $attendance = Attendance::withoutGlobalScopes()->create([
            'user_id' => $employee->id,
            'branch_id' => $branch->id,
            'work_date' => now()->toDateString(),
            'check_in_at' => now(),
            'status' => AttendanceStatus::ON_TIME,
            'check_in_distance_m' => 12.5,
        ]);

        AttendanceAttempt::create([
            'user_id' => $employee->id,
            'branch_id' => $branch->id,
            'action' => 'attendance-check-in',
            'lat' => 16.45,
            'lng' => 102.83,
            'accuracy' => 15.0,
            'distance_m' => 250.0,
            'reason' => 'อยู่นอกพื้นที่ร้าน',
            'device_uid' => 'TEST-DEV',
            'ip' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $closing = DailyClosing::withoutGlobalScopes()->create([
            'branch_id' => $branch->id,
            'closing_date' => now()->toDateString(),
            'closed_by' => $employee->id,
            'closed_at' => now(),
            'stock_count_id' => $stockCount->id,
            'low_stock_count' => 1,
            'staff_present' => 1,
            'note' => 'ปิดร้านเรียบร้อย',
        ]);

        $urls = [
            '/admin/dashboard',
            '/admin/branches',
            '/admin/employees',
            '/admin/employees/create',
            "/admin/employees/{$employee->id}/edit",
            '/admin/devices',
            '/admin/products',
            '/admin/stock',
            "/admin/stock/branch/{$branch->id}",
            '/admin/stock/movements',
            '/admin/stock-counts',
            "/admin/stock-counts/{$stockCount->id}",
            '/admin/attendances',
            '/admin/attendances/attempts',
            '/admin/attendances/monthly',
            "/admin/attendances/{$attendance->id}/edit",
            '/admin/checklist-templates',
            '/admin/checklist-reviews',
            '/admin/closings',
            "/admin/closings/{$closing->id}",
            '/admin/sales',
            '/admin/sales/orders',
            "/admin/sales/orders/{$order->id}",
            '/admin/settings',
        ];

        foreach ($urls as $url) {
            $response = $this->actingAs($this->admin)->get($url);
            $response->assertOk();
        }

        // Verify sales order keys render properly
        $this->actingAs($this->admin)->get('/admin/sales/orders')
            ->assertSee('ORD-KKC-202612-0001')
            ->assertSee($employee->name);

        $this->actingAs($this->admin)->get("/admin/sales/orders/{$order->id}")
            ->assertSee('ORD-KKC-202612-0001')
            ->assertSee($variant->full_name);

        $this->actingAs($this->admin)->get('/admin/settings')
            ->assertSee('0658401328')
            ->assertSee('promptpay_id');
    }
}
