<?php

namespace App\Services;

use App\Enums\StockReason;
use App\Exceptions\InsufficientStockException;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PosService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * ดำเนินการชำระเงินและตัดสต็อกหน้าร้านทันที (Checkout & Auto Stock Deduction)
     *
     * @param Branch $branch สาขาที่ขาย
     * @param User $seller พนักงานที่ทำรายการ
     * @param array $items รายการสินค้า [['variant_id' => 1, 'qty' => 1, 'price' => null], ...]
     * @param string|null $note หมายเหตุการขาย
     * @return Order
     * @throws InsufficientStockException
     */
    public function checkout(
        Branch $branch,
        User $seller,
        array $items,
        ?string $note = null,
        string $paymentMethod = 'qr_cash'
    ): Order {
        if (empty($items)) {
            throw new InvalidArgumentException('กรุณาระบุรายการสินค้าที่ต้องการขายอย่างน้อย 1 รายการ');
        }

        return DB::transaction(function () use ($branch, $seller, $items, $note, $paymentMethod) {
            // 1. ตรวจสอบสต็อกและความถูกต้องของสินค้าทุกรายการก่อน
            $preparedItems = [];
            $totalAmount = 0.00;
            $totalItems = 0;

            foreach ($items as $item) {
                $variantId = (int) ($item['variant_id'] ?? 0);
                $qty = (int) ($item['qty'] ?? 1);

                if ($qty <= 0) {
                    throw new InvalidArgumentException('จำนวนสินค้าต้องมากกว่า 0');
                }

                $variant = ProductVariant::with('product')->findOrFail($variantId);

                // ค้นหา StockLevel ของสาขา (lockForUpdate เพื่อกัน race condition ตอนขายพร้อมกัน)
                $stockLevel = StockLevel::withoutGlobalScopes()
                    ->where('branch_id', $branch->id)
                    ->where('variant_id', $variantId)
                    ->lockForUpdate()
                    ->first();

                $currentQty = $stockLevel ? $stockLevel->qty : 0;

                if ($currentQty < $qty) {
                    throw new InsufficientStockException(
                        "สินค้า {$variant->full_name} ที่สาขา {$branch->name} มีคงเหลือเพียง {$currentQty} ชิ้น (ต้องการขาย {$qty} ชิ้น)",
                        $variantId,
                        $variant->full_name,
                        $currentQty,
                        $qty
                    );
                }

                // ราคา: ถ้าส่งราคาเฉพาะมาให้ใช้ค่านั้น ถ้าไม่ส่งให้ใช้ราคาจาก variant (หรือ 0.00)
                $unitPrice = isset($item['price']) ? (float) $item['price'] : (float) ($variant->price ?? 0.00);
                $subtotal = round($unitPrice * $qty, 2);

                $totalAmount += $subtotal;
                $totalItems += $qty;

                $preparedItems[] = [
                    'variant' => $variant,
                    'stock_level' => $stockLevel,
                    'current_qty' => $currentQty,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ];
            }

            // 2. สร้างหมายเลขบิลขาย (Order Number)
            // รูปแบบ: ORD-{BRANCH_CODE}-{YYYYMM}-{0001}
            $monthPrefix = now()->format('Ym');
            $countThisMonth = Order::withoutGlobalScopes()
                ->where('branch_id', $branch->id)
                ->where('order_no', 'like', "ORD-{$branch->code}-{$monthPrefix}-%")
                ->count();

            $sequence = str_pad($countThisMonth + 1, 4, '0', STR_PAD_LEFT);
            $orderNo = "ORD-{$branch->code}-{$monthPrefix}-{$sequence}";

            // 3. สร้างบิล Order
            $order = Order::withoutGlobalScopes()->create([
                'order_no' => $orderNo,
                'branch_id' => $branch->id,
                'user_id' => $seller->id,
                'total_amount' => $totalAmount,
                'total_items' => $totalItems,
                'payment_method' => $paymentMethod,
                'status' => 'paid',
                'paid_at' => now(),
                'note' => $note,
            ]);

            // 4. บันทึก OrderItem และตัดสต็อกทีละรายการ
            foreach ($preparedItems as $prep) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'variant_id' => $prep['variant']->id,
                    'product_name' => $prep['variant']->product?->name ?? 'สินค้า',
                    'variant_name' => $prep['variant']->full_name,
                    'unit_price' => $prep['unit_price'],
                    'qty' => $prep['qty'],
                    'subtotal' => $prep['subtotal'],
                ]);

                // ตัดสต็อกผ่าน StockService (lockForUpdate, บันทึก movement reason: sold, ยิง low stock alert อัตโนมัติ)
                $newQty = $prep['current_qty'] - $prep['qty'];
                $this->stockService->change(
                    branchId: $branch->id,
                    variantId: $prep['variant']->id,
                    newQty: $newQty,
                    reason: StockReason::SOLD,
                    ref: $order,
                    note: "ขายหน้าร้าน บิลเลขที่ {$order->order_no}",
                    userId: $seller->id
                );
            }

            return $order->load(['items.variant.product', 'branch', 'seller']);
        });
    }

    /**
     * ยกเลิกบิลขายและคืนสต็อก (Void/Cancel Order)
     */
    public function cancelOrder(Order $order, User $cancelledBy, ?string $reason = null): Order
    {
        if ($order->status !== 'paid') {
            throw new InvalidArgumentException('บิลนี้ไม่ได้อยู่ในสถานะชำระเงินแล้ว ไม่สามารถยกเลิกได้');
        }

        return DB::transaction(function () use ($order, $cancelledBy, $reason) {
            $order->loadMissing('items');

            // คืนสต็อกทุกรายการ
            foreach ($order->items as $item) {
                $stockLevel = StockLevel::withoutGlobalScopes()
                    ->where('branch_id', $order->branch_id)
                    ->where('variant_id', $item->variant_id)
                    ->lockForUpdate()
                    ->first();

                $currentQty = $stockLevel ? $stockLevel->qty : 0;
                $newQty = $currentQty + $item->qty;

                $this->stockService->change(
                    branchId: $order->branch_id,
                    variantId: $item->variant_id,
                    newQty: $newQty,
                    reason: StockReason::CORRECTION,
                    ref: $order,
                    note: "ยกเลิกบิล {$order->order_no} คืนสต็อก" . ($reason ? " ({$reason})" : ''),
                    userId: $cancelledBy->id
                );
            }

            $order->update([
                'status' => 'cancelled',
                'note' => ($order->note ? $order->note . ' | ' : '') . "ยกเลิกโดย {$cancelledBy->name}" . ($reason ? ": {$reason}" : ''),
            ]);

            return $order;
        });
    }
}

