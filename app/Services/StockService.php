<?php

namespace App\Services;

use App\Enums\StockReason;
use App\Events\AbnormalStockDrop;
use App\Events\LowStockDetected;
use App\Events\OutOfStockDetected;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\StockLevel;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockService
{
    /**
     * จุดเดียวของระบบที่ทำการแก้ไข stock_levels.qty
     * พร้อมบันทึก ledger stock_movements และยิง Event ตรวจจับสต็อก
     */
    public function change(
        int $branchId,
        int $variantId,
        int $newQty,
        StockReason $reason,
        ?Model $ref = null,
        ?string $note = null,
        ?int $userId = null
    ): StockLevel {
        if ($newQty < 0) {
            throw new InvalidArgumentException('จำนวนสินค้าคงเหลือไม่สามารถติดลบได้');
        }

        return DB::transaction(function () use ($branchId, $variantId, $newQty, $reason, $ref, $note, $userId) {
            $lv = StockLevel::withoutGlobalScopes()
                ->where('branch_id', $branchId)
                ->where('variant_id', $variantId)
                ->lockForUpdate()
                ->first();

            if (!$lv) {
                $variant = ProductVariant::with('product')->find($variantId);
                $defaultMinQty = $variant
                    ? StockThresholdService::getMinQtyForVariant($variant)
                    : (int) Setting::get('default_min_qty', 3);

                $lv = StockLevel::withoutGlobalScopes()->create([
                    'branch_id' => $branchId,
                    'variant_id' => $variantId,
                    'qty' => 0,
                    'min_qty' => $defaultMinQty,
                ]);
            }

            $before = $lv->qty;
            $diff = $newQty - $before;
            $dropped = $before - $newQty;

            // บันทึก ledger การเคลื่อนไหว
            StockMovement::withoutGlobalScopes()->create([
                'branch_id' => $branchId,
                'variant_id' => $variantId,
                'reason' => $reason,
                'qty_before' => $before,
                'qty_change' => $diff,
                'qty_after' => $newQty,
                'ref_type' => $ref ? get_class($ref) : null,
                'ref_id' => $ref?->getKey(),
                'user_id' => $userId ?? auth()->id(),
                'note' => $note,
                'created_at' => now(),
            ]);

            // อัปเดต stock level
            $updateData = ['qty' => $newQty];
            if ($reason === StockReason::COUNT) {
                $updateData['last_counted_at'] = now();
                $updateData['last_counted_by'] = $userId ?? auth()->id();
            }
            $lv->update($updateData);

            // 1. ตรวจสอบการลดลงผิดปกติ
            // ลดทีเดียว >= abnormal_drop_qty หรือ ลด >= abnormal_drop_percent% เมื่อยอดเดิม >= abnormal_drop_min_before (กันเตือนมั่วเมื่อขาย 1-2 ชิ้นตอนของเหลือน้อย)
            $abnormalDropQty = (int) Setting::get('abnormal_drop_qty', 10);
            $abnormalDropPercent = (float) Setting::get('abnormal_drop_percent', 50);
            $abnormalDropMinBefore = (int) Setting::get('abnormal_drop_min_before', 10);

            $isAbnormalByQty = $dropped >= $abnormalDropQty;
            $isAbnormalByPercent = $before >= $abnormalDropMinBefore
                && $dropped >= 5
                && (($dropped / $before) * 100) >= $abnormalDropPercent;

            if ($isAbnormalByQty || $isAbnormalByPercent) {
                event(new AbnormalStockDrop($lv, $before));
            }

            // หากตั้ง min_qty = 0 ถือว่าปิดการแจ้งเตือนสต็อกสำหรับรายการนี้
            if ((int) $lv->min_qty <= 0) {
                return $lv;
            }

            // 2. ตรวจสอบหมดสต็อก (qty = 0)
            if ($newQty === 0 && !$lv->out_of_stock_alerted_at) {
                $lv->update([
                    'out_of_stock_alerted_at' => now(),
                    'low_stock_alerted_at' => null,
                ]);
                event(new OutOfStockDetected($lv));
            } elseif ($newQty > 0 && $lv->out_of_stock_alerted_at) {
                $lv->update(['out_of_stock_alerted_at' => null]);
            }

            // 3. ตรวจสอบสินค้าใกล้หมด (0 < qty <= min_qty)
            if ($newQty > 0 && $newQty <= $lv->min_qty && !$lv->low_stock_alerted_at) {
                $lv->update(['low_stock_alerted_at' => now()]);
                event(new LowStockDetected($lv));
            } elseif ($newQty > $lv->min_qty && $lv->low_stock_alerted_at) {
                $lv->update(['low_stock_alerted_at' => null]);
            }

            return $lv;
        });
    }
}
