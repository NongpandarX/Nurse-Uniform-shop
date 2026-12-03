<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\StockLevel;
use App\Services\PushService;
use Illuminate\Console\Command;

class StockLowDigest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stock:low-digest';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'ส่งสรุปของใกล้หมดและหมดสต็อกประจำวันรวบใน 1 ข้อความให้ admin (09:00)';

    /**
     * Execute the console command.
     */
    public function handle(PushService $pushService): int
    {
        $ignoreUnstocked = (bool) Setting::get('low_stock_ignore_unstocked', true);

        $query = StockLevel::withoutGlobalScopes()
            ->with(['branch', 'variant.product']);

        if ($ignoreUnstocked) {
            $query->actionableRestock();
        } else {
            $query->needsRestock();
        }

        $lowStockItems = $query
            ->orderBy('qty', 'asc')
            ->orderBy('branch_id', 'asc')
            ->get();

        $count = $lowStockItems->count();

        if ($count === 0) {
            $this->info('ไม่มีสินค้าใกล้หมดหรือหมดสต็อกที่ต้องเติมในระบบ (ไม่เสียโควต้า LINE)');
            return Command::SUCCESS;
        }

        $outOfStockCount = $lowStockItems->where('qty', '<=', 0)->count();
        $lowOnlyCount = $count - $outOfStockCount;

        // สรุปแยกตามสาขาแบบกระชับใน 1 ข้อความ (ประหยัดโควต้า LINE)
        $byBranch = $lowStockItems->groupBy('branch_id');
        $branchSummaries = [];
        $detailLines = [];
        $maxItemsPerBranch = 6;

        foreach ($byBranch as $branchId => $items) {
            $branchName = $items->first()->branch?->name ?? "สาขา #{$branchId}";
            $bOut = $items->where('qty', '<=', 0)->count();
            $bLow = $items->count() - $bOut;

            $branchSummaries[] = "{$branchName} (หมด {$bOut}, ใกล้หมด {$bLow})";

            $detailLines[] = "[{$branchName}] หมด {$bOut} / ใกล้หมด {$bLow} รายการ";
            foreach ($items->take($maxItemsPerBranch) as $item) {
                $statusTag = $item->qty <= 0 ? 'หมด (0)' : "เหลือ {$item->qty}/{$item->min_qty}";
                $detailLines[] = " - {$item->item_name}: {$statusTag}";
            }

            if ($items->count() > $maxItemsPerBranch) {
                $remaining = $items->count() - $maxItemsPerBranch;
                $detailLines[] = " ...และอีก {$remaining} รายการ (ดูเพิ่มในแดชบอร์ด)";
            }
        }

        $title = "📋 ใกล้หมด {$count} รายการ (หมด {$outOfStockCount}, ใกล้หมด {$lowOnlyCount})";
        $body = implode("\n", $detailLines);

        $pushService->notifyAdmins(
            type: 'low_stock_digest',
            title: $title,
            body: $body,
            data: [
                'type' => 'low_stock_digest',
                'total_count' => $count,
                'out_of_stock_count' => $outOfStockCount,
                'low_stock_count' => $lowOnlyCount,
                'branches' => $branchSummaries,
            ]
        );

        $this->info("แจ้งเตือนสรุปของใกล้หมด {$count} รายการ สำเร็จ (รวบส่ง 1 ข้อความ)");
        return Command::SUCCESS;
    }
}
