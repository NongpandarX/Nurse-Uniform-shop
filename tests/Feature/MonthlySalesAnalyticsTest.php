<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\SalesAnalyticsService;
use Carbon\Carbon;
use Database\Seeders\BranchSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlySalesAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $employeeKkc;
    protected Branch $branchKkc;
    protected Branch $branchNma;
    protected Branch $branchUbp;
    protected Branch $branchCnx;
    protected ProductVariant $variant1;
    protected ProductVariant $variant2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            BranchSeeder::class,
            UserSeeder::class,
            ProductSeeder::class,
        ]);

        $this->admin = User::where('role', 'admin')->first();
        $this->branchKkc = Branch::where('code', 'KKC')->first();
        $this->branchNma = Branch::where('code', 'NMA')->first();
        $this->branchUbp = Branch::where('code', 'UBP')->first();
        $this->branchCnx = Branch::where('code', 'CNX1')->first();

        $this->employeeKkc = User::where('branch_id', $this->branchKkc->id)->first();

        $this->variant1 = ProductVariant::first();
        $this->variant2 = ProductVariant::skip(1)->first();
    }

    /**
     * 1. สรุปยอดขายรวมประจำเดือนคำนวณยอดเงิน จำนวนบิล และจำนวนชิ้นรวมของทุกสาขาถูกต้อง
     */
    public function test_monthly_summary_calculates_totals_across_all_branches(): void
    {
        Carbon::setTestNow('2026-11-15 14:00:00');

        // บิลที่ 1: สาขาขอนแก่น 1,500 บ. (2 ชิ้น)
        $order1 = Order::withoutGlobalScopes()->create([
            'order_no' => 'ORD-KKC-202611-0001',
            'branch_id' => $this->branchKkc->id,
            'user_id' => $this->employeeKkc->id,
            'total_amount' => 1500.00,
            'total_items' => 2,
            'status' => 'paid',
            'paid_at' => Carbon::parse('2026-11-10 11:00:00'),
        ]);

        // บิลที่ 2: สาขาโคราช 800 บ. (1 ชิ้น)
        $order2 = Order::withoutGlobalScopes()->create([
            'order_no' => 'ORD-NMA-202611-0001',
            'branch_id' => $this->branchNma->id,
            'user_id' => $this->admin->id,
            'total_amount' => 800.00,
            'total_items' => 1,
            'status' => 'paid',
            'paid_at' => Carbon::parse('2026-11-12 15:30:00'),
        ]);

        $analytics = app(SalesAnalyticsService::class);
        $summary = $analytics->getMonthlySummary('2026-11');

        $this->assertEquals(2300.00, $summary['total_sales']);
        $this->assertEquals(2, $summary['total_orders']);
        $this->assertEquals(3, $summary['total_items']);
        $this->assertEquals(1150.00, $summary['average_order_value']);
        $this->assertTrue($summary['is_current_month']);

        Carbon::setTestNow();
    }

    /**
     * 2. เมื่อขึ้นเดือนใหม่ (วันที่ 1 ของเดือนใหม่ เวลา 00:00:00) ยอดขายประจำเดือนจะเริ่มนับที่ 0 บาทอัตโนมัติ
     */
    public function test_monthly_summary_resets_to_zero_at_start_of_new_month(): void
    {
        // สร้างบิลในเดือน พฤศจิกายน 2026
        Order::withoutGlobalScopes()->create([
            'order_no' => 'ORD-KKC-202611-0001',
            'branch_id' => $this->branchKkc->id,
            'user_id' => $this->employeeKkc->id,
            'total_amount' => 5000.00,
            'total_items' => 5,
            'status' => 'paid',
            'paid_at' => Carbon::parse('2026-11-28 17:00:00'),
        ]);

        $analytics = app(SalesAnalyticsService::class);

        // วันที่ 1 ธันวาคม 2026 เวลา 00:00:00
        Carbon::setTestNow('2026-12-01 00:00:00');

        $decSummary = $analytics->getMonthlySummary('2026-12');

        // ยอดขายเดือนธันวาคมต้องเป็น 0 ทันที
        $this->assertEquals(0.00, $decSummary['total_sales']);
        $this->assertEquals(0, $decSummary['total_orders']);
        $this->assertEquals(0, $decSummary['total_items']);

        // แต่ยังสามารถดูประวัติของเดือนพฤศจิกายนย้อนหลังได้ครบถ้วน
        $novSummary = $analytics->getMonthlySummary('2026-11');
        $this->assertEquals(5000.00, $novSummary['total_sales']);
        $this->assertEquals(1, $novSummary['total_orders']);

        Carbon::setTestNow();
    }

    /**
     * 3. เปรียบเทียบยอดขายรวมแยกตาม 4 สาขา พร้อมคำนวณ % ส่วนแบ่ง
     */
    public function test_branch_sales_comparison_breaks_down_totals_by_branch(): void
    {
        Carbon::setTestNow('2026-11-15 10:00:00');

        // KKC = 3,000 บ. (60%)
        Order::withoutGlobalScopes()->create([
            'order_no' => 'ORD-KKC-1',
            'branch_id' => $this->branchKkc->id,
            'user_id' => $this->employeeKkc->id,
            'total_amount' => 3000.00,
            'total_items' => 3,
            'status' => 'paid',
            'paid_at' => Carbon::parse('2026-11-05 10:00:00'),
        ]);

        // NMA = 2,000 บ. (40%)
        Order::withoutGlobalScopes()->create([
            'order_no' => 'ORD-NMA-1',
            'branch_id' => $this->branchNma->id,
            'user_id' => $this->admin->id,
            'total_amount' => 2000.00,
            'total_items' => 2,
            'status' => 'paid',
            'paid_at' => Carbon::parse('2026-11-06 11:00:00'),
        ]);

        $analytics = app(SalesAnalyticsService::class);
        $comparison = $analytics->getBranchSalesComparison('2026-11');

        $kkcStat = $comparison->firstWhere('branch_code', 'KKC');
        $nmaStat = $comparison->firstWhere('branch_code', 'NMA');
        $ubpStat = $comparison->firstWhere('branch_code', 'UBP');

        $this->assertEquals(3000.00, $kkcStat['total_sales']);
        $this->assertEquals(60.0, $kkcStat['share_percentage']);

        $this->assertEquals(2000.00, $nmaStat['total_sales']);
        $this->assertEquals(40.0, $nmaStat['share_percentage']);

        $this->assertEquals(0.00, $ubpStat['total_sales']);
        $this->assertEquals(0.0, $ubpStat['share_percentage']);

        Carbon::setTestNow();
    }

    /**
     * 4. สถิติสินค้าขายดีประจำเดือนเรียงลำดับตามจำนวนชิ้น
     */
    public function test_top_selling_products_ranked_by_quantity(): void
    {
        Carbon::setTestNow('2026-11-20 12:00:00');

        $order = Order::withoutGlobalScopes()->create([
            'order_no' => 'ORD-TEST-1',
            'branch_id' => $this->branchKkc->id,
            'user_id' => $this->employeeKkc->id,
            'total_amount' => 3500.00,
            'total_items' => 5,
            'status' => 'paid',
            'paid_at' => Carbon::parse('2026-11-10 10:00:00'),
        ]);

        // Variant 1 ขาย 4 ชิ้น
        OrderItem::create([
            'order_id' => $order->id,
            'variant_id' => $this->variant1->id,
            'product_name' => 'กรุงเทพ ยาว',
            'variant_name' => 'ไซส์ M',
            'unit_price' => 700.00,
            'qty' => 4,
            'subtotal' => 2800.00,
        ]);

        // Variant 2 ขาย 1 ชิ้น
        OrderItem::create([
            'order_id' => $order->id,
            'variant_id' => $this->variant2->id,
            'product_name' => 'กางเกง',
            'variant_name' => 'ไซส์ S',
            'unit_price' => 700.00,
            'qty' => 1,
            'subtotal' => 700.00,
        ]);

        $analytics = app(SalesAnalyticsService::class);
        $topProducts = $analytics->getTopSellingProducts('2026-11');

        $this->assertCount(2, $topProducts);
        $this->assertEquals($this->variant1->id, $topProducts[0]['variant_id']);
        $this->assertEquals(4, $topProducts[0]['total_qty_sold']);
        $this->assertEquals(2800.00, $topProducts[0]['total_revenue']);

        $this->assertEquals($this->variant2->id, $topProducts[1]['variant_id']);
        $this->assertEquals(1, $topProducts[1]['total_qty_sold']);

        Carbon::setTestNow();
    }

    /**
     * 5. พนักงานดูยอดขายวันนี้และรายเดือนของสาขาตนเองผ่าน API
     */
    public function test_api_v1_sales_endpoints_for_employee(): void
    {
        Carbon::setTestNow('2026-11-18 15:00:00');

        // สร้างบิลของสาขาขอนแก่นวันนี้
        Order::withoutGlobalScopes()->create([
            'order_no' => 'ORD-KKC-TODAY',
            'branch_id' => $this->branchKkc->id,
            'user_id' => $this->employeeKkc->id,
            'total_amount' => 1200.00,
            'total_items' => 2,
            'status' => 'paid',
            'paid_at' => Carbon::parse('2026-11-18 10:00:00'),
        ]);

        // 1. GET /api/v1/sales/today
        $responseToday = $this->actingAs($this->employeeKkc)
            ->getJson('/api/v1/sales/today');

        $responseToday->assertOk()
            ->assertJsonPath('total_sales', 1200)
            ->assertJsonPath('total_orders', 1)
            ->assertJsonPath('total_items', 2);

        // 2. GET /api/v1/sales/monthly
        $responseMonth = $this->actingAs($this->employeeKkc)
            ->getJson('/api/v1/sales/monthly?month=2026-11');

        $responseMonth->assertOk()
            ->assertJsonPath('summary.total_sales', 1200)
            ->assertJsonPath('summary.total_orders', 1);

        Carbon::setTestNow();
    }
}
