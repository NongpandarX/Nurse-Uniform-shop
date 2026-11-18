<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockLevel;
use App\Services\PosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function __construct(
        protected PosService $posService
    ) {}

    /**
     * ดึงรายการสินค้าพร้อมไซส์ ราคา และสต็อกคงเหลือของสาขาสำหรับหน้า POS
     */
    public function products(Request $request): JsonResponse
    {
        $user = $request->user();
        $branchId = $user->isEmployee() ? $user->branch_id : ($request->input('branch_id') ?: Branch::where('is_active', true)->value('id'));

        if (!$branchId) {
            return response()->json(['message' => 'ไม่พบข้อมูลสาขาสำหรับการขาย'], 422);
        }

        // ดึง stock levels ของสาขานี้มาทำ map [variant_id => qty]
        $stockMap = StockLevel::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->pluck('qty', 'variant_id');

        $products = Product::where('is_active', true)
            ->with(['variants' => function ($q) {
                $q->where('is_active', true)->orderBy('sort');
            }])
            ->orderBy('sort')
            ->get()
            ->map(function ($product) use ($stockMap) {
                return [
                    'id' => $product->id,
                    'code' => $product->code,
                    'name' => $product->name,
                    'category' => $product->category?->value ?? $product->category,
                    'has_sizes' => $product->has_sizes,
                    'variants' => $product->variants->map(function ($variant) use ($stockMap) {
                        return [
                            'id' => $variant->id,
                            'sku' => $variant->sku,
                            'size' => $variant->size?->value ?? $variant->size,
                            'option' => $variant->option,
                            'full_name' => $variant->full_name,
                            'price' => (float) $variant->price,
                            'stock_qty' => (int) ($stockMap[$variant->id] ?? 0),
                        ];
                    }),
                ];
            });

        return response()->json([
            'branch_id' => $branchId,
            'products' => $products,
        ]);
    }

    /**
     * กดยืนยัน "ชำระเงินแล้ว" (Checkout & ตัดสต็อกอัตโนมัติ)
     */
    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();

        // ระบุสาขา: ถ้าเป็นพนักงานจะใช้สาขาตนเองเสมอ
        if ($user->isEmployee()) {
            if (!$user->branch_id) {
                return response()->json(['message' => 'พนักงานไม่ได้ผูกกับสาขาใด'], 403);
            }
            $branch = $user->branch;
        } else {
            $branchId = $validated['branch_id'] ?? Branch::where('is_active', true)->value('id');
            $branch = Branch::findOrFail($branchId);
        }

        try {
            $order = $this->posService->checkout(
                branch: $branch,
                seller: $user,
                items: $validated['items'],
                note: $validated['note'] ?? null
            );

            return response()->json([
                'message' => 'ชำระเงินและตัดสต็อกสินค้าเรียบร้อยแล้ว',
                'order' => $order,
            ], 201);
        } catch (\App\Exceptions\InsufficientStockException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'variant_id' => $e->variantId,
                'available_qty' => $e->availableQty,
                'requested_qty' => $e->requestedQty,
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'เกิดข้อผิดพลาดในการทำรายการ: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * ดูรายละเอียดบิลขาย
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $query = Order::withoutGlobalScopes()->with(['items.variant.product', 'branch', 'seller']);

        if ($user->isEmployee()) {
            $query->where('branch_id', $user->branch_id);
        }

        $order = $query->findOrFail($id);

        return response()->json(['order' => $order]);
    }
}

