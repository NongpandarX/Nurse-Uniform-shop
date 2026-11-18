<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Order;
use App\Services\SalesAnalyticsService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    public function __construct(
        protected SalesAnalyticsService $analyticsService
    ) {}

    /**
     * สรุปยอดขายประจำวันของสาขา
     */
    public function today(Request $request): JsonResponse
    {
        $user = $request->user();
        $branchId = $user->isEmployee() ? $user->branch_id : ($request->input('branch_id') ?: Branch::where('is_active', true)->value('id'));

        if (!$branchId) {
            return response()->json(['message' => 'ไม่พบข้อมูลสาขา'], 422);
        }

        $today = Carbon::today();
        $orders = Order::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->where('status', 'paid')
            ->whereDate('paid_at', $today)
            ->with(['items'])
            ->latest('paid_at')
            ->get();

        $totalSales = (float) $orders->sum('total_amount');
        $totalOrders = $orders->count();
        $totalItems = (int) $orders->sum('total_items');

        return response()->json([
            'date' => $today->toDateString(),
            'branch_id' => $branchId,
            'total_sales' => $totalSales,
            'total_orders' => $totalOrders,
            'total_items' => $totalItems,
            'recent_orders' => $orders->take(10),
        ]);
    }

    /**
     * สรุปยอดขายประจำเดือนของสาขา (เริ่มนับที่ 0 ทุกต้นเดือน)
     */
    public function monthly(Request $request): JsonResponse
    {
        $user = $request->user();
        $branchId = $user->isEmployee() ? $user->branch_id : ($request->input('branch_id') ?: Branch::where('is_active', true)->value('id'));

        if (!$branchId) {
            return response()->json(['message' => 'ไม่พบข้อมูลสาขา'], 422);
        }

        $monthYear = $request->input('month', now()->format('Y-m'));

        $summary = $this->analyticsService->getMonthlySummary($monthYear, $branchId);
        $topProducts = $this->analyticsService->getTopSellingProducts($monthYear, $branchId, 5);

        return response()->json([
            'branch_id' => $branchId,
            'summary' => $summary,
            'top_products' => $topProducts,
        ]);
    }
}

