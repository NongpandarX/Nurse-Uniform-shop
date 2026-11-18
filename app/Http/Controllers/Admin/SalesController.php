<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Order;
use App\Services\SalesAnalyticsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesController extends Controller
{
    public function __construct(
        protected SalesAnalyticsService $analyticsService
    ) {}

    /**
     * หน้ารายงานสรุปยอดขายรวม 4 สาขา ประจำเดือน และประวัติย้อนหลัง
     */
    public function index(Request $request): View
    {
        $selectedMonth = $request->input('month', now()->format('Y-m'));
        $selectedBranchId = $request->input('branch_id');

        $branches = Branch::where('is_active', true)->get();
        $availableMonths = $this->analyticsService->getAvailableMonths();

        // 1. สรุปภาพรวมประจำเดือน (ยอดรวมทุกสาขา หรือเฉพาะสาขาที่เลือก)
        $summary = $this->analyticsService->getMonthlySummary($selectedMonth, $selectedBranchId ? (int) $selectedBranchId : null);

        // 2. ตารางเปรียบเทียบยอดขายรวม 4 สาขา
        $branchComparison = $this->analyticsService->getBranchSalesComparison($selectedMonth);

        // 3. กราฟ/ยอดขายรายวันตลอดทั้งเดือน
        $dailySales = $this->analyticsService->getDailySalesInMonth($selectedMonth, $selectedBranchId ? (int) $selectedBranchId : null);

        // 4. สินค้าขายดีประจำเดือน
        $topProducts = $this->analyticsService->getTopSellingProducts($selectedMonth, $selectedBranchId ? (int) $selectedBranchId : null, 10);

        return view('admin.sales.index', compact(
            'selectedMonth',
            'selectedBranchId',
            'branches',
            'availableMonths',
            'summary',
            'branchComparison',
            'dailySales',
            'topProducts'
        ));
    }

    /**
     * รายการบิลขายทั้งหมด (พร้อมตัวกรอง)
     */
    public function orders(Request $request): View
    {
        $branchId = $request->input('branch_id');
        $date = $request->input('date');
        $month = $request->input('month');
        $search = $request->input('search');

        $branches = Branch::where('is_active', true)->get();

        $query = Order::withoutGlobalScopes()
            ->with(['branch', 'seller', 'items'])
            ->latest('paid_at');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($date) {
            $query->whereDate('paid_at', $date);
        } elseif ($month) {
            $start = Carbon::parse($month . '-01')->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $query->whereBetween('paid_at', [$start, $end]);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('order_no', 'like', "%{$search}%")
                    ->orWhereHas('seller', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('employee_code', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query->paginate(20)->withQueryString();

        return view('admin.sales.orders', compact('orders', 'branches', 'branchId', 'date', 'month', 'search'));
    }

    /**
     * ดูรายละเอียดบิลขายรายใบ
     */
    public function show(int $id): View
    {
        $order = Order::withoutGlobalScopes()
            ->with(['branch', 'seller', 'items.variant.product', 'movements'])
            ->findOrFail($id);

        return view('admin.sales.show', compact('order'));
    }
}

