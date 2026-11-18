<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SalesAnalyticsService
{
    /**
     * สรุปยอดขายประจำเดือน (เริ่มนับที่ 0 ทุกต้นเดือนอัตโนมัติ)
     *
     * @param string $yearMonth รูปแบบ 'YYYY-MM' เช่น '2026-11'
     * @param int|null $branchId ระบุเฉพาะสาขา หรือ null เพื่อดูยอดรวมทุกสาขา
     * @return array
     */
    public function getMonthlySummary(string $yearMonth, ?int $branchId = null): array
    {
        $start = Carbon::parse($yearMonth . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $query = Order::withoutGlobalScopes()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$start, $end]);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $totalSales = (float) (clone $query)->sum('total_amount');
        $totalOrders = (int) (clone $query)->count();
        $totalItems = (int) (clone $query)->sum('total_items');
        $averageOrderValue = $totalOrders > 0 ? round($totalSales / $totalOrders, 2) : 0.00;

        return [
            'year_month' => $yearMonth,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'total_sales' => $totalSales,
            'total_orders' => $totalOrders,
            'total_items' => $totalItems,
            'average_order_value' => $averageOrderValue,
            'is_current_month' => $start->isCurrentMonth(),
        ];
    }

    /**
     * เปรียบเทียบยอดขายรวมแยกตามแต่ละสาขา (ทั้ง 4 สาขา) ในเดือนที่ระบุ
     */
    public function getBranchSalesComparison(string $yearMonth): Collection
    {
        $start = Carbon::parse($yearMonth . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $branches = Branch::where('is_active', true)->get();

        // คำนวณยอดขายรวมของทุกสาขาเพื่อหายอด % ส่วนแบ่ง
        $grandTotalSales = (float) Order::withoutGlobalScopes()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$start, $end])
            ->sum('total_amount');

        return $branches->map(function (Branch $branch) use ($start, $end, $grandTotalSales) {
            $query = Order::withoutGlobalScopes()
                ->where('branch_id', $branch->id)
                ->where('status', 'paid')
                ->whereBetween('paid_at', [$start, $end]);

            $sales = (float) (clone $query)->sum('total_amount');
            $ordersCount = (int) (clone $query)->count();
            $itemsCount = (int) (clone $query)->sum('total_items');
            $percent = $grandTotalSales > 0 ? round(($sales / $grandTotalSales) * 100, 1) : 0.0;

            return [
                'branch_id' => $branch->id,
                'branch_code' => $branch->code,
                'branch_name' => $branch->name,
                'total_sales' => $sales,
                'total_orders' => $ordersCount,
                'total_items' => $itemsCount,
                'share_percentage' => $percent,
            ];
        });
    }

    /**
     * ยอดขายรายวันตลอดทั้งเดือน (Daily Sales Trend)
     */
    public function getDailySalesInMonth(string $yearMonth, ?int $branchId = null): Collection
    {
        $start = Carbon::parse($yearMonth . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $query = Order::withoutGlobalScopes()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$start, $end]);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $orders = $query->get(['paid_at', 'total_amount', 'total_items']);

        // จัดกลุ่มตามวัน
        $grouped = $orders->groupBy(function ($order) {
            return Carbon::parse($order->paid_at)->toDateString();
        });

        $dailyStats = collect();
        $daysInMonth = $end->day;

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $currentDate = $start->copy()->day($day)->toDateString();
            $dayOrders = $grouped->get($currentDate, collect());

            $dailyStats->push([
                'day' => $day,
                'date' => $currentDate,
                'total_sales' => (float) $dayOrders->sum('total_amount'),
                'total_orders' => $dayOrders->count(),
                'total_items' => (int) $dayOrders->sum('total_items'),
            ]);
        }

        return $dailyStats;
    }

    /**
     * สินค้าขายดีประจำเดือน (Top-Selling Products)
     */
    public function getTopSellingProducts(string $yearMonth, ?int $branchId = null, int $limit = 5): Collection
    {
        $start = Carbon::parse($yearMonth . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $query = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.status', 'paid')
            ->whereBetween('orders.paid_at', [$start, $end]);

        if ($branchId) {
            $query->where('orders.branch_id', $branchId);
        }

        return $query
            ->select(
                'order_items.variant_id',
                'order_items.product_name',
                'order_items.variant_name',
                DB::raw('SUM(order_items.qty) as total_qty_sold'),
                DB::raw('SUM(order_items.subtotal) as total_revenue')
            )
            ->groupBy('order_items.variant_id', 'order_items.product_name', 'order_items.variant_name')
            ->orderByDesc('total_qty_sold')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                return [
                    'variant_id' => $row->variant_id,
                    'product_name' => $row->product_name,
                    'variant_name' => $row->variant_name,
                    'total_qty_sold' => (int) $row->total_qty_sold,
                    'total_revenue' => (float) $row->total_revenue,
                ];
            });
    }

    /**
     * ดึงรายชื่อเดือน/ปีที่มีข้อมูลบิลขาย (สำหรับ Dropdown เลือกดูประวัติย้อนหลัง)
     */
    public function getAvailableMonths(): array
    {
        $currentMonth = now()->format('Y-m');

        $dbMonths = Order::withoutGlobalScopes()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->pluck('paid_at')
            ->map(fn($date) => Carbon::parse($date)->format('Y-m'))
            ->unique()
            ->toArray();

        $months = array_unique(array_merge([$currentMonth], $dbMonths));
        rsort($months);

        return $months;
    }
}

