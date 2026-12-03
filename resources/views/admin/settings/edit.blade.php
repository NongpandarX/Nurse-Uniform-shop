<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งค่าระบบ — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'settings'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 max-w-5xl">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">ตั้งค่าระบบและการแจ้งเตือน</h1>
                <p class="mt-1 text-sm text-slate-500">กำหนดโหมดประหยัดโควต้า LINE, เกณฑ์สต็อกใกล้หมดแยกตามหมวดและไซส์, พร้อมเพย์ POS และพิกัด GPS</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <form method="POST" action="{{ route('admin.settings.send-digest') }}">
                    @csrf
                    <button type="submit" class="btn-secondary text-xs py-2">ส่งสรุปสต็อกเข้า LINE ตอนนี้</button>
                </form>
                <form method="POST" action="{{ route('admin.settings.apply-thresholds') }}" onsubmit="return confirm('ยืนยันนำเกณฑ์สต็อกขั้นต่ำที่ตั้งค่าไว้ไปอัปเดตให้สินค้าทุกสาขา?');">
                    @csrf
                    <button type="submit" class="btn-primary text-xs py-2">ซิงก์เกณฑ์ขั้นต่ำทุกสาขา</button>
                </form>
            </div>
        </div>

        @if(session('success'))
            <div class="max-w-5xl rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @php
            $lineMode = $settings['line_alert_mode']->value ?? 'economy';
            $isTrue = fn(string $key, bool $default = true): bool => isset($settings[$key])
                ? in_array($settings[$key]->value, ['1', 'true'], true)
                : $default;
        @endphp

        {{-- Live LINE Quota Overview --}}
        <section class="max-w-5xl grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
            <div class="pos-card p-4">
                <p class="text-xs font-semibold text-slate-500">โหมดแจ้งเตือน LINE ปัจจุบัน</p>
                <p class="mt-1.5 text-base font-bold text-slate-900">
                    @if($lineMode === 'digest_only')
                        ประหยัดสูงสุด (สรุปวันละ 1 ครั้ง)
                    @elseif($lineMode === 'economy')
                        ประหยัดโควต้า (แนะนำ)
                    @else
                        แจ้งเตือนทันทีทุกรายการ
                    @endif
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    @if($lineMode === 'digest_only')
                        ประมาณ 30 ข้อความ/เดือน (10% ของโควต้าฟรี)
                    @elseif($lineMode === 'economy')
                        ประมาณ 30–80 ข้อความ/เดือน (รวบใกล้หมดส่ง 09:00)
                    @else
                        เหมาะกับ Webhook ฟรีหรือแพ็กเกจรายเดือน
                    @endif
                </p>
            </div>
            <div class="pos-card p-4">
                <p class="text-xs font-semibold text-slate-500">ใช้โควต้า LINE วันนี้</p>
                <p class="mt-1.5 text-2xl font-bold text-brand-700 num">
                    {{ $quotaStatus['sent_today'] }}
                    @if($quotaStatus['daily_limit'] > 0)
                        <span class="text-sm font-medium text-slate-400">/ {{ $quotaStatus['daily_limit'] }} ข้อความ</span>
                    @else
                        <span class="text-sm font-medium text-slate-400">ข้อความ (ไม่จำกัด)</span>
                    @endif
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $quotaStatus['uses_free_webhook'] ? 'เชื่อมต่อ Webhook ฟรีไม่จำกัดโควต้า' : 'สรุปรายวัน 09:00 ไม่นับรวมในเพดานรายวัน' }}
                </p>
            </div>
            <div class="pos-card p-4">
                <p class="text-xs font-semibold text-slate-500">ระยะพักกันแจ้งซ้ำ (Cooldown)</p>
                <p class="mt-1.5 text-2xl font-bold text-slate-900 num">{{ $quotaStatus['cooldown_hours'] }} <span class="text-sm font-medium text-slate-500">ชั่วโมง</span></p>
                <p class="mt-1 text-xs text-slate-500">สินค้าเดิม/สาขาเดิมไม่ส่ง LINE ซ้ำในช่วงเวลาพัก</p>
            </div>
        </section>

        <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6 max-w-5xl">
            @csrf
            @method('PUT')

            {{-- 1. LINE Quota Saver Settings --}}
            <section class="pos-card p-5 sm:p-6 border-brand-200">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">นโยบายแจ้งเตือน LINE และประหยัดโควต้าข้อความ</h2>
                        <p class="mt-0.5 text-xs text-slate-500">ควบคุมปริมาณการส่ง LINE Messaging API (โควต้าฟรี 300 ข้อความ/เดือน) โดยทุกรายการยังคงบันทึกในแดชบอร์ดครบ 100%</p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="line_alert_mode" class="block text-sm font-semibold text-slate-700 mb-1.5">โหมดการส่ง LINE</label>
                        <select class="pos-input" id="line_alert_mode" name="line_alert_mode">
                            <option value="economy" {{ $lineMode === 'economy' ? 'selected' : '' }}>ประหยัดโควต้า — แนะนำ (รวบใกล้หมด 09:00, ส่งด่วนเฉพาะหมด/ผิดปกติ)</option>
                            <option value="digest_only" {{ $lineMode === 'digest_only' ? 'selected' : '' }}>ประหยัดสูงสุด (~30 ข้อความ/เดือน — ส่งเฉพาะสรุป 09:00)</option>
                            <option value="realtime" {{ $lineMode === 'realtime' ? 'selected' : '' }}>ส่งทันทีทุกรายการ (Real-time)</option>
                        </select>
                        <p class="mt-1 text-xs text-slate-500">โหมดประหยัดจะไม่ยิง LINE ทีละชิ้นตอนใกล้หมด แต่รวบเป็น 1 ข้อความตอน 09:00</p>
                    </div>

                    <div>
                        <label for="line_daily_quota_limit" class="block text-sm font-semibold text-slate-700 mb-1.5">เพดานแจ้งเตือนด่วนต่อวัน (ข้อความ)</label>
                        <input type="number" min="0" class="pos-input num" id="line_daily_quota_limit" name="line_daily_quota_limit"
                               value="{{ $settings['line_daily_quota_limit']->value ?? 8 }}">
                        <p class="mt-1 text-xs text-slate-500">แนะนำ 8 ข้อความ/วัน (ไม่เกิน 240/เดือน ปลอดภัยใต้เพดาน 300) ใส่ 0 = ไม่จำกัด</p>
                    </div>

                    <div>
                        <label for="line_alert_cooldown_hours" class="block text-sm font-semibold text-slate-700 mb-1.5">พักไม่ส่งซ้ำชิ้นเดิม (ชั่วโมง)</label>
                        <input type="number" min="0" class="pos-input num" id="line_alert_cooldown_hours" name="line_alert_cooldown_hours"
                               value="{{ $settings['line_alert_cooldown_hours']->value ?? 24 }}">
                        <p class="mt-1 text-xs text-slate-500">ป้องกันการยิง LINE ซ้ำเมื่อมีการแก้ยอดสต็อกไปมาภายในวันเดียว</p>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label for="line_realtime_out_of_stock" class="block text-xs font-semibold text-slate-700 mb-1">ส่ง LINE ด่วนเมื่อสินค้าหมด (0 ชิ้น)</label>
                        <select class="pos-input" id="line_realtime_out_of_stock" name="line_realtime_out_of_stock">
                            <option value="true" {{ $isTrue('line_realtime_out_of_stock', true) ? 'selected' : '' }}>เปิด (แนะนำ)</option>
                            <option value="false" {{ !$isTrue('line_realtime_out_of_stock', true) ? 'selected' : '' }}>ปิด (รอสรุป 09:00)</option>
                        </select>
                    </div>

                    <div>
                        <label for="line_realtime_abnormal_drop" class="block text-xs font-semibold text-slate-700 mb-1">ส่ง LINE ด่วนเมื่อสต็อกลดผิดปกติ</label>
                        <select class="pos-input" id="line_realtime_abnormal_drop" name="line_realtime_abnormal_drop">
                            <option value="true" {{ $isTrue('line_realtime_abnormal_drop', true) ? 'selected' : '' }}>เปิด (แนะนำ)</option>
                            <option value="false" {{ !$isTrue('line_realtime_abnormal_drop', true) ? 'selected' : '' }}>ปิด (ดูในแดชบอร์ด)</option>
                        </select>
                    </div>

                    <div>
                        <label for="line_notify_overdue_closing" class="block text-xs font-semibold text-slate-700 mb-1">ส่ง LINE ด่วนเมื่อสาขาปิดร้านช้า</label>
                        <select class="pos-input" id="line_notify_overdue_closing" name="line_notify_overdue_closing">
                            <option value="true" {{ $isTrue('line_notify_overdue_closing', true) ? 'selected' : '' }}>เปิด (แนะนำ)</option>
                            <option value="false" {{ !$isTrue('line_notify_overdue_closing', true) ? 'selected' : '' }}>ปิด</option>
                        </select>
                    </div>

                    <div>
                        <label for="line_notify_staff_late" class="block text-xs font-semibold text-slate-700 mb-1">ส่ง LINE เมื่อพนักงานเข้างานสาย</label>
                        <select class="pos-input" id="line_notify_staff_late" name="line_notify_staff_late">
                            <option value="false" {{ !$isTrue('line_notify_staff_late', false) ? 'selected' : '' }}>ปิด (ประหยัดโควต้า — ดูในแดชบอร์ด)</option>
                            <option value="true" {{ $isTrue('line_notify_staff_late', false) ? 'selected' : '' }}>เปิดส่งเข้า LINE</option>
                        </select>
                    </div>

                    <div>
                        <label for="line_notify_shop_closed" class="block text-xs font-semibold text-slate-700 mb-1">ส่ง LINE เมื่อปิดร้านปกติทุกวัน</label>
                        <select class="pos-input" id="line_notify_shop_closed" name="line_notify_shop_closed">
                            <option value="false" {{ !$isTrue('line_notify_shop_closed', false) ? 'selected' : '' }}>ปิด (ประหยัดได้ 120 ข้อความ/เดือน)</option>
                            <option value="true" {{ $isTrue('line_notify_shop_closed', false) ? 'selected' : '' }}>เปิดส่งทุกสาขาทุกวัน</option>
                        </select>
                    </div>

                    <div>
                        <label for="low_stock_ignore_unstocked" class="block text-xs font-semibold text-slate-700 mb-1">ข้ามสินค้าที่ยังไม่เคยลงสต็อก (0 ตั้งแต่แรก)</label>
                        <select class="pos-input" id="low_stock_ignore_unstocked" name="low_stock_ignore_unstocked">
                            <option value="true" {{ $isTrue('low_stock_ignore_unstocked', true) ? 'selected' : '' }}>เปิด (แนะนำ — แจ้งเฉพาะของที่มีขายจริง)</option>
                            <option value="false" {{ !$isTrue('low_stock_ignore_unstocked', true) ? 'selected' : '' }}>ปิด (นับรวมทุกไซส์ที่เป็น 0)</option>
                        </select>
                    </div>
                </div>
            </section>

            {{-- 2. Smart Minimum Stock Thresholds by Category & Size --}}
            <section class="pos-card p-5 sm:p-6">
                <div class="pb-4 border-b border-slate-100">
                    <h2 class="text-base font-bold text-slate-900">เกณฑ์สต็อกขั้นต่ำแยกตามหมวดสินค้าและกลุ่มไซส์</h2>
                    <p class="mt-0.5 text-xs text-slate-500">ปรับให้เหมาะกับอัตราหมุนเวียนจริงของร้านชุดพยาบาล เพื่อไม่ให้แจ้งเตือนถี่เกินจำเป็น (ตั้ง 0 เพื่อปิดการเตือนหมวดนั้น)</p>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-y border-slate-200 text-xs font-semibold text-slate-600">
                            <tr>
                                <th class="px-4 py-3 whitespace-nowrap">หมวดสินค้า</th>
                                <th class="px-4 py-3 whitespace-nowrap">ไซส์หลัก (ขายดี)</th>
                                <th class="px-4 py-3 whitespace-nowrap">ไซส์รอง (ปานกลาง)</th>
                                <th class="px-4 py-3 whitespace-nowrap">ไซส์พิเศษ (สต็อกน้อย)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-semibold text-slate-900">เสื้อพยาบาล (21 แบบ)</div>
                                    <div class="text-xs text-slate-500">แบ่งสต็อกหลายแบบ เตือนเมื่อใกล้หมดจริง</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <label for="min_qty_top_core" class="block text-xs text-slate-500 mb-1">S, M, L (แนะนำ 3)</label>
                                    <input type="number" min="0" class="pos-input num max-w-[110px]" id="min_qty_top_core" name="min_qty_top_core" value="{{ $thresholds['min_qty_top_core'] }}">
                                </td>
                                <td class="px-4 py-3.5">
                                    <label for="min_qty_top_mid" class="block text-xs text-slate-500 mb-1">SS, XL, XXL (แนะนำ 2)</label>
                                    <input type="number" min="0" class="pos-input num max-w-[110px]" id="min_qty_top_mid" name="min_qty_top_mid" value="{{ $thresholds['min_qty_top_mid'] }}">
                                </td>
                                <td class="px-4 py-3.5">
                                    <label for="min_qty_top_rare" class="block text-xs text-slate-500 mb-1">SSS, 3XL–5XL (แนะนำ 1)</label>
                                    <input type="number" min="0" class="pos-input num max-w-[110px]" id="min_qty_top_rare" name="min_qty_top_rare" value="{{ $thresholds['min_qty_top_rare'] }}">
                                </td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-semibold text-slate-900">กางเกง (ปกติ / Plus)</div>
                                    <div class="text-xs text-slate-500">แบบเดียวใช้คู่เสื้อทุกแบบ หมุนเวียนเร็วมาก</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <label for="min_qty_pants_core" class="block text-xs text-slate-500 mb-1">S, M, L, XL (แนะนำ 5)</label>
                                    <input type="number" min="0" class="pos-input num max-w-[110px]" id="min_qty_pants_core" name="min_qty_pants_core" value="{{ $thresholds['min_qty_pants_core'] }}">
                                </td>
                                <td class="px-4 py-3.5">
                                    <label for="min_qty_pants_mid" class="block text-xs text-slate-500 mb-1">SSS, SS, XXL (แนะนำ 3)</label>
                                    <input type="number" min="0" class="pos-input num max-w-[110px]" id="min_qty_pants_mid" name="min_qty_pants_mid" value="{{ $thresholds['min_qty_pants_mid'] }}">
                                </td>
                                <td class="px-4 py-3.5">
                                    <label for="min_qty_pants_rare" class="block text-xs text-slate-500 mb-1">3XL–5XL (แนะนำ 2)</label>
                                    <input type="number" min="0" class="pos-input num max-w-[110px]" id="min_qty_pants_rare" name="min_qty_pants_rare" value="{{ $thresholds['min_qty_pants_rare'] }}">
                                </td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-semibold text-slate-900">กระโปรง (ทรงเอ / ทรงตรง)</div>
                                    <div class="text-xs text-slate-500">สต็อกปกติ 5–10 ตัวต่อไซส์</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <label for="min_qty_skirt_core" class="block text-xs text-slate-500 mb-1">S, M, L (แนะนำ 3)</label>
                                    <input type="number" min="0" class="pos-input num max-w-[110px]" id="min_qty_skirt_core" name="min_qty_skirt_core" value="{{ $thresholds['min_qty_skirt_core'] }}">
                                </td>
                                <td class="px-4 py-3.5">
                                    <label for="min_qty_skirt_mid" class="block text-xs text-slate-500 mb-1">SS, XL, XXL (แนะนำ 2)</label>
                                    <input type="number" min="0" class="pos-input num max-w-[110px]" id="min_qty_skirt_mid" name="min_qty_skirt_mid" value="{{ $thresholds['min_qty_skirt_mid'] }}">
                                </td>
                                <td class="px-4 py-3.5">
                                    <label for="min_qty_skirt_rare" class="block text-xs text-slate-500 mb-1">SSS, 3XL–5XL (แนะนำ 1)</label>
                                    <input type="number" min="0" class="pos-input num max-w-[110px]" id="min_qty_skirt_rare" name="min_qty_skirt_rare" value="{{ $thresholds['min_qty_skirt_rare'] }}">
                                </td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-semibold text-slate-900">หมวกและอุปกรณ์เสริม</div>
                                    <div class="text-xs text-slate-500">ไม่มีไซส์ (หมวก, เข็มขัด, กระดุม, เข็ม)</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <label for="min_qty_hat" class="block text-xs text-slate-500 mb-1">หมวก (แนะนำ 5)</label>
                                    <input type="number" min="0" class="pos-input num max-w-[110px]" id="min_qty_hat" name="min_qty_hat" value="{{ $thresholds['min_qty_hat'] }}">
                                </td>
                                <td class="px-4 py-3.5" colspan="2">
                                    <label for="min_qty_accessory" class="block text-xs text-slate-500 mb-1">อุปกรณ์เสริม — เข็มขัด / กระดุม / เข็ม (แนะนำ 5)</label>
                                    <input type="number" min="0" class="pos-input num max-w-[110px]" id="min_qty_accessory" name="min_qty_accessory" value="{{ $thresholds['min_qty_accessory'] }}">
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-5 pt-4 border-t border-slate-100 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="abnormal_drop_qty" class="block text-sm font-semibold text-slate-700 mb-1.5">ยอดลดลงผิดปกติในครั้งเดียว (ชิ้น)</label>
                        <input type="number" min="1" class="pos-input num" id="abnormal_drop_qty" name="abnormal_drop_qty"
                               value="{{ $settings['abnormal_drop_qty']->value ?? 10 }}">
                        <p class="mt-1 text-xs text-slate-500">แจ้งเตือนเมื่อสต็อกลดทีเดียวตั้งแต่ค่านี้ขึ้นไป</p>
                    </div>

                    <div>
                        <label for="abnormal_drop_min_before" class="block text-sm font-semibold text-slate-700 mb-1.5">สต็อกเดิมขั้นต่ำก่อนคิด % ลดผิดปกติ</label>
                        <input type="number" min="1" class="pos-input num" id="abnormal_drop_min_before" name="abnormal_drop_min_before"
                               value="{{ $settings['abnormal_drop_min_before']->value ?? 10 }}">
                        <p class="mt-1 text-xs text-slate-500">ป้องกันเตือนมั่วเวลาขาย 1–2 ตัวตอนสินค้าเหลือน้อย</p>
                    </div>

                    <div>
                        <label for="media_retention_days" class="block text-sm font-semibold text-slate-700 mb-1.5">เก็บภาพถ่ายเช็คลิสต์ (วัน)</label>
                        <input type="number" min="7" class="pos-input num" id="media_retention_days" name="media_retention_days"
                               value="{{ $settings['media_retention_days']->value ?? 60 }}">
                        <p class="mt-1 text-xs text-slate-500">ลบภาพเก่าหลังพ้นกำหนด ยกเว้นรายการที่ปักหมุด</p>
                    </div>
                </div>

                <input type="hidden" name="default_min_qty" value="{{ $thresholds['min_qty_top_core'] }}">
            </section>

            {{-- 3. PromptPay QR Settings --}}
            <section class="pos-card p-5 sm:p-6">
                <h2 class="text-base font-bold text-slate-900">ตั้งค่าพร้อมเพย์ (PromptPay QR) หน้าร้าน POS</h2>
                <p class="mt-1 text-xs text-slate-500">หมายเลขพร้อมเพย์สำหรับสร้าง QR Code ล็อคยอดอัตโนมัติในหน้าชำระเงิน</p>

                <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="promptpay_id" class="block text-sm font-semibold text-slate-700 mb-1.5">เบอร์โทรศัพท์ หรือ เลขพร้อมเพย์ (PromptPay ID)</label>
                        <input type="text" class="pos-input num" id="promptpay_id" name="promptpay_id"
                               value="{{ $settings['promptpay_id']->value ?? '0658401328' }}"
                               placeholder="เช่น 0658401328">
                        <p class="mt-1 text-xs text-slate-500">รองรับเบอร์มือถือ 10 หลัก (ขึ้นต้นด้วย 0) หรือเลขบัตรประชาชน 13 หลัก</p>
                    </div>

                    <div>
                        <label for="promptpay_name" class="block text-sm font-semibold text-slate-700 mb-1.5">ชื่อบัญชีร้านที่แสดงบนหน้าจอ QR</label>
                        <input type="text" class="pos-input" id="promptpay_name" name="promptpay_name"
                               value="{{ $settings['promptpay_name']->value ?? 'ร้านชุดพยาบาล มินลดา' }}">
                        <p class="mt-1 text-xs text-slate-500">แสดงใต้ QR Code ในหน้าต่างชำระเงิน POS</p>
                    </div>
                </div>
            </section>

            {{-- 4. GPS & Geofence Settings --}}
            <section class="pos-card p-5 sm:p-6">
                <h2 class="text-base font-bold text-slate-900">เกณฑ์ความแม่นยำ GPS และ Geofence</h2>
                <p class="mt-1 text-xs text-slate-500">ควบคุมความแม่นยำของตำแหน่งที่ยอมรับได้สำหรับการเช็คชื่อและนับสต็อก</p>

                <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="max_accuracy_m" class="block text-sm font-semibold text-slate-700 mb-1.5">ความแม่นยำ GPS สูงสุด (เมตร)</label>
                        <input type="number" step="any" class="pos-input num" id="max_accuracy_m" name="max_accuracy_m"
                               value="{{ $settings['max_accuracy_m']->value ?? 40 }}">
                        <p class="mt-1 text-xs text-slate-500">ค่ามาตรฐาน 40 เมตร หากเกินนี้ระบบจะแจ้งว่าสัญญาณไม่ชัดเจน</p>
                    </div>

                    <div>
                        <label for="geofence_required_for_count" class="block text-sm font-semibold text-slate-700 mb-1.5">บังคับ Geofence ในการนับสต็อก</label>
                        <select class="pos-input" id="geofence_required_for_count" name="geofence_required_for_count">
                            <option value="true" {{ $isTrue('geofence_required_for_count', true) ? 'selected' : '' }}>เปิดใช้งาน (ต้องอยู่หน้าร้าน)</option>
                            <option value="false" {{ !$isTrue('geofence_required_for_count', true) ? 'selected' : '' }}>ปิดใช้งาน (นับจากที่ใดก็ได้)</option>
                        </select>
                        <p class="mt-1 text-xs text-slate-500">ต้องอยู่ภายในรัศมี 50 เมตรของสาขาเพื่อส่งผลนับสต็อก</p>
                    </div>

                    <div>
                        <label for="geofence_required_for_closing" class="block text-sm font-semibold text-slate-700 mb-1.5">บังคับ Geofence ในการปิดร้าน</label>
                        <select class="pos-input" id="geofence_required_for_closing" name="geofence_required_for_closing">
                            <option value="true" {{ $isTrue('geofence_required_for_closing', true) ? 'selected' : '' }}>เปิดใช้งาน (ต้องอยู่หน้าร้าน)</option>
                            <option value="false" {{ !$isTrue('geofence_required_for_closing', true) ? 'selected' : '' }}>ปิดใช้งาน</option>
                        </select>
                        <p class="mt-1 text-xs text-slate-500">ต้องอยู่หน้าร้านเมื่อกดยืนยันปิดร้านประจำวัน</p>
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" name="apply_thresholds" value="1" class="btn-primary px-6 py-3">บันทึกและอัปเดตเกณฑ์สต็อกทุกสาขา</button>
                <button type="submit" class="btn-secondary px-5 py-3">บันทึกเฉพาะค่าตั้งค่า</button>
            </div>
        </form>
    </main>
</body>
</html>
