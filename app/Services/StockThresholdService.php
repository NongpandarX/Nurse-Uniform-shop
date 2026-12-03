<?php

namespace App\Services;

use App\Enums\ProductCategory;
use App\Enums\Size;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\StockLevel;
use Illuminate\Support\Facades\DB;

class StockThresholdService
{
    /**
     * ค่าเกณฑ์สต็อกขั้นต่ำเริ่มต้นที่เหมาะสมกับร้านชุดพยาบาล มินลดา
     * แยกตามหมวดสินค้าและกลุ่มไซส์ตามยอดขายจริง
     */
    public const DEFAULTS = [
        // เสื้อพยาบาล (21 แบบ): แบ่งสต็อกหลายแบบ จึงไม่ควรตั้งสูงจนเตือนถี่
        'min_qty_top_core' => 3,      // ไซส์หลักขายดี: S, M, L
        'min_qty_top_mid' => 2,       // ไซส์รอง: SS, XL, XXL
        'min_qty_top_rare' => 1,      // ไซส์พิเศษ: SSS, 3XL, 4XL, 5XL

        // กางเกง (มีแบบเดียว ใส่คู่กับเสื้อทุกแบบ หมุนเวียนเร็วมาก)
        'min_qty_pants_core' => 5,    // ไซส์หลักขายดี: S, M, L, XL
        'min_qty_pants_mid' => 3,     // ไซส์รอง: SSS, SS, XXL
        'min_qty_pants_rare' => 2,    // ไซส์พิเศษ: 3XL, 4XL, 5XL

        // กระโปรง (2 แบบ: ทรงเอ, ทรงตรง)
        'min_qty_skirt_core' => 3,    // ไซส์หลักขายดี: S, M, L
        'min_qty_skirt_mid' => 2,     // ไซส์รอง: SS, XL, XXL
        'min_qty_skirt_rare' => 1,    // ไซส์พิเศษ: SSS, 3XL, 4XL, 5XL

        // หมวก และ อุปกรณ์เสริม (ไม่มีไซส์ ซื้อคู่ชุดเป็นประจำ)
        'min_qty_hat' => 5,
        'min_qty_accessory' => 5,
    ];

    /**
     * อ่านค่าตั้งค่าเกณฑ์ขั้นต่ำทั้งหมด (รวมจาก DB + default fallback)
     *
     * @return array<string, int>
     */
    public static function getConfigMap(): array
    {
        $keys = array_keys(self::DEFAULTS);
        $stored = Setting::whereIn('key', $keys)->pluck('value', 'key');

        $result = [];
        foreach (self::DEFAULTS as $key => $default) {
            $result[$key] = isset($stored[$key]) ? max(0, (int) $stored[$key]) : $default;
        }

        return $result;
    }

    /**
     * คำนวณเกณฑ์สต็อกขั้นต่ำ (min_qty) ตามประเภทสินค้าและไซส์
     *
     * @param array<string, int>|null $configMap ส่ง map มาได้เพื่อลดการ query ซ้ำในลูป
     */
    public static function getMinQty(ProductCategory $category, ?Size $size = null, ?array $configMap = null): int
    {
        $cfg = $configMap ?? self::getConfigMap();

        if ($category === ProductCategory::HAT) {
            return $cfg['min_qty_hat'];
        }

        if ($category === ProductCategory::ACCESSORY) {
            return $cfg['min_qty_accessory'];
        }

        if ($category === ProductCategory::PANTS) {
            return match ($size) {
                Size::S, Size::M, Size::L, Size::XL => $cfg['min_qty_pants_core'],
                Size::SSS, Size::SS, Size::XXL => $cfg['min_qty_pants_mid'],
                Size::THREE_XL, Size::FOUR_XL, Size::FIVE_XL => $cfg['min_qty_pants_rare'],
                default => $cfg['min_qty_pants_mid'],
            };
        }

        if ($category === ProductCategory::SKIRT) {
            return match ($size) {
                Size::S, Size::M, Size::L => $cfg['min_qty_skirt_core'],
                Size::SS, Size::XL, Size::XXL => $cfg['min_qty_skirt_mid'],
                Size::SSS, Size::THREE_XL, Size::FOUR_XL, Size::FIVE_XL => $cfg['min_qty_skirt_rare'],
                default => $cfg['min_qty_skirt_mid'],
            };
        }

        // Default: ProductCategory::TOP
        return match ($size) {
            Size::S, Size::M, Size::L => $cfg['min_qty_top_core'],
            Size::SS, Size::XL, Size::XXL => $cfg['min_qty_top_mid'],
            Size::SSS, Size::THREE_XL, Size::FOUR_XL, Size::FIVE_XL => $cfg['min_qty_top_rare'],
            default => $cfg['min_qty_top_mid'],
        };
    }

    /**
     * คำนวณ min_qty จาก ProductVariant โดยตรง
     */
    public static function getMinQtyForVariant(ProductVariant $variant, ?array $configMap = null): int
    {
        $variant->loadMissing('product');
        $category = $variant->product?->category ?? ProductCategory::TOP;

        return self::getMinQty($category, $variant->size, $configMap);
    }

    /**
     * นำเกณฑ์ min_qty ปัจจุบันไปอัปเดตให้ stock_levels ทุกสาขา (หรือเฉพาะสาขาที่ระบุ)
     *
     * @return int จำนวนแถวที่อัปเดต
     */
    public static function applyToStockLevels(?int $branchId = null): int
    {
        $configMap = self::getConfigMap();
        $variants = ProductVariant::with('product')->get();
        $updated = 0;

        DB::transaction(function () use ($variants, $branchId, $configMap, &$updated) {
            foreach ($variants as $variant) {
                $newMin = self::getMinQtyForVariant($variant, $configMap);

                $query = StockLevel::withoutGlobalScopes()
                    ->where('variant_id', $variant->id);

                if ($branchId !== null) {
                    $query->where('branch_id', $branchId);
                }

                // อัปเดต min_qty
                $affected = (clone $query)->update(['min_qty' => $newMin]);
                $updated += $affected;

                // ถ้าสต็อกปัจจุบัน > min_qty ใหม่ ให้ล้าง low_stock_alerted_at เพื่อไม่ให้ค้างสถานะแจ้งเตือนเก่า
                (clone $query)
                    ->where('qty', '>', $newMin)
                    ->whereNotNull('low_stock_alerted_at')
                    ->update(['low_stock_alerted_at' => null]);
            }
        });

        return $updated;
    }
}
