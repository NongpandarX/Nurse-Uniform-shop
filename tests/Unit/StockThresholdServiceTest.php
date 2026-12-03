<?php

namespace Tests\Unit;

use App\Enums\ProductCategory;
use App\Enums\Size;
use App\Enums\StockReason;
use App\Events\AbnormalStockDrop;
use App\Events\LowStockDetected;
use App\Events\OutOfStockDetected;
use App\Models\Branch;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\StockLevel;
use App\Models\User;
use App\Services\StockService;
use App\Services\StockThresholdService;
use Database\Seeders\BranchSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\StockLevelSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class StockThresholdServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            BranchSeeder::class,
            UserSeeder::class,
            SettingSeeder::class,
            ProductSeeder::class,
            StockLevelSeeder::class,
        ]);
    }

    public function test_recommended_min_qty_by_category_and_size_tier(): void
    {
        // เสื้อพยาบาล: S/M/L = 3, SS/XL/XXL = 2, SSS/3XL/4XL/5XL = 1
        $this->assertEquals(3, StockThresholdService::getMinQty(ProductCategory::TOP, Size::S));
        $this->assertEquals(3, StockThresholdService::getMinQty(ProductCategory::TOP, Size::M));
        $this->assertEquals(3, StockThresholdService::getMinQty(ProductCategory::TOP, Size::L));
        $this->assertEquals(2, StockThresholdService::getMinQty(ProductCategory::TOP, Size::SS));
        $this->assertEquals(2, StockThresholdService::getMinQty(ProductCategory::TOP, Size::XL));
        $this->assertEquals(2, StockThresholdService::getMinQty(ProductCategory::TOP, Size::XXL));
        $this->assertEquals(1, StockThresholdService::getMinQty(ProductCategory::TOP, Size::SSS));
        $this->assertEquals(1, StockThresholdService::getMinQty(ProductCategory::TOP, Size::THREE_XL));
        $this->assertEquals(1, StockThresholdService::getMinQty(ProductCategory::TOP, Size::FIVE_XL));

        // กางเกง: S/M/L/XL = 5, SSS/SS/XXL = 3, 3XL/4XL/5XL = 2
        $this->assertEquals(5, StockThresholdService::getMinQty(ProductCategory::PANTS, Size::S));
        $this->assertEquals(5, StockThresholdService::getMinQty(ProductCategory::PANTS, Size::XL));
        $this->assertEquals(3, StockThresholdService::getMinQty(ProductCategory::PANTS, Size::SS));
        $this->assertEquals(3, StockThresholdService::getMinQty(ProductCategory::PANTS, Size::XXL));
        $this->assertEquals(2, StockThresholdService::getMinQty(ProductCategory::PANTS, Size::THREE_XL));
        $this->assertEquals(2, StockThresholdService::getMinQty(ProductCategory::PANTS, Size::FIVE_XL));

        // กระโปรง: S/M/L = 3, SS/XL/XXL = 2, SSS/3XL/4XL/5XL = 1
        $this->assertEquals(3, StockThresholdService::getMinQty(ProductCategory::SKIRT, Size::M));
        $this->assertEquals(2, StockThresholdService::getMinQty(ProductCategory::SKIRT, Size::XL));
        $this->assertEquals(1, StockThresholdService::getMinQty(ProductCategory::SKIRT, Size::FOUR_XL));

        // หมวก & อุปกรณ์เสริม = 5
        $this->assertEquals(5, StockThresholdService::getMinQty(ProductCategory::HAT, null));
        $this->assertEquals(5, StockThresholdService::getMinQty(ProductCategory::ACCESSORY, null));
    }

    public function test_apply_thresholds_command_updates_stock_levels_from_settings(): void
    {
        Setting::set('min_qty_top_core', 4, 'int');
        Setting::set('min_qty_pants_core', 6, 'int');

        $this->artisan('stock:apply-thresholds')->assertExitCode(0);

        $branch = Branch::where('code', 'KKC')->firstOrFail();
        $topM = ProductVariant::where('sku', 'TOP-001-M')->firstOrFail();
        $pantsM = ProductVariant::where('sku', 'PANTS-024-NORMAL-M')->firstOrFail();

        $this->assertEquals(4, StockLevel::withoutGlobalScopes()->where('branch_id', $branch->id)->where('variant_id', $topM->id)->value('min_qty'));
        $this->assertEquals(6, StockLevel::withoutGlobalScopes()->where('branch_id', $branch->id)->where('variant_id', $pantsM->id)->value('min_qty'));
    }

    public function test_selling_one_item_from_low_stock_does_not_trigger_false_abnormal_drop(): void
    {
        Event::fake([AbnormalStockDrop::class, LowStockDetected::class, OutOfStockDetected::class]);

        $admin = User::where('role', 'admin')->firstOrFail();
        $branch = Branch::where('code', 'KKC')->firstOrFail();
        $variant = ProductVariant::where('sku', 'TOP-001-M')->firstOrFail();
        $stockService = app(StockService::class);

        $this->actingAs($admin);

        // ตั้งสต็อก 2 ชิ้น แล้วขายออก 1 ชิ้น (ลด 50% แต่ยอดเดิมมีแค่ 2 ไม่ใช่ลดผิดปกติ)
        $stockService->change($branch->id, $variant->id, 2, StockReason::RECEIVE);
        $stockService->change($branch->id, $variant->id, 1, StockReason::SOLD);

        Event::assertNotDispatched(AbnormalStockDrop::class);

        // กรณีตั้ง min_qty = 0 ต้องไม่ยิงแจ้งเตือน low/out of stock
        StockLevel::withoutGlobalScopes()
            ->where('branch_id', $branch->id)
            ->where('variant_id', $variant->id)
            ->update(['min_qty' => 0, 'low_stock_alerted_at' => null, 'out_of_stock_alerted_at' => null]);

        $stockService->change($branch->id, $variant->id, 0, StockReason::SOLD);
        Event::assertNotDispatched(OutOfStockDetected::class);
    }

    public function test_admin_can_view_and_apply_thresholds_from_settings_page(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('นโยบายแจ้งเตือน LINE และประหยัดโควต้าข้อความ')
            ->assertSee('เกณฑ์สต็อกขั้นต่ำแยกตามหมวดสินค้าและกลุ่มไซส์')
            ->assertSee('min_qty_top_core')
            ->assertSee('min_qty_pants_core');

        $this->actingAs($admin)
            ->post('/admin/settings/apply-thresholds')
            ->assertRedirect();
    }
}
