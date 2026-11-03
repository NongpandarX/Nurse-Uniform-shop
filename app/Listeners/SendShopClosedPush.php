<?php

namespace App\Listeners;

use App\Events\ShopClosed;
use App\Services\PushService;

class SendShopClosedPush
{
    public function __construct(
        protected PushService $pushService
    ) {}

    /**
     * ดักจับ Event เมื่อสาขาแจ้งปิดร้านประจำวัน (§5.5, §5.7)
     * ตัวอย่างข้อความ: ✅ ขอนแก่น (ร้านหลัก) ปิดร้านแล้ว 18:07
     */
    public function handle(ShopClosed $event): void
    {
        $closing = $event->closing;
        $closing->loadMissing(['branch', 'closedBy']);

        $branchName = $closing->branch?->name ?? 'ไม่ระบุสาขา';
        $closedByName = $closing->closedBy?->name ?? 'พนักงาน';
        $timeStr = $closing->closed_at ? $closing->closed_at->format('H:i') : now()->format('H:i');
        $dateStr = $closing->closing_date ? $closing->closing_date->format('Y-m-d') : now()->toDateString();

        $title = "✅ {$branchName} ปิดร้านแล้ว {$timeStr}";
        $body = "{$branchName} แจ้งปิดร้านประจำวันที่ {$dateStr} เรียบร้อยแล้ว โดย {$closedByName} (พนักงานเข้างาน {$closing->staff_present} คน, สินค้าใกล้หมด {$closing->low_stock_count} รายการ)";

        if ($closing->note) {
            $body .= " หมายเหตุ: {$closing->note}";
        }

        $this->pushService->notifyAdmins(
            type: 'shop_closed',
            title: $title,
            body: $body,
            data: [
                'type' => 'shop_closed',
                'branch_id' => $closing->branch_id,
                'closing_id' => $closing->id,
                'closing_date' => $dateStr,
                'low_stock_count' => $closing->low_stock_count,
                'staff_present' => $closing->staff_present,
            ]
        );
    }
}

