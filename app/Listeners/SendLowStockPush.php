<?php

namespace App\Listeners;

use App\Events\LowStockDetected;
use App\Services\PushService;

class SendLowStockPush
{
    public function __construct(
        protected PushService $pushService
    ) {}

    /**
     * ดักจับ Event เมื่อสินค้าใกล้หมด (qty <= min_qty)
     * ตัวอย่างข้อความ: ⚠️ อุบล: เข็มขัด เหลือ 4 (ขั้นต่ำ 5)
     */
    public function handle(LowStockDetected $event): void
    {
        $stockLevel = $event->stockLevel;
        $stockLevel->loadMissing(['branch', 'variant.product']);

        $branchName = $stockLevel->branch?->name ?? 'ไม่ระบุสาขา';
        $itemName = $stockLevel->variant?->full_name ?? 'สินค้า';

        $title = "⚠️ {$branchName}: {$itemName} เหลือ {$stockLevel->qty} (ขั้นต่ำ {$stockLevel->min_qty})";
        $body = "สินค้าใกล้หมด: {$itemName} ที่สาขา {$branchName} ปัจจุบันเหลือ {$stockLevel->qty} ชิ้น (เกณฑ์ขั้นต่ำ {$stockLevel->min_qty} ชิ้น)";

        $this->pushService->notifyAdmins(
            type: 'low_stock',
            title: $title,
            body: $body,
            data: [
                'type' => 'low_stock',
                'branch_id' => $stockLevel->branch_id,
                'variant_id' => $stockLevel->variant_id,
                'stock_level_id' => $stockLevel->id,
                'qty' => $stockLevel->qty,
                'min_qty' => $stockLevel->min_qty,
            ]
        );
    }
}

