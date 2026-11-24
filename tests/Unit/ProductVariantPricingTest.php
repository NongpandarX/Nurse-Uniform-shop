<?php

namespace Tests\Unit;

use App\Enums\ProductCategory;
use App\Enums\Size;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\BranchSeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductVariantPricingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * ทดสอบราคาเสื้อพยาบาลแขนสั้น ทุกไซส์
     * SSS, SS, S, M = 600
     * L = 650
     * XL, 2XL = 750
     * 3XL = 800
     * 4XL = 850
     * 5XL = 900
     */
    public function test_short_sleeve_top_pricing(): void
    {
        $this->assertEquals(600.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::SSS, null, 'กรุงเทพ สั้น'));
        $this->assertEquals(600.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::SS, null, 'กรุงเทพ สั้น'));
        $this->assertEquals(600.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::S, null, 'กรุงเทพ สั้น'));
        $this->assertEquals(600.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::M, null, 'กรุงเทพ สั้น'));
        $this->assertEquals(650.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::L, null, 'กรุงเทพ สั้น'));
        $this->assertEquals(750.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::XL, null, 'กรุงเทพ สั้น'));
        $this->assertEquals(750.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::XXL, null, 'กรุงเทพ สั้น'));
        $this->assertEquals(800.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::THREE_XL, null, 'กรุงเทพ สั้น'));
        $this->assertEquals(850.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::FOUR_XL, null, 'กรุงเทพ สั้น'));
        $this->assertEquals(900.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::FIVE_XL, null, 'กรุงเทพ สั้น'));
    }

    /**
     * ทดสอบราคาเสื้อพยาบาลแขนยาว ทุกไซส์
     * SSS, SS, S, M = 650
     * L = 700
     * XL, 2XL = 800
     * 3XL = 850
     * 4XL = 900
     * 5XL = 950
     */
    public function test_long_sleeve_top_pricing(): void
    {
        $this->assertEquals(650.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::SSS, null, 'กรุงเทพ ยาว'));
        $this->assertEquals(650.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::SS, null, 'กรุงเทพ ยาว'));
        $this->assertEquals(650.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::S, null, 'กรุงเทพ ยาว'));
        $this->assertEquals(650.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::M, null, 'กรุงเทพ ยาว'));
        $this->assertEquals(700.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::L, null, 'กรุงเทพ ยาว'));
        $this->assertEquals(800.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::XL, null, 'กรุงเทพ ยาว'));
        $this->assertEquals(800.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::XXL, null, 'กรุงเทพ ยาว'));
        $this->assertEquals(850.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::THREE_XL, null, 'กรุงเทพ ยาว'));
        $this->assertEquals(900.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::FOUR_XL, null, 'กรุงเทพ ยาว'));
        $this->assertEquals(950.00, ProductSeeder::getPriceForVariant(ProductCategory::TOP, Size::FIVE_XL, null, 'กรุงเทพ ยาว'));
    }

    /**
     * ทดสอบราคากางเกง
     * SSS, SS, S, S+, M, M+ = 500
     * L, L+, XL, XL+, 2XL, 2XL+ = 550
     * 3XL = 600
     * 4XL = 650
     * 5XL = 700
     */
    public function test_pants_pricing(): void
    {
        // Normal option
        $this->assertEquals(500.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::SSS, 'normal', 'กางเกง'));
        $this->assertEquals(500.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::SS, 'normal', 'กางเกง'));
        $this->assertEquals(500.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::S, 'normal', 'กางเกง'));
        $this->assertEquals(500.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::M, 'normal', 'กางเกง'));
        $this->assertEquals(550.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::L, 'normal', 'กางเกง'));
        $this->assertEquals(550.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::XL, 'normal', 'กางเกง'));
        $this->assertEquals(550.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::XXL, 'normal', 'กางเกง'));
        $this->assertEquals(600.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::THREE_XL, 'normal', 'กางเกง'));
        $this->assertEquals(650.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::FOUR_XL, 'normal', 'กางเกง'));
        $this->assertEquals(700.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::FIVE_XL, 'normal', 'กางเกง'));

        // Plus option
        $this->assertEquals(500.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::S, 'plus', 'กางเกง'));
        $this->assertEquals(500.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::M, 'plus', 'กางเกง'));
        $this->assertEquals(550.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::L, 'plus', 'กางเกง'));
        $this->assertEquals(550.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::XL, 'plus', 'กางเกง'));
        $this->assertEquals(550.00, ProductSeeder::getPriceForVariant(ProductCategory::PANTS, Size::XXL, 'plus', 'กางเกง'));
    }

    /**
     * ทดสอบราคากระโปรง
     * SSS, SS, S, M = 450
     * L, XL, 2XL = 500
     * 3XL = 550
     * 4XL = 600
     * 5XL = 650
     */
    public function test_skirt_pricing(): void
    {
        $this->assertEquals(450.00, ProductSeeder::getPriceForVariant(ProductCategory::SKIRT, Size::SSS, null, 'กระโปรง ทรงเอ'));
        $this->assertEquals(450.00, ProductSeeder::getPriceForVariant(ProductCategory::SKIRT, Size::SS, null, 'กระโปรง ทรงเอ'));
        $this->assertEquals(450.00, ProductSeeder::getPriceForVariant(ProductCategory::SKIRT, Size::S, null, 'กระโปรง ทรงเอ'));
        $this->assertEquals(450.00, ProductSeeder::getPriceForVariant(ProductCategory::SKIRT, Size::M, null, 'กระโปรง ทรงเอ'));
        $this->assertEquals(500.00, ProductSeeder::getPriceForVariant(ProductCategory::SKIRT, Size::L, null, 'กระโปรง ทรงเอ'));
        $this->assertEquals(500.00, ProductSeeder::getPriceForVariant(ProductCategory::SKIRT, Size::XL, null, 'กระโปรง ทรงเอ'));
        $this->assertEquals(500.00, ProductSeeder::getPriceForVariant(ProductCategory::SKIRT, Size::XXL, null, 'กระโปรง ทรงเอ'));
        $this->assertEquals(550.00, ProductSeeder::getPriceForVariant(ProductCategory::SKIRT, Size::THREE_XL, null, 'กระโปรง ทรงเอ'));
        $this->assertEquals(600.00, ProductSeeder::getPriceForVariant(ProductCategory::SKIRT, Size::FOUR_XL, null, 'กระโปรง ทรงเอ'));
        $this->assertEquals(650.00, ProductSeeder::getPriceForVariant(ProductCategory::SKIRT, Size::FIVE_XL, null, 'กระโปรง ทรงเอ'));
    }

    /**
     * ทดสอบว่าเมื่อรัน ProductSeeder แล้ว ข้อมูลในฐานข้อมูล product_variants มีราคาที่ถูกต้อง
     */
    public function test_seeder_persists_prices_in_database(): void
    {
        $this->seed([ProductSeeder::class]);

        // ตรวจสอบเสื้อแขนสั้น ไซส์ S
        $shortTopS = ProductVariant::where('sku', 'TOP-002-S')->first();
        $this->assertNotNull($shortTopS);
        $this->assertEquals(600.00, $shortTopS->price);

        // ตรวจสอบเสื้อแขนยาว ไซส์ 3XL
        $longTop3XL = ProductVariant::where('sku', 'TOP-001-3XL')->first();
        $this->assertNotNull($longTop3XL);
        $this->assertEquals(850.00, $longTop3XL->price);

        // ตรวจสอบกระโปรง ไซส์ L
        $skirtL = ProductVariant::where('sku', 'SKIRT-022-L')->first();
        $this->assertNotNull($skirtL);
        $this->assertEquals(500.00, $skirtL->price);

        // ตรวจสอบกางเกง ไซส์ 5XL
        $pants5XL = ProductVariant::where('sku', 'PANTS-024-NORMAL-5XL')->first();
        $this->assertNotNull($pants5XL);
        $this->assertEquals(700.00, $pants5XL->price);
    }
}
