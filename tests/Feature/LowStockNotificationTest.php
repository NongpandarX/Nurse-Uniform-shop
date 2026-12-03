<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StockReason;
use App\Models\AppNotification;
use App\Models\Branch;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\BranchSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\StockLevelSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LowStockNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $employee;
    protected Branch $branch;
    protected StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            BranchSeeder::class,
            UserSeeder::class,
            ProductSeeder::class,
            StockLevelSeeder::class,
        ]);

        $this->admin = User::where('role', Role::ADMIN)->first();
        $this->employee = User::where('employee_code', 'KKC-001')->first();
        $this->branch = Branch::where('code', 'KKC')->first();
        $this->stockService = app(StockService::class);
    }

    /**
     * 1. ตรวจสอบว่าเมื่อสต็อกลดลงจนถึงเกณฑ์ min_qty จะยิง Event LowStockDetected
     * และสร้าง AppNotification ถึง Admin ด้วยฟอร์แมต ⚠️ {สาขา}: {สินค้า} เหลือ {qty} (ขั้นต่ำ {min_qty})
     */
    public function test_low_stock_triggers_event_and_notifies_admin(): void
    {
        $this->actingAs($this->admin);

        $variant = ProductVariant::whereHas('product', fn($q) => $q->where('has_sizes', false))->first();
        $level = StockLevel::withoutGlobalScopes()
            ->where('branch_id', $this->branch->id)
            ->where('variant_id', $variant->id)
            ->first();

        $minQty = $level->min_qty; // เช่น 5

        // เริ่มต้นมีสต็อก 10 (มากกว่า min_qty)
        $this->stockService->change(
            $this->branch->id,
            $variant->id,
            10,
            StockReason::COUNT,
            null,
            'สต็อกปกติ'
        );

        // ลดสต็อกลงเหลือ 4 (<= min_qty ซึ่งคือ 5)
        $updated = $this->stockService->change(
            $this->branch->id,
            $variant->id,
            4,
            StockReason::DAMAGED,
            null,
            'ชำรุด'
        );

        // ตรวจสอบว่า low_stock_alerted_at ถูกบันทึก
        $this->assertNotNull($updated->fresh()->low_stock_alerted_at);

        // ตรวจสอบว่าแอดมินได้รับการแจ้งเตือน
        $latestNotif = AppNotification::where('user_id', $this->admin->id)
            ->where('type', 'low_stock')
            ->latest('id')
            ->first();

        $this->assertNotNull($latestNotif);
        $this->assertStringContainsString('⚠️', $latestNotif->title);
        $this->assertStringContainsString($this->branch->name, $latestNotif->title);
        $this->assertStringContainsString('เหลือ 4', $latestNotif->title);
        $this->assertStringContainsString("(ขั้นต่ำ {$minQty})", $latestNotif->title);
        $this->assertEquals('low_stock', $latestNotif->data['type']);
        $this->assertEquals($this->branch->id, $latestNotif->data['branch_id']);
        $this->assertEquals($variant->id, $latestNotif->data['variant_id']);
        $this->assertEquals(4, $latestNotif->data['qty']);
    }

    /**
     * 2. ตรวจสอบการกันแจ้งเตือนซ้ำ (Deduplication)
     * เมื่อลดสต็อกลงอีกขณะที่ยัง <= min_qty ต้องไม่สร้าง notification ซ้ำ
     */
    public function test_prevents_duplicate_low_stock_notifications(): void
    {
        $this->actingAs($this->admin);

        // เลือกไซส์หลัก (เช่น S ที่ min_qty = 3) เพื่อทดสอบการลดซ้ำภายในเกณฑ์
        $variant = ProductVariant::where('sku', 'TOP-001-S')->firstOrFail();

        // ตั้งสต็อก 10 แล้วลดเหลือ 3 (เข้าเกณฑ์เตือนครั้งแรก <= min_qty 3)
        $this->stockService->change($this->branch->id, $variant->id, 10, StockReason::COUNT);
        $this->stockService->change($this->branch->id, $variant->id, 3, StockReason::COUNT);

        $notifCountAfterFirstAlert = AppNotification::where('user_id', $this->admin->id)
            ->where('type', 'low_stock')
            ->count();

        $this->assertGreaterThan(0, $notifCountAfterFirstAlert);

        // ลดเหลือ 2 (ยังคง <= min_qty 3)
        $this->stockService->change($this->branch->id, $variant->id, 2, StockReason::COUNT);

        $notifCountAfterSecondChange = AppNotification::where('user_id', $this->admin->id)
            ->where('type', 'low_stock')
            ->count();

        // จำนวนการแจ้งเตือนต้องไม่เพิ่มขึ้น
        $this->assertEquals($notifCountAfterFirstAlert, $notifCountAfterSecondChange);
    }

    /**
     * 3. ตรวจสอบการรีเซ็ตสถานะแจ้งเตือนเมื่อเติมสินค้า
     * เมื่อเติมสต็อกจน > min_qty แล้วต่อมาลดลงต่ำกว่า min_qty อีกครั้ง ต้องแจ้งเตือนใหม่ได้
     */
    public function test_resets_alert_timestamp_on_restock_and_re_alerts(): void
    {
        $this->actingAs($this->admin);

        $variant = ProductVariant::first();
        $level = StockLevel::withoutGlobalScopes()
            ->where('branch_id', $this->branch->id)
            ->where('variant_id', $variant->id)
            ->first();

        $minQty = $level->min_qty;

        // สต็อกลดต่ำกว่า min_qty
        $this->stockService->change($this->branch->id, $variant->id, $minQty, StockReason::COUNT);
        $this->assertNotNull($level->fresh()->low_stock_alerted_at);

        $firstCount = AppNotification::where('user_id', $this->admin->id)
            ->where('type', 'low_stock')
            ->count();

        // เติมสต็อกให้มากกว่า min_qty (เช่น 15)
        $this->stockService->change($this->branch->id, $variant->id, 15, StockReason::RECEIVE);

        // low_stock_alerted_at ต้องถูกรีเซ็ตเป็น null
        $this->assertNull($level->fresh()->low_stock_alerted_at);

        // ลดสต็อกลงต่ำกว่า min_qty อีกครั้ง
        $this->stockService->change($this->branch->id, $variant->id, $minQty, StockReason::COUNT);

        $secondCount = AppNotification::where('user_id', $this->admin->id)
            ->where('type', 'low_stock')
            ->count();

        // ต้องมีการแจ้งเตือนใหม่เพิ่มขึ้น 1 รายการ
        $this->assertEquals($firstCount + 1, $secondCount);
    }

    /**
     * 4. ตรวจสอบเมื่อสต็อกหมดเหลือ 0 (Out of stock)
     * ต้องยิง OutOfStockDetected และสร้างการแจ้งเตือน 🚨 หมดแล้ว รีบเติมของสาขานี้
     */
    public function test_out_of_stock_triggers_event_and_notifies_admin(): void
    {
        $this->actingAs($this->admin);

        $variant = ProductVariant::first();

        // เปลี่ยนสต็อกเป็น 0
        $this->stockService->change($this->branch->id, $variant->id, 0, StockReason::COUNT);

        $latestNotif = AppNotification::where('user_id', $this->admin->id)
            ->where('type', 'out_of_stock')
            ->latest('id')
            ->first();

        $this->assertNotNull($latestNotif);
        $this->assertStringContainsString('🚨', $latestNotif->title);
        $this->assertStringContainsString('หมดแล้ว รีบเติมของสาขานี้', $latestNotif->title);
        $this->assertEquals('out_of_stock', $latestNotif->data['type']);
    }

    /**
     * 5. ตรวจสอบการลดลงผิดปกติ (Abnormal stock drop)
     * เมื่อสต็อกลด >= abnormal_drop_qty หรือ >= abnormal_drop_percent
     */
    public function test_abnormal_stock_drop_notifies_admin(): void
    {
        $this->actingAs($this->admin);

        $variant = ProductVariant::first();

        // เริ่มต้นที่ 25 ชิ้น
        $this->stockService->change($this->branch->id, $variant->id, 25, StockReason::COUNT);

        // ลดฮวบลงเหลือ 5 (ลดลง 20 ชิ้น ซึ่ง >= 10 ชิ้น และ >= 50%)
        $this->stockService->change($this->branch->id, $variant->id, 5, StockReason::COUNT);

        $latestNotif = AppNotification::where('user_id', $this->admin->id)
            ->where('type', 'abnormal_stock_drop')
            ->latest('id')
            ->first();

        $this->assertNotNull($latestNotif);
        $this->assertStringContainsString('🔎', $latestNotif->title);
        $this->assertStringContainsString('ลด 25→5', $latestNotif->title);
    }

    /**
     * 6. ตรวจสอบคำสั่ง Console Scheduler: stock:low-digest (09:00)
     */
    public function test_stock_low_digest_command_summarizes_and_alerts_admins(): void
    {
        $this->actingAs($this->admin);

        $variant = ProductVariant::first();

        // ปรับให้มีสินค้าใกล้หมด 1 รายการ
        $this->stockService->change($this->branch->id, $variant->id, 2, StockReason::COUNT);

        // รันคำสั่ง artisan stock:low-digest
        $this->artisan('stock:low-digest')->assertExitCode(0);

        $digestNotif = AppNotification::where('user_id', $this->admin->id)
            ->where('type', 'low_stock_digest')
            ->latest('id')
            ->first();

        $this->assertNotNull($digestNotif);
        $this->assertStringContainsString('📋 ใกล้หมด', $digestNotif->title);
        $this->assertEquals('low_stock_digest', $digestNotif->data['type']);
    }

    /**
     * 7. ตรวจสอบ API Endpoint GET /api/v1/stock/low
     */
    public function test_api_v1_stock_low_endpoint(): void
    {
        $variant = ProductVariant::first();

        // ปรับสต็อกให้เป็นของใกล้หมด
        $this->stockService->change($this->branch->id, $variant->id, 3, StockReason::COUNT);

        // ทดสอบในฐานะ Admin
        $responseAdmin = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/v1/stock/low?branch_id={$this->branch->id}");

        $responseAdmin->assertOk()
            ->assertJsonStructure([
                'branch_id',
                'count',
                'low_stock_items',
            ]);

        $this->assertGreaterThan(0, $responseAdmin->json('count'));

        // ทดสอบในฐานะ พนักงาน (KKC)
        $responseEmployee = $this->actingAs($this->employee, 'sanctum')
            ->getJson('/api/v1/stock/low');

        $responseEmployee->assertOk();
        $this->assertEquals($this->branch->id, $responseEmployee->json('branch_id'));
    }

    /**
     * 8. ตรวจสอบ In-app Notifications API
     */
    public function test_notifications_api_list_and_mark_as_read(): void
    {
        $this->actingAs($this->admin);

        $variant = ProductVariant::first();
        $this->stockService->change($this->branch->id, $variant->id, 1, StockReason::COUNT);

        $notif = AppNotification::where('user_id', $this->admin->id)->latest('id')->first();
        $this->assertNotNull($notif);

        // ดึงรายการแจ้งเตือนผ่าน API
        $responseList = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/notifications');

        $responseList->assertOk()
            ->assertJsonStructure(['data']);

        // ทำเครื่องหมายอ่านแล้วรายการเดียว
        $responseRead = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/notifications/{$notif->id}/read");

        $responseRead->assertOk();
        $this->assertNotNull($notif->fresh()->read_at);

        // ทำเครื่องหมายอ่านแล้วทั้งหมด
        $responseReadAll = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/notifications/read-all');

        $responseReadAll->assertOk();
    }

    /**
     * 9. ตรวจสอบหน้า Web Admin Dashboard แสดง Low Stock Card และ Recent Notifications
     */
    public function test_admin_dashboard_shows_low_stock_and_notifications(): void
    {
        $variant = ProductVariant::where('sku', 'TOP-001-S')->firstOrFail();
        $this->stockService->change($this->branch->id, $variant->id, 2, StockReason::COUNT);

        $response = $this->actingAs($this->admin)
            ->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('สินค้าใกล้หมด / หมดสต็อก');
        $response->assertSee('การแจ้งเตือนล่าสุด');
        $response->assertSee('⚠️');
    }

    /**
     * 10. ตรวจสอบหน้า Web Admin Stock Show ไฮไลต์สีแดงเมื่อสต็อก <= min_qty
     */
    public function test_admin_stock_show_highlights_low_stock(): void
    {
        $variant = ProductVariant::first();
        $this->stockService->change($this->branch->id, $variant->id, 2, StockReason::COUNT);

        $response = $this->actingAs($this->admin)
            ->get("/admin/stock/branch/{$this->branch->id}");

        $response->assertOk();
        $response->assertSee('cell-low-stock');
    }
}

