<?php

namespace App\Listeners;

use App\Events\AbnormalStockDrop;
use App\Services\PushService;

class SendAbnormalStockDropPush
{
    public function __construct(
        protected PushService $pushService
    ) {}

    /**
     * ดักจับ Event เมื่อสต็อกลดลงผิดปกติ
     * ตัวอย่างข้อความ: 🔎 โคราช: เทเลอแหลมสั้น M ลด 20→6
     */
    public function handle(AbnormalStockDrop $event): void
    {
        $stockLevel = $event->stockLevel;
        $beforeQty = $event->beforeQty;
        $stockLevel->loadMissing(['branch', 'variant.product']);

        $branchName = $stockLevel->branch?->name ?? 'ไม่ระบุสาขา';
        $itemName = $stockLevel->variant?->full_name ?? 'สินค้า';

        $title = "🔎 {$branchName}: {$itemName} ลด {$beforeQty}→{$stockLevel->qty}";
        $body = "ตรวจพบสต็อกลดลงผิดปกติ: {$itemName} ที่สาขา {$branchName} ลดลงจาก {$beforeQty} เหลือ {$stockLevel->qty} ชิ้น";

        $this->pushService->notifyAdmins(
            type: 'abnormal_stock_drop',
            title: $title,
            body: $body,
            data: [
                'type' => 'abnormal_stock_drop',
                'branch_id' => $stockLevel->branch_id,
                'variant_id' => $stockLevel->variant_id,
                'stock_level_id' => $stockLevel->id,
                'qty_before' => $beforeQty,
                'qty_after' => $stockLevel->qty,
            ]
        );
    }
}

