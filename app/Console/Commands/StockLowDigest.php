<?php

namespace App\Console\Commands;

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
    protected $description = 'push สรุปของใกล้หมดทุกสาขาให้ admin (09:00)';

    /**
     * Execute the console command.
     */
    public function handle(PushService $pushService): int
    {
        $lowStockItems = StockLevel::withoutGlobalScopes()
            ->whereColumn('qty', '<=', 'min_qty')
            ->with(['branch', 'variant.product'])
            ->get();

        $count = $lowStockItems->count();

        if ($count === 0) {
            $this->info('ไม่มีสินค้าใกล้หมดหรือหมดสต็อกในระบบ');
            return Command::SUCCESS;
        }

        // สรุปแยกตามสาขา
        $byBranch = $lowStockItems->groupBy('branch_id');
        $branchSummaries = [];

        foreach ($byBranch as $branchId => $items) {
            $branchName = $items->first()->branch?->name ?? "สาขา #{$branchId}";
            $branchSummaries[] = "{$branchName} ({$items->count()} รายการ)";
        }

        $title = "📋 ใกล้หมด {$count} รายการ";
        $body = "สรุปของใกล้หมดและหมดสต็อกประจำวัน ทั้งหมด {$count} รายการ จาก " . implode(', ', $branchSummaries);

        $pushService->notifyAdmins(
            type: 'low_stock_digest',
            title: $title,
            body: $body,
            data: [
                'type' => 'low_stock_digest',
                'total_count' => $count,
                'branches' => $branchSummaries,
            ]
        );

        $this->info("แจ้งเตือนสรุปของใกล้หมด {$count} รายการ สำเร็จ");
        return Command::SUCCESS;
    }
}

