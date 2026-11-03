<?php

namespace Tests\Unit;

use App\Enums\ProductCategory;
use App\Enums\Size;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockNotificationUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_variant_full_name_formatting(): void
    {
        $top = Product::create([
            'code' => 'TOP-999',
            'name' => 'เสื้อพยาบาลคอบัว',
            'category' => ProductCategory::TOP,
            'has_sizes' => true,
            'is_active' => true,
        ]);

        $variantWithSize = ProductVariant::create([
            'product_id' => $top->id,
            'sku' => 'TOP-999-M',
            'size' => Size::M,
            'option' => null,
            'sort' => 1,
            'is_active' => true,
        ]);

        $this->assertEquals('เสื้อพยาบาลคอบัว (M)', $variantWithSize->full_name);

        $pants = Product::create([
            'code' => 'PANTS-999',
            'name' => 'กางเกง',
            'category' => ProductCategory::PANTS,
            'has_sizes' => true,
            'is_active' => true,
        ]);

        $variantWithOptionAndSize = ProductVariant::create([
            'product_id' => $pants->id,
            'sku' => 'PANTS-999-PLUS-XL',
            'size' => Size::XL,
            'option' => 'plus',
            'sort' => 2,
            'is_active' => true,
        ]);

        $this->assertEquals('กางเกง (plus XL)', $variantWithOptionAndSize->full_name);

        $belt = Product::create([
            'code' => 'ACC-999',
            'name' => 'เข็มขัด',
            'category' => ProductCategory::ACCESSORY,
            'has_sizes' => false,
            'is_active' => true,
        ]);

        $variantWithoutSize = ProductVariant::create([
            'product_id' => $belt->id,
            'sku' => 'ACC-999',
            'size' => null,
            'option' => null,
            'sort' => 3,
            'is_active' => true,
        ]);

        $this->assertEquals('เข็มขัด', $variantWithoutSize->full_name);
    }

    public function test_stock_level_helpers_and_scopes(): void
    {
        $branch = Branch::create([
            'code' => 'TEST',
            'name' => 'สาขาทดสอบ',
            'is_active' => true,
        ]);

        $product = Product::create([
            'code' => 'ACC-TEST',
            'name' => 'หมวกพยาบาล',
            'category' => ProductCategory::HAT,
            'has_sizes' => false,
            'is_active' => true,
        ]);

        $variant1 = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'TEST-001',
            'sort' => 1,
            'is_active' => true,
        ]);

        $variant2 = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'TEST-002',
            'sort' => 2,
            'is_active' => true,
        ]);

        $variant3 = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'TEST-003',
            'sort' => 3,
            'is_active' => true,
        ]);

        // 1. หมดสต็อก (qty = 0)
        $outLevel = StockLevel::create([
            'branch_id' => $branch->id,
            'variant_id' => $variant1->id,
            'qty' => 0,
            'min_qty' => 5,
        ]);

        // 2. ใกล้หมด (qty = 3 <= 5)
        $lowLevel = StockLevel::create([
            'branch_id' => $branch->id,
            'variant_id' => $variant2->id,
            'qty' => 3,
            'min_qty' => 5,
        ]);

        // 3. ปกติ (qty = 12 > 5)
        $normalLevel = StockLevel::create([
            'branch_id' => $branch->id,
            'variant_id' => $variant3->id,
            'qty' => 12,
            'min_qty' => 5,
        ]);

        $this->assertTrue($outLevel->isOutOfStock());
        $this->assertFalse($outLevel->isLowStock());

        $this->assertTrue($lowLevel->isLowStock());
        $this->assertFalse($lowLevel->isOutOfStock());

        $this->assertFalse($normalLevel->isLowStock());
        $this->assertFalse($normalLevel->isOutOfStock());

        // Test Scopes
        $this->assertEquals(1, StockLevel::outOfStock()->count());
        $this->assertEquals(1, StockLevel::lowStock()->count());
        $this->assertEquals(2, StockLevel::needsRestock()->count());
    }
}

