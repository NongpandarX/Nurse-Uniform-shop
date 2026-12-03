<?php

namespace App\Console\Commands;

use App\Services\StockThresholdService;
use Illuminate\Console\Command;

class ApplyStockThresholds extends Command
{
    protected $signature = 'stock:apply-thresholds {--branch= : ระบุ branch_id เพื่ออัปเดตเฉพาะสาขา}';

    protected $description = 'อัปเดตเกณฑ์สต็อกขั้นต่ำ (min_qty) ทุกสาขาตามหมวดสินค้าและกลุ่มไซส์ที่ตั้งค่าไว้';

    public function handle(): int
    {
        $branchId = $this->option('branch') !== null ? (int) $this->option('branch') : null;
        $updated = StockThresholdService::applyToStockLevels($branchId);

        $scope = $branchId ? "สาขา #{$branchId}" : 'ทุกสาขา';
        $this->info("อัปเดตเกณฑ์สต็อกขั้นต่ำ ({$scope}) เรียบร้อยแล้วทั้งหมด {$updated} รายการ");

        return Command::SUCCESS;
    }
}
