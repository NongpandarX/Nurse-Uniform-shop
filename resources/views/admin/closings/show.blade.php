<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดการปิดร้าน — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'closings'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="space-y-1.5">
            <a href="{{ route('admin.closings.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                <span>กลับไปหน้ารายการปิดร้าน</span>
            </a>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">รายละเอียดการปิดร้าน — สาขา {{ $closing->branch?->name }}</h1>
            <p class="text-sm text-slate-500 num">ประจำวันที่ {{ $closing->closing_date->format('Y-m-d') }} · ปิดเมื่อ {{ $closing->closed_at ? $closing->closed_at->format('H:i:s น.') : '-' }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="pos-card p-5">
                <div class="text-xs font-semibold text-slate-500">ผู้แจ้งปิดร้าน</div>
                <div class="mt-1.5 text-lg font-bold text-slate-900">{{ $closing->closedBy?->name ?? 'ไม่ระบุ' }}</div>
                <div class="text-xs text-slate-500 num">รหัสพนักงาน: {{ $closing->closedBy?->employee_code ?? '-' }}</div>
            </div>
            <div class="pos-card p-5">
                <div class="text-xs font-semibold text-slate-500">พนักงานที่เข้างานวันนี้</div>
                <div class="mt-2 text-2xl font-bold text-slate-900 num">{{ $closing->staff_present }} คน</div>
            </div>
            <div class="pos-card p-5">
                <div class="text-xs font-semibold text-slate-500">สินค้าใกล้หมด / หมดสต็อก</div>
                <div class="mt-2 text-2xl font-bold num {{ $closing->low_stock_count > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                    {{ $closing->low_stock_count }} รายการ
                </div>
            </div>
        </div>

        @if($closing->note)
            <section class="rounded-xl border border-emerald-200 bg-emerald-50 p-5">
                <h2 class="text-sm font-bold text-emerald-900">หมายเหตุการปิดร้าน</h2>
                <p class="mt-1 text-sm text-emerald-800">{{ $closing->note }}</p>
            </section>
        @endif

        {{-- Stock Count Summary --}}
        <section class="pos-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">การนับสต็อกประจำวัน</h2>
                @if($closing->stockCount)
                    <span class="badge-ok num">รอบที่ #{{ $closing->stockCount->id }} (ส่งแล้ว)</span>
                @else
                    <span class="badge-warn">ไม่มีข้อมูล</span>
                @endif
            </div>

            @if($closing->stockCount && $closing->stockCount->items)
                <div class="px-5 py-3 bg-slate-50/70 border-b border-slate-100 text-xs text-slate-500 num">
                    ส่งเมื่อ: {{ $closing->stockCount->submitted_at ? $closing->stockCount->submitted_at->format('Y-m-d H:i') : '-' }}
                    · รวมรายการที่นับ: {{ $closing->stockCount->items->count() }} รายการ
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                            <tr>
                                <th class="px-5 py-3">สินค้า</th>
                                <th class="px-5 py-3 whitespace-nowrap">ไซส์ / ตัวเลือก</th>
                                <th class="px-5 py-3 text-right whitespace-nowrap">ยอดก่อนนับ</th>
                                <th class="px-5 py-3 text-right whitespace-nowrap">ยอดที่นับได้</th>
                                <th class="px-5 py-3 whitespace-nowrap">ส่วนต่าง</th>
                                <th class="px-5 py-3 whitespace-nowrap">ผู้ตรวจนับ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($closing->stockCount->items->take(10) as $item)
                                <tr class="hover:bg-slate-50/80">
                                    <td class="px-5 py-3 font-semibold text-slate-900">{{ $item->variant?->product?->name }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap text-slate-600">{{ $item->variant?->size?->value ?? $item->variant?->option ?? '-' }}</td>
                                    <td class="px-5 py-3 text-right text-slate-600 num">{{ $item->prev_qty }}</td>
                                    <td class="px-5 py-3 text-right font-bold text-slate-900 num">{{ $item->counted_qty }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        @if($item->diff == 0)
                                            <span class="badge-ok num">0</span>
                                        @elseif($item->diff > 0)
                                            <span class="badge-info num">+{{ $item->diff }}</span>
                                        @else
                                            <span class="badge-err num">{{ $item->diff }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-slate-700">{{ $item->countedBy?->name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($closing->stockCount->items->count() > 10)
                    <div class="px-5 py-3 text-center text-xs text-slate-400 border-t border-slate-100 num">
                        แสดงตัวอย่าง 10 รายการแรก จากทั้งหมด {{ $closing->stockCount->items->count() }} รายการ
                    </div>
                @endif
            @else
                <div class="px-5 py-8 text-center text-sm text-slate-400">ไม่มีข้อมูลการนับสต็อกสำหรับรอบนี้</div>
            @endif
        </section>

        {{-- Closing Checklist Summary --}}
        @php
            $closingSubStatus = $closing->closingSubmission?->status instanceof \BackedEnum
                ? $closing->closingSubmission->status->value
                : (string) ($closing->closingSubmission?->status ?? '');
        @endphp
        <section class="pos-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">เช็คลิสต์ปิดร้าน</h2>
                @if($closing->closingSubmission)
                    <span class="badge-ok">สถานะ: {{ $closingSubStatus }}</span>
                @else
                    <span class="badge-warn">ไม่มีข้อมูล</span>
                @endif
            </div>
            @if($closing->closingSubmission && $closing->closingSubmission->items)
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                            <tr>
                                <th class="px-5 py-3">ข้อกำหนด</th>
                                <th class="px-5 py-3 whitespace-nowrap">ผลตรวจ</th>
                                <th class="px-5 py-3 whitespace-nowrap">รูปภาพหลักฐาน</th>
                                <th class="px-5 py-3">หมายเหตุ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($closing->closingSubmission->items as $item)
                                <tr class="hover:bg-slate-50/80">
                                    <td class="px-5 py-3 font-semibold text-slate-900">{{ $item->templateItem?->title ?? ($item->templateItem?->label ?? '-') }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        @if($item->is_passed ?? $item->is_ok ?? false)
                                            <span class="badge-ok">เรียบร้อย</span>
                                        @else
                                            <span class="badge-err">ไม่เรียบร้อย</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <span class="badge-info num">{{ $item->photos?->count() ?? 0 }} รูป</span>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item->note ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-5 py-8 text-center text-sm text-slate-400">ไม่มีข้อมูลเช็คลิสต์ปิดร้าน</div>
            @endif
        </section>
    </main>
</body>
</html>
