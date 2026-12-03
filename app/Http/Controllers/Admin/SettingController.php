<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\LineNotificationService;
use App\Services\StockThresholdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(LineNotificationService $lineService): View
    {
        $settings = Setting::all()->keyBy('key');
        $quotaStatus = $lineService->getQuotaStatus();
        $thresholds = StockThresholdService::getConfigMap();

        return view('admin.settings.edit', compact('settings', 'quotaStatus', 'thresholds'));
    }

    public function update(Request $request): RedirectResponse
    {
        $applyThresholds = $request->boolean('apply_thresholds');
        $inputs = $request->except(['_token', '_method', 'apply_thresholds']);

        $booleanKeys = [
            'geofence_required_for_count',
            'geofence_required_for_checklist',
            'geofence_required_for_closing',
            'line_realtime_out_of_stock',
            'line_realtime_abnormal_drop',
            'line_notify_staff_late',
            'line_notify_shop_closed',
            'line_notify_overdue_closing',
            'low_stock_ignore_unstocked',
        ];

        foreach ($inputs as $key => $value) {
            $existing = Setting::where('key', $key)->first();
            $normalizedValue = (string) $value;

            if ($existing) {
                $existing->update(['value' => $normalizedValue]);
            } else {
                $inferredType = in_array($key, $booleanKeys, true)
                    ? 'boolean'
                    : (is_numeric($normalizedValue) && !str_starts_with($normalizedValue, '0') ? 'int' : 'string');

                Setting::create([
                    'key' => $key,
                    'value' => $normalizedValue,
                    'type' => $inferredType,
                ]);
            }
        }

        if ($applyThresholds) {
            $updatedCount = StockThresholdService::applyToStockLevels();
            return back()->with('success', "บันทึกการตั้งค่าและอัปเดตเกณฑ์สต็อกขั้นต่ำทุกสาขาเรียบร้อยแล้ว ({$updatedCount} รายการ)");
        }

        return back()->with('success', 'บันทึกการตั้งค่าระบบเรียบร้อยแล้ว');
    }

    public function applyThresholds(): RedirectResponse
    {
        $updatedCount = StockThresholdService::applyToStockLevels();

        return back()->with('success', "อัปเดตเกณฑ์สต็อกขั้นต่ำตามหมวดสินค้าและไซส์ให้ทุกสาขาเรียบร้อยแล้ว ({$updatedCount} รายการ)");
    }

    public function sendLowStockDigestNow(): RedirectResponse
    {
        Artisan::call('stock:low-digest');
        $output = trim(Artisan::output());

        return back()->with('success', $output !== '' ? $output : 'ดำเนินการสรุปสต็อกประจำวันเรียบร้อยแล้ว');
    }
}
