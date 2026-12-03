<?php

namespace App\Http\Controllers\Web;

use App\Enums\StockReason;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Services\StockThresholdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StaffStockController extends Controller
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * หน้าจัดการและอัปเดตสต็อกสินค้าสำหรับพนักงานหน้าร้าน
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $branches = Branch::where('is_active', true)->orderBy('id')->get();

        if ($user->isEmployee()) {
            $currentBranch = $user->branch;
            if (!$currentBranch) {
                abort(403, 'บัญชีพนักงานของคุณยังไม่ได้ผูกกับสาขา กรุณาติดต่อผู้ดูแลระบบ');
            }
        } else {
            $branchId = $request->input('branch_id', $user->branch_id);
            $currentBranch = $branches->firstWhere('id', $branchId) ?? $branches->first();
        }

        if (!$currentBranch) {
            abort(404, 'ไม่พบข้อมูลสาขาในระบบ');
        }

        // ดึงข้อมูล StockLevel ของสาขานี้ทั้งหมด [variant_id => StockLevel]
        $stockLevels = StockLevel::withoutGlobalScopes()
            ->where('branch_id', $currentBranch->id)
            ->get()
            ->keyBy('variant_id');

        // โหลดสินค้าที่เปิดใช้งานพร้อมไซส์ทั้งหมด
        $products = Product::where('is_active', true)
            ->with(['variants' => function ($query) {
                $query->where('is_active', true)->orderBy('sort');
            }])
            ->orderBy('sort')
            ->get();

        // สรุปสถิติสต็อกของสาขา
        $totalVariants = 0;
        $totalUnits = 0;
        $lowStockCount = 0;
        $outOfStockCount = 0;

        $thresholdConfig = StockThresholdService::getConfigMap();

        foreach ($products as $product) {
            foreach ($product->variants as $variant) {
                $totalVariants++;
                $lv = $stockLevels->get($variant->id);
                $qty = $lv ? (int) $lv->qty : 0;
                $minQty = $lv ? (int) $lv->min_qty : StockThresholdService::getMinQty($product->category, $variant->size, $thresholdConfig);
                $totalUnits += $qty;

                if ($qty <= 0) {
                    $outOfStockCount++;
                } elseif ($qty <= $minQty) {
                    $lowStockCount++;
                }
            }
        }

        // ประวัติการอัปเดตสต็อกล่าสุดของสาขานี้
        $recentMovements = StockMovement::withoutGlobalScopes()
            ->with(['variant.product', 'user'])
            ->where('branch_id', $currentBranch->id)
            ->latest('id')
            ->take(15)
            ->get();

        return view('staff.stock', compact(
            'branches',
            'currentBranch',
            'products',
            'stockLevels',
            'totalVariants',
            'totalUnits',
            'lowStockCount',
            'outOfStockCount',
            'recentMovements'
        ));
    }

    /**
     * อัปเดตสต็อกรายชิ้น (รับของเข้า / นับยอดจริง / ปรับยอด)
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'mode' => ['required', 'in:receive,count,adjust'],
            'qty' => ['required', 'integer', 'min:0'],
            'reason' => ['nullable', 'in:receive,count,exchange,damaged,correction'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        $user = $request->user();

        if ($user->isEmployee() && (int) $user->branch_id !== (int) $validated['branch_id']) {
            return response()->json([
                'success' => false,
                'message' => 'พนักงานไม่มีสิทธิ์อัปเดตสต็อกของสาขาอื่น',
            ], 403);
        }

        $branchId = (int) $validated['branch_id'];
        $variantId = (int) $validated['variant_id'];
        $inputQty = (int) $validated['qty'];
        $mode = $validated['mode'];

        if ($mode === 'receive' && $inputQty < 1) {
            return response()->json([
                'success' => false,
                'message' => 'กรุณาระบุจำนวนสินค้าที่รับเข้าอย่างน้อย 1 ชิ้น',
            ], 422);
        }

        $existing = StockLevel::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->where('variant_id', $variantId)
            ->first();

        $beforeQty = $existing ? (int) $existing->qty : 0;

        if ($mode === 'receive') {
            $newQty = $beforeQty + $inputQty;
            $reasonEnum = StockReason::RECEIVE;
            $defaultNote = "รับสต็อกเข้าเพิ่ม +{$inputQty} ชิ้น (หน้าพนักงาน)";
        } elseif ($mode === 'count') {
            $newQty = $inputQty;
            $reasonEnum = StockReason::COUNT;
            $defaultNote = 'ตรวจนับและปรับยอดสต็อกจริง (หน้าพนักงาน)';
        } else {
            $newQty = $inputQty;
            $reasonEnum = StockReason::from($validated['reason'] ?? 'correction');
            $defaultNote = 'ปรับปรุงยอดสต็อก (หน้าพนักงาน)';
        }

        $note = trim((string) ($validated['note'] ?? '')) ?: $defaultNote;

        $stockLevel = $this->stockService->change(
            branchId: $branchId,
            variantId: $variantId,
            newQty: $newQty,
            reason: $reasonEnum,
            ref: null,
            note: $note,
            userId: $user->id
        );

        $status = $stockLevel->qty <= 0 ? 'out' : ($stockLevel->qty <= $stockLevel->min_qty ? 'low' : 'ok');

        return response()->json([
            'success' => true,
            'variant_id' => $variantId,
            'qty_before' => $beforeQty,
            'qty_after' => (int) $stockLevel->qty,
            'min_qty' => (int) $stockLevel->min_qty,
            'status' => $status,
            'reason_label' => $reasonEnum->label(),
            'message' => "อัปเดตสต็อกเรียบร้อย ({$beforeQty} → {$stockLevel->qty} ชิ้น)",
        ]);
    }

    /**
     * บันทึกอัปเดตสต็อกหลายรายการพร้อมกัน
     */
    public function bulkUpdate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'mode' => ['required', 'in:receive,count'],
            'note' => ['nullable', 'string', 'max:300'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'items.*.qty' => ['required', 'integer', 'min:0'],
        ]);

        $user = $request->user();

        if ($user->isEmployee() && (int) $user->branch_id !== (int) $validated['branch_id']) {
            return response()->json([
                'success' => false,
                'message' => 'พนักงานไม่มีสิทธิ์อัปเดตสต็อกของสาขาอื่น',
            ], 403);
        }

        $branchId = (int) $validated['branch_id'];
        $mode = $validated['mode'];
        $results = DB::transaction(function () use ($validated, $branchId, $mode, $user) {
            $updated = [];

            foreach ($validated['items'] as $item) {
                $variantId = (int) $item['variant_id'];
                $inputQty = (int) $item['qty'];

                if ($mode === 'receive' && $inputQty < 1) {
                    continue;
                }

                $existing = StockLevel::withoutGlobalScopes()
                    ->where('branch_id', $branchId)
                    ->where('variant_id', $variantId)
                    ->first();

                $beforeQty = $existing ? (int) $existing->qty : 0;

                if ($mode === 'receive') {
                    $newQty = $beforeQty + $inputQty;
                    $reasonEnum = StockReason::RECEIVE;
                    $defaultNote = "รับสต็อกเข้าเพิ่ม +{$inputQty} ชิ้น (บันทึกหลายรายการ)";
                } else {
                    $newQty = $inputQty;
                    $reasonEnum = StockReason::COUNT;
                    $defaultNote = 'ตรวจนับและตั้งยอดสต็อกจริง (บันทึกหลายรายการ)';
                }

                $note = trim((string) ($validated['note'] ?? '')) ?: $defaultNote;

                $lv = $this->stockService->change(
                    branchId: $branchId,
                    variantId: $variantId,
                    newQty: $newQty,
                    reason: $reasonEnum,
                    ref: null,
                    note: $note,
                    userId: $user->id
                );

                $updated[] = [
                    'variant_id' => $variantId,
                    'qty_before' => $beforeQty,
                    'qty_after' => (int) $lv->qty,
                    'min_qty' => (int) $lv->min_qty,
                    'status' => $lv->qty <= 0 ? 'out' : ($lv->qty <= $lv->min_qty ? 'low' : 'ok'),
                ];
            }

            return $updated;
        });

        return response()->json([
            'success' => true,
            'updated_count' => count($results),
            'items' => $results,
            'message' => 'บันทึกอัปเดตสต็อกทั้งหมด ' . count($results) . ' รายการเรียบร้อยแล้ว',
        ]);
    }
}
