<?php

namespace Tests\Feature;

use App\Enums\StockReason;
use App\Events\LowStockDetected;
use App\Events\OutOfStockDetected;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\PosService;
use App\Services\StockService;
use Database\Seeders\BranchSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PosCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $employee;
    protected Branch $branch;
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
        $this->branch = Branch::where('code', 'KKC')->first();
        $this->employee = User::where('branch_id', $this->branch->id)->where('role', 'employee')->first();

        $this->variant1 = ProductVariant::first();
        $this->variant2 = ProductVariant::skip(1)->first();

        // กำหนดราคาสำหรับทดสอบ
        $this->variant1->update(['price' => 790.00]);
        $this->variant2->update(['price' => 450.00]);
    }

    /**
     * 1. พนักงานสามารถดูรายการสินค้าและสต็อกของสาขาตนเองผ่าน POS API
     */
    public function test_employee_can_view_products_with_stock_for_own_branch(): void
    {
        // กำหนดสต็อกให้สาขาของพนักงาน
        StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branch->id, 'variant_id' => $this->variant1->id],
            ['qty' => 15, 'min_qty' => 5]
        );

        $response = $this->actingAs($this->employee)
            ->getJson('/api/v1/pos/products');

        $response->assertOk()
            ->assertJsonPath('branch_id', $this->branch->id)
            ->assertJsonStructure([
                'branch_id',
                'products' => [
                    '*' => [
                        'id', 'code', 'name', 'category', 'has_sizes',
                        'variants' => [
                            '*' => ['id', 'sku', 'size', 'full_name', 'price', 'stock_qty']
                        ]
                    ]
                ]
            ]);

        // ตรวจสอบว่า variant1 มีสต็อกเป็น 15
        $products = collect($response->json('products'));
        $foundVariant = null;
        foreach ($products as $p) {
            foreach ($p['variants'] as $v) {
                if ($v['id'] === $this->variant1->id) {
                    $foundVariant = $v;
                    break 2;
                }
            }
        }

        $this->assertNotNull($foundVariant);
        $this->assertEquals(15, $foundVariant['stock_qty']);
        $this->assertEquals(790.00, $foundVariant['price']);
    }

    /**
     * 2. พนักงานกดยืนยันชำระเงิน -> สร้าง Order สำเร็จ, ตัดสต็อกทันที, บันทึก StockMovement (reason=sold)
     */
    public function test_employee_can_checkout_items_successfully_and_deducts_stock(): void
    {
        // เตรียมสต็อกเริ่มต้น 10 ชิ้น
        StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branch->id, 'variant_id' => $this->variant1->id],
            ['qty' => 10, 'min_qty' => 3]
        );

        $payload = [
            'items' => [
                [
                    'variant_id' => $this->variant1->id,
                    'qty' => 2,
                ]
            ],
            'note' => 'ลูกค้าสแกน QR ที่เคาน์เตอร์',
        ];

        $response = $this->actingAs($this->employee)
            ->postJson('/api/v1/pos/checkout', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'ชำระเงินและตัดสต็อกสินค้าเรียบร้อยแล้ว')
            ->assertJsonPath('order.status', 'paid')
            ->assertJsonPath('order.total_items', 2)
            ->assertJsonPath('order.total_amount', '1580.00'); // 790 * 2

        $orderId = $response->json('order.id');

        // 1. ตรวจสอบตาราง orders
        $order = Order::withoutGlobalScopes()->findOrFail($orderId);
        $this->assertEquals($this->branch->id, $order->branch_id);
        $this->assertEquals($this->employee->id, $order->user_id);
        $this->assertEquals(1580.00, $order->total_amount);
        $this->assertEquals(2, $order->total_items);
        $this->assertEquals('paid', $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertStringStartsWith("ORD-{$this->branch->code}-", $order->order_no);

        // 2. ตรวจสอบตาราง order_items
        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'variant_id' => $this->variant1->id,
            'qty' => 2,
            'unit_price' => 790.00,
            'subtotal' => 1580.00,
        ]);

        // 3. ตรวจสอบว่า StockLevel ลดลงจาก 10 เหลือ 8
        $stockLevel = StockLevel::withoutGlobalScopes()
            ->where('branch_id', $this->branch->id)
            ->where('variant_id', $this->variant1->id)
            ->first();

        $this->assertEquals(8, $stockLevel->qty);

        // 4. ตรวจสอบว่าบันทึก StockMovement (reason: sold, ref: Order)
        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $this->branch->id,
            'variant_id' => $this->variant1->id,
            'reason' => 'sold',
            'qty_before' => 10,
            'qty_change' => -2,
            'qty_after' => 8,
            'ref_type' => Order::class,
            'ref_id' => $order->id,
            'user_id' => $this->employee->id,
        ]);
    }

    /**
     * 3. ป้องกันการขายเกินสต็อกที่มีอยู่จริง (ป้องกันสต็อกติดลบ และ Rollback ทันที)
     */
    public function test_checkout_fails_when_stock_is_insufficient(): void
    {
        // มีสต็อกแค่ 1 ชิ้น
        StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branch->id, 'variant_id' => $this->variant1->id],
            ['qty' => 1, 'min_qty' => 3]
        );

        $payload = [
            'items' => [
                [
                    'variant_id' => $this->variant1->id,
                    'qty' => 3, // พยายามขาย 3 ชิ้น
                ]
            ]
        ];

        $response = $this->actingAs($this->employee)
            ->postJson('/api/v1/pos/checkout', $payload);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'variant_id', 'available_qty', 'requested_qty']);

        // สต็อกต้องคงเดิมเป็น 1
        $stockLevel = StockLevel::withoutGlobalScopes()
            ->where('branch_id', $this->branch->id)
            ->where('variant_id', $this->variant1->id)
            ->first();

        $this->assertEquals(1, $stockLevel->qty);

        // ต้องไม่มีการสร้างบิลในระบบ
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    /**
     * 4. ขายหลายรายการใน 1 บิลพร้อมกัน และตัดสต็อกของทุกตัวถูกต้อง
     */
    public function test_checkout_multiple_items_in_one_transaction(): void
    {
        StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branch->id, 'variant_id' => $this->variant1->id],
            ['qty' => 10, 'min_qty' => 2]
        );

        StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branch->id, 'variant_id' => $this->variant2->id],
            ['qty' => 5, 'min_qty' => 1]
        );

        $payload = [
            'items' => [
                ['variant_id' => $this->variant1->id, 'qty' => 2], // 790 * 2 = 1580
                ['variant_id' => $this->variant2->id, 'qty' => 1], // 450 * 1 = 450
            ]
        ];

        $response = $this->actingAs($this->employee)
            ->postJson('/api/v1/pos/checkout', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('order.total_items', 3)
            ->assertJsonPath('order.total_amount', '2030.00');

        // ตรวจสอบสต็อกลดลงทั้ง 2 รายการ
        $this->assertEquals(8, StockLevel::withoutGlobalScopes()->where('branch_id', $this->branch->id)->where('variant_id', $this->variant1->id)->value('qty'));
        $this->assertEquals(4, StockLevel::withoutGlobalScopes()->where('branch_id', $this->branch->id)->where('variant_id', $this->variant2->id)->value('qty'));
    }

    /**
     * 5. เมื่อตัดสต็อกแล้วสต็อกลดลงจนต่ำกว่า min_qty หรือเป็น 0 จะยิง Event แจ้งเตือนทันที
     */
    public function test_checkout_triggers_low_stock_and_out_of_stock_events(): void
    {
        Event::fake([LowStockDetected::class, OutOfStockDetected::class]);

        // สต็อกมี 4 ขั้นต่ำ 3
        StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branch->id, 'variant_id' => $this->variant1->id],
            ['qty' => 4, 'min_qty' => 3, 'low_stock_alerted_at' => null, 'out_of_stock_alerted_at' => null]
        );

        // ขาย 2 ชิ้น -> เหลือ 2 ชิ้น (≤ min_qty 3) -> ต้องยิง LowStockDetected
        $this->actingAs($this->employee)
            ->postJson('/api/v1/pos/checkout', [
                'items' => [['variant_id' => $this->variant1->id, 'qty' => 2]]
            ])->assertStatus(201);

        Event::assertDispatched(LowStockDetected::class);

        // ขายอีก 2 ชิ้น -> เหลือ 0 ชิ้น -> ต้องยิง OutOfStockDetected
        $this->actingAs($this->employee)
            ->postJson('/api/v1/pos/checkout', [
                'items' => [['variant_id' => $this->variant1->id, 'qty' => 2]]
            ])->assertStatus(201);

        Event::assertDispatched(OutOfStockDetected::class);
    }

    /**
     * 6. แอดมินสามารถเปิดบิลขายให้สาขาใดก็ได้
     */
    public function test_admin_can_checkout_specifying_any_branch(): void
    {
        $otherBranch = Branch::where('code', '!=', 'KKC')->first();

        StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $otherBranch->id, 'variant_id' => $this->variant1->id],
            ['qty' => 10, 'min_qty' => 2]
        );

        $response = $this->actingAs($this->admin)
            ->postJson('/api/v1/pos/checkout', [
                'branch_id' => $otherBranch->id,
                'items' => [['variant_id' => $this->variant1->id, 'qty' => 1]],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('order.branch_id', $otherBranch->id);

        $this->assertEquals(9, StockLevel::withoutGlobalScopes()->where('branch_id', $otherBranch->id)->where('variant_id', $this->variant1->id)->value('qty'));
    }

    /**
     * 7. การยกเลิกบิล (Cancel Order) จะคืนสต็อกกลับเข้าคลังอัตโนมัติ
     */
    public function test_cancelling_order_restores_stock(): void
    {
        StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branch->id, 'variant_id' => $this->variant1->id],
            ['qty' => 10, 'min_qty' => 2]
        );

        $posService = app(PosService::class);
        $order = $posService->checkout(
            branch: $this->branch,
            seller: $this->employee,
            items: [['variant_id' => $this->variant1->id, 'qty' => 3]]
        );

        // หลังขาย สต็อกเหลือ 7
        $this->assertEquals(7, StockLevel::withoutGlobalScopes()->where('branch_id', $this->branch->id)->where('variant_id', $this->variant1->id)->value('qty'));

        // ยกเลิกบิล
        $cancelledOrder = $posService->cancelOrder($order, $this->admin, 'ลูกค้าขอยกเลิก');

        $this->assertEquals('cancelled', $cancelledOrder->status);

        // สต็อกต้องคืนกลับมาเป็น 10
        $this->assertEquals(10, StockLevel::withoutGlobalScopes()->where('branch_id', $this->branch->id)->where('variant_id', $this->variant1->id)->value('qty'));

        // ตรวจสอบ Movement มีบันทึก correction คืนของ
        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $this->branch->id,
            'variant_id' => $this->variant1->id,
            'reason' => 'correction',
            'qty_change' => 3,
            'qty_after' => 10,
        ]);
    }
}

