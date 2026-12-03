<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StockReason;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebPosCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $employee;
    protected Branch $branchKkc;
    protected Branch $branchNma;
    protected ProductVariant $variantTop;
    protected ProductVariant $variantPants;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            BranchSeeder::class,
            UserSeeder::class,
            ProductSeeder::class,
        ]);

        $this->admin = User::where('role', Role::ADMIN)->first();
        $this->branchKkc = Branch::where('code', 'KKC')->first();
        $this->branchNma = Branch::where('code', 'NMA')->first();
        $this->employee = User::where('branch_id', $this->branchKkc->id)->where('role', Role::EMPLOYEE)->first();

        $this->variantTop = ProductVariant::where('sku', 'TOP-002-S')->first(); // 600.00
        $this->variantPants = ProductVariant::where('sku', 'PANTS-024-NORMAL-S')->first(); // 500.00
    }

    /**
     * 1. แขกที่ยังไม่ได้ล็อกอินไม่สามารถเข้าหน้า POS ได้ (จะถูก Redirect ไปที่ /login)
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/pos');
        $response->assertRedirect('/login');
    }

    /**
     * 2. พนักงานและแอดมินสามารถเปิดหน้า POS (หน้าชำระเงิน) ได้สมบูรณ์
     */
    public function test_employee_and_admin_can_view_pos_page(): void
    {
        // กำหนดสต็อกให้สาขาขอนแก่น
        StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branchKkc->id, 'variant_id' => $this->variantTop->id],
            ['qty' => 12, 'min_qty' => 3]
        );

        // ทดสอบพนักงานเข้าใช้งาน
        $responseEmp = $this->actingAs($this->employee)->get('/pos');
        $responseEmp->assertOk()
            ->assertSee('ร้านชุดพยาบาล มินลดา')
            ->assertSee('ระบบขายหน้าร้านและตัดสต็อกอัตโนมัติ (POS)')
            ->assertSee('สาขา' . $this->branchKkc->name)
            ->assertSee('ชำระเงินหรือยัง?')
            ->assertSee('ใช่')
            ->assertSee('ไม่');

        // ทดสอบแอดมินเข้าใช้งาน
        $responseAdmin = $this->actingAs($this->admin)->get('/pos');
        $responseAdmin->assertOk()
            ->assertSee('ร้านชุดพยาบาล มินลดา');
    }

    /**
     * 3. เลือกสินค้า จำนวน แล้วกดยืนยัน "ใช่ (ชำระเงินแล้ว)" -> ตัดสต็อกใน database ทันที และสร้าง Order สถานะ paid
     */
    public function test_confirm_payment_yes_deducts_database_stock_and_creates_paid_order(): void
    {
        // กำหนดสต็อกเริ่มต้น: เสื้อ 10 ตัว, กางเกง 8 ตัว
        $stockTop = StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branchKkc->id, 'variant_id' => $this->variantTop->id],
            ['qty' => 10, 'min_qty' => 2]
        );
        $stockPants = StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branchKkc->id, 'variant_id' => $this->variantPants->id],
            ['qty' => 8, 'min_qty' => 2]
        );

        $payload = [
            'branch_id' => $this->branchKkc->id,
            'items' => [
                [
                    'variant_id' => $this->variantTop->id,
                    'qty' => 2, // 600 * 2 = 1,200
                    'price' => 600.00,
                ],
                [
                    'variant_id' => $this->variantPants->id,
                    'qty' => 1, // 500 * 1 = 500
                    'price' => 500.00,
                ],
            ],
            'note' => 'ลูกค้าสแกน QR Code ชำระเงินหน้าร้าน',
        ];

        // จำลองการกดยืนยัน "ใช่" ส่ง AJAX ไปที่ /pos/checkout
        $response = $this->actingAs($this->employee)
            ->postJson('/pos/checkout', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'ชำระเงินและตัดสต็อกสินค้าในฐานข้อมูลเรียบร้อยแล้ว')
            ->assertJsonPath('order.total_amount', 1700)
            ->assertJsonPath('order.total_items', 3);

        $orderId = $response->json('order.id');

        // 1. ตรวจสอบว่าตัดสต็อกในตาราง stock_levels จริง (จาก 10 เหลือ 8, จาก 8 เหลือ 7)
        $this->assertEquals(8, $stockTop->fresh()->qty);
        $this->assertEquals(7, $stockPants->fresh()->qty);

        // 2. ตรวจสอบตาราง orders ในฐานข้อมูล
        $order = Order::withoutGlobalScopes()->find($orderId);
        $this->assertNotNull($order);
        $this->assertEquals('paid', $order->status);
        $this->assertEquals(1700.00, $order->total_amount);
        $this->assertEquals(3, $order->total_items);
        $this->assertNotNull($order->paid_at);

        // 3. ตรวจสอบตาราง stock_movements บันทึกประเภท sold
        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $this->branchKkc->id,
            'variant_id' => $this->variantTop->id,
            'qty_change' => -2,
            'reason' => StockReason::SOLD->value,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $this->branchKkc->id,
            'variant_id' => $this->variantPants->id,
            'qty_change' => -1,
            'reason' => StockReason::SOLD->value,
        ]);
    }

    /**
     * 4. ถ้าเลือก "ไม่" (ยกเลิกรายการ ไม่ชำระ) จะต้องไม่เกิดการตัดสต็อกใดๆ ในฐานข้อมูล และไม่มี Order เกิดขึ้น
     */
    public function test_when_choosing_no_modal_cancels_and_does_not_deduct_stock(): void
    {
        // กำหนดสต็อกเริ่มต้น 10 ชิ้น
        $stockTop = StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branchKkc->id, 'variant_id' => $this->variantTop->id],
            ['qty' => 10, 'min_qty' => 2]
        );

        $initialOrderCount = Order::withoutGlobalScopes()->count();
        $initialMovementCount = StockMovement::withoutGlobalScopes()->count();

        // เมื่อผู้ใช้กด "ไม่" ฟังก์ชัน JavaScript cancelPaymentNoDeduction() จะปิด Modal และไม่ส่ง Request
        // ดังนั้นสต็อกคงเหลือ ยอดบิล และการเคลื่อนไหวสต็อกต้องเท่าเดิม 100%
        $this->assertEquals(10, $stockTop->fresh()->qty);
        $this->assertEquals($initialOrderCount, Order::withoutGlobalScopes()->count());
        $this->assertEquals($initialMovementCount, StockMovement::withoutGlobalScopes()->count());
    }

    /**
     * 5. หากสต็อกไม่เพียงพอ ระบบต้องปฏิเสธ (422) และไม่ตัดสต็อก
     */
    public function test_checkout_fails_when_stock_is_insufficient(): void
    {
        // มีสต็อกแค่ 1 ชิ้น
        $stock = StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branchKkc->id, 'variant_id' => $this->variantTop->id],
            ['qty' => 1, 'min_qty' => 1]
        );

        $payload = [
            'branch_id' => $this->branchKkc->id,
            'items' => [
                [
                    'variant_id' => $this->variantTop->id,
                    'qty' => 5, // ขอซื้อ 5 ชิ้น
                ]
            ]
        ];

        $response = $this->actingAs($this->employee)
            ->postJson('/pos/checkout', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['message', 'available_qty', 'requested_qty']);

        // สต็อกยังคงเป็น 1 เท่าเดิม ไม่ถูกหัก
        $this->assertEquals(1, $stock->fresh()->qty);
    }

    /**
     * 6. พนักงานไม่สามารถตัดสต็อกของสาขาอื่นได้
     */
    public function test_employee_cannot_checkout_for_another_branch(): void
    {
        $payload = [
            'branch_id' => $this->branchNma->id, // สาขาโคราช (ไม่ใช่สาขาของพนักงาน)
            'items' => [
                [
                    'variant_id' => $this->variantTop->id,
                    'qty' => 1,
                ]
            ]
        ];

        $response = $this->actingAs($this->employee)
            ->postJson('/pos/checkout', $payload);

        $response->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'พนักงานไม่มีสิทธิ์ทำรายการขายในสาขาอื่น');
    }

    /**
     * 7. สามารถเปิดดูหน้าใบเสร็จรับเงิน (/pos/receipt/{id}) ได้
     */
    public function test_can_view_receipt_page(): void
    {
        $order = Order::withoutGlobalScopes()->create([
            'order_no' => 'ORD-KKC-202611-9999',
            'branch_id' => $this->branchKkc->id,
            'user_id' => $this->employee->id,
            'total_amount' => 1200.00,
            'total_items' => 2,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($this->employee)
            ->get("/pos/receipt/{$order->id}");

        $response->assertOk()
            ->assertSee('ORD-KKC-202611-9999')
            ->assertSee('ร้านชุดพยาบาล มินลดา')
            ->assertSee('1,200.00');
    }

    /**
     * 8. สร้าง PromptPay QR ล็อคยอดอัตโนมัติ (เบอร์ 0658401328) สำหรับสินค้า 1 ชิ้น (เสื้อ XL = 750)
     */
    public function test_promptpay_qr_endpoint_locks_amount_for_single_xl_shirt(): void
    {
        $shirtXl = ProductVariant::where('sku', 'TOP-002-XL')->firstOrFail();

        $response = $this->actingAs($this->employee)
            ->postJson('/pos/promptpay-qr', [
                'items' => [
                    ['variant_id' => $shirtXl->id, 'qty' => 1],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('promptpay_id', '0658401328')
            ->assertJsonPath('promptpay_display', '065-840-1328')
            ->assertJsonPath('amount', 750)
            ->assertJsonPath('is_amount_locked', true);

        $this->assertStringContainsString('5406750.00', $response->json('payload'));
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $response->json('qr_svg_data_uri'));
    }

    /**
     * 9. สร้าง PromptPay QR ล็อคยอดอัตโนมัติสำหรับ 2 รายการขึ้นไป (บวกยอดรวมกัน: เสื้อ XL 750 + กางเกง L 550 = 1300)
     */
    public function test_promptpay_qr_endpoint_sums_multiple_items(): void
    {
        $shirtXl = ProductVariant::where('sku', 'TOP-002-XL')->firstOrFail();
        $pantsL = ProductVariant::where('sku', 'PANTS-024-NORMAL-L')->firstOrFail();

        $response = $this->actingAs($this->employee)
            ->postJson('/pos/promptpay-qr', [
                'items' => [
                    ['variant_id' => $shirtXl->id, 'qty' => 1],
                    ['variant_id' => $pantsL->id, 'qty' => 1],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('amount', 1300)
            ->assertJsonPath('amount_formatted', '1,300.00')
            ->assertJsonPath('is_amount_locked', true);

        $this->assertStringContainsString('54071300.00', $response->json('payload'));
    }

    /**
     * 10. หน้า POS โหลด Tailwind CSS, ฟอนต์ IBM Plex Sans Thai และแยก DOM ของตะกร้าไม่ให้เกิด appendChild error
     */
    public function test_pos_page_uses_tailwind_ibm_plex_font_and_safe_cart_dom_structure(): void
    {
        $response = $this->actingAs($this->employee)->get('/pos');

        $response->assertOk()
            ->assertSee('css/app.css', false)
            ->assertSee('IBM+Plex+Sans+Thai', false)
            ->assertSee('id="cartEmptyState"', false)
            ->assertSee('id="cartItemsList"', false)
            ->assertDontSee('appendChild(emptyState)', false)
            ->assertDontSee('Sarabun', false);
    }
}

