<?php

namespace App\Http\Controllers\Web;

use App\Enums\ProductCategory;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Services\PosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(
        protected PosService $posService
    ) {}

    /**
     * หน้าจอขายหน้าร้าน (POS Web Checkout)
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // สาขา: ถ้าเป็นพนักงานจะใช้สาขาของตนเอง ถ้าเป็นแอดมินสามารถสลับเลือกดูสาขาอื่นได้
        $branches = Branch::where('is_active', true)->orderBy('id')->get();

        if ($user->isEmployee()) {
            $currentBranch = $user->branch ?? $branches->first();
        } else {
            $branchId = $request->input('branch_id', $user->branch_id);
            $currentBranch = $branches->firstWhere('id', $branchId) ?? $branches->first();
        }

        if (!$currentBranch) {
            abort(404, 'ไม่พบข้อมูลสาขาในระบบ');
        }

        // ดึงจำนวนสต็อกคงเหลือของทุก variant ในสาขานี้
        $stockMap = StockLevel::withoutGlobalScopes()
            ->where('branch_id', $currentBranch->id)
            ->pluck('qty', 'variant_id')
            ->toArray();

        // ดึงรายการสินค้าทั้งหมดพร้อม variants ที่วางจำหน่าย
        $products = Product::where('is_active', true)
            ->with(['variants' => function ($query) {
                $query->where('is_active', true)->orderBy('sort');
            }])
            ->orderBy('sort')
            ->get();

        // สรุปยอดขายล่าสุดของสาขานี้ 5 บิล
        $recentOrders = Order::withoutGlobalScopes()
            ->with(['items.variant.product', 'user'])
            ->where('branch_id', $currentBranch->id)
            ->where('status', 'paid')
            ->latest('id')
            ->take(5)
            ->get();

        return view('pos.index', compact('branches', 'currentBranch', 'products', 'stockMap', 'recentOrders'));
    }

    /**
     * กดยืนยันชำระเงิน (Checkout & Auto Stock Deduction)
     */
    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();

        // ตรวจสอบสิทธิ์สาขา: พนักงานสามารถทำรายการขายได้เฉพาะสาขาตนเอง
        if ($user->isEmployee() && $user->branch_id !== (int) $validated['branch_id']) {
            return response()->json([
                'success' => false,
                'message' => 'พนักงานไม่มีสิทธิ์ทำรายการขายในสาขาอื่น',
            ], 403);
        }

        $branch = Branch::findOrFail($validated['branch_id']);

        try {
            $order = $this->posService->checkout(
                branch: $branch,
                seller: $user,
                items: $validated['items'],
                note: $validated['note'] ?? 'ขายหน้าร้าน (POS Web)'
            );

            // โหลดข้อมูลความสัมพันธ์เพื่อนำไปแสดงผลใบเสร็จ
            $order->load(['items.variant.product', 'branch', 'user']);

            return response()->json([
                'success' => true,
                'message' => 'ชำระเงินและตัดสต็อกสินค้าในฐานข้อมูลเรียบร้อยแล้ว',
                'order' => [
                    'id' => $order->id,
                    'order_no' => $order->order_no,
                    'branch_name' => $order->branch?->name,
                    'seller_name' => $order->user?->name,
                    'total_amount' => (float) $order->total_amount,
                    'total_items' => (int) $order->total_items,
                    'paid_at' => $order->paid_at ? $order->paid_at->format('d/m/Y H:i:s') : now()->format('d/m/Y H:i:s'),
                    'items' => $order->items->map(function ($item) {
                        return [
                            'variant_id' => $item->variant_id,
                            'name' => $item->variant?->full_name ?? 'สินค้า',
                            'qty' => $item->qty,
                            'unit_price' => (float) $item->unit_price,
                            'subtotal' => (float) $item->subtotal,
                        ];
                    }),
                ],
            ], 201);
        } catch (InsufficientStockException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'variant_id' => $e->variantId,
                'available_qty' => $e->availableQty,
                'requested_qty' => $e->requestedQty,
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการทำรายการ: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * ดูรายละเอียดบิล/พิมพ์ใบเสร็จ
     */
    public function receipt(int $id): View
    {
        $user = auth()->user();
        $query = Order::withoutGlobalScopes()->with(['items.variant.product', 'branch', 'user']);

        if ($user->isEmployee()) {
            $query->where('branch_id', $user->branch_id);
        }

        $order = $query->findOrFail($id);

        return view('pos.receipt', compact('order'));
    }
}
