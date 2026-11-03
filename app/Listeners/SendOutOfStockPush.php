<?php

namespace App\Listeners;

use App\Events\OutOfStockDetected;
use App\Services\PushService;

class SendOutOfStockPush
{
    public function __construct(
        protected PushService $pushService
    ) {}

    /**
     * ดักจับ Event เมื่อสินค้าหมดสต็อก (qty = 0)
     * ตัวอย่างข้อความ: 🚨 อุบล: เข็มขัด หมดแล้ว รีบเติมของสาขานี้
     */
    public function handle(OutOfStockDetected $event): void
    {
        $stockLevel = $event->stockLevel;
        $stockLevel->loadMissing(['branch', 'variant.product']);

        $branchName = $stockLevel->branch?->name ?? 'ไม่ระบุสาขา';
        $itemName = $stockLevel->variant?->full_name ?? 'สินค้า';

        $title = "🚨 {$branchName}: {$itemName} หมดแล้ว รีบเติมของสาขานี้";
        $body = "สินค้าหมดสต็อก: {$itemName} ที่สาขา {$branchName} หมดแล้ว (0 ชิ้น) กรุณาเติมสต็อกโดยด่วน";

        $this->pushService->notifyAdmins(
            type: 'out_of_stock',
            title: $title,
            body: $body,
            data: [
                'type' => 'out_of_stock',
                'branch_id' => $stockLevel->branch_id,
                'variant_id' => $stockLevel->variant_id,
                'stock_level_id' => $stockLevel->id,
                'qty' => 0,
                'min_qty' => $stockLevel->min_qty,
            ]
        );
    }
}

