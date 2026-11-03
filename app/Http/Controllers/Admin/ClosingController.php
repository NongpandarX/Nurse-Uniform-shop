<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DailyClosing;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClosingController extends Controller
{
    public function index(Request $request): View
    {
        $today = now()->toDateString();
        $branchId = $request->input('branch_id');
        $date = $request->input('date', $today);

        $branches = Branch::where('is_active', true)->get();

        $query = DailyClosing::withoutGlobalScopes()
            ->with(['branch', 'closedBy', 'stockCount', 'closingSubmission'])
            ->latest('closing_date')
            ->latest('closed_at');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($date) {
            $query->whereDate('closing_date', $date);
        }

        $closings = $query->paginate(20)->withQueryString();

        // สาขาที่ยังไม่ได้แจ้งปิดร้านในวันที่เลือก
        $closedBranchIds = DailyClosing::withoutGlobalScopes()
            ->whereDate('closing_date', $date)
            ->pluck('branch_id')
            ->toArray();

        $pendingBranches = $branches->whereNotIn('id', $closedBranchIds);

        return view('admin.closings.index', compact('closings', 'branches', 'date', 'branchId', 'pendingBranches'));
    }

    public function show(int $id): View
    {
        $closing = DailyClosing::withoutGlobalScopes()
            ->with([
                'branch',
                'closedBy',
                'stockCount.items.variant.product',
                'closingSubmission.items.photos',
                'closingSubmission.items.templateItem',
            ])
            ->findOrFail($id);

        return view('admin.closings.show', compact('closing'));
    }
}
