<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สต็อกสาขา {{ $branch->name }} — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        @media print {
            @page {
                size: A4 landscape;
                margin: 10mm;
            }
            html, body {
                background: #ffffff !important;
                overflow: visible !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .print-full-table-wrap {
                overflow: visible !important;
            }
            .print-card {
                border: 1px solid #cbd5e1 !important;
                box-shadow: none !important;
                border-radius: 6px !important;
            }
            .print-matrix-table {
                width: 100% !important;
                font-size: 10px !important;
                border-collapse: collapse !important;
            }
            .print-matrix-table th,
            .print-matrix-table td {
                position: static !important;
                padding: 4px 5px !important;
                border: 1px solid #cbd5e1 !important;
                min-width: auto !important;
            }
            .print-matrix-table thead {
                display: table-header-group;
            }
            .print-matrix-table tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .print-page-break {
                break-before: auto;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex print:block print:bg-white">
    @include('admin.partials.sidebar', ['active' => 'stock'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6 print:p-0 print:space-y-4">
        {{-- Print-only Official Sheet Header --}}
        <div class="hidden print:flex items-center justify-between pb-3 border-b-2 border-slate-800">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="ร้านชุดพยาบาล มินลดา" class="w-11 h-11 object-contain">
                <div>
                    <div class="text-base font-bold text-slate-900">ร้านชุดพยาบาล มินลดา — ตารางสต็อกสินค้าคงเหลือ</div>
                    <div class="text-xs text-slate-600">สาขา: {{ $branch->name }} ({{ $branch->code }})</div>
                </div>
            </div>
            <div class="text-right text-xs text-slate-600 num">
                <div>วันที่พิมพ์: {{ now()->format('d/m/Y H:i น.') }}</div>
                <div>ผู้พิมพ์: {{ auth()->user()->name }}</div>
            </div>
        </div>

        {{-- Screen Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 print:hidden">
            <div class="space-y-1.5 min-w-0">
                <a href="{{ route('admin.stock.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                    <span>กลับไปเลือกสาขา</span>
                </a>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">ตารางสต็อก: สาขา{{ $branch->name }}</h1>
                <p class="text-sm text-slate-500">ภาพรวมจำนวนคงเหลือแยกตามแบบสินค้าและไซส์ทั้งหมดของสาขา{{ $branch->name }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" onclick="window.print()" class="btn-primary">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                    <span>พิมพ์ตารางสต็อก</span>
                </button>
                <a href="{{ route('staff.stock.index', ['branch_id' => $branch->id]) }}" class="btn-success">รับของเข้า / อัปเดตสต็อก</a>
                <a href="{{ route('admin.stock.movements', ['branch_id' => $branch->id]) }}" class="btn-secondary">ประวัติเคลื่อนไหวสาขานี้</a>
            </div>
        </div>

        {{-- Legend --}}
        <div class="pos-card print-card px-4 py-3 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-slate-600 print:py-2">
            <div class="inline-flex items-center gap-2">
                <span class="w-3.5 h-3.5 rounded bg-amber-50 border border-amber-400"></span>
                <span>ใกล้หมด (≤ เกณฑ์ขั้นต่ำ)</span>
            </div>
            <div class="inline-flex items-center gap-2">
                <span class="w-3.5 h-3.5 rounded bg-rose-100 border border-rose-400"></span>
                <span>หมดสต็อก (0 ชิ้น)</span>
            </div>
            <div class="inline-flex items-center gap-2">
                <span class="w-3.5 h-3.5 rounded bg-white border border-slate-300"></span>
                <span>สต็อกปกติ</span>
            </div>
        </div>

        @php
            $standardSizes = \App\Enums\Size::cases();
            $grandTotalGarments = 0;
        @endphp

        {{-- Matrix Table --}}
        <section class="pos-card print-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-2 print:px-3 print:py-2">
                <h2 class="text-base font-bold text-slate-900 print:text-xs">ชุดพยาบาล กระโปรง และกางเกง (ตารางแบบ × ไซส์)</h2>
                <span class="text-xs text-slate-500 print:hidden">เลื่อนซ้าย-ขวาเพื่อดูครบทุกไซส์</span>
            </div>
            <div class="overflow-x-auto print-full-table-wrap">
                <table class="w-full text-xs sm:text-sm text-center border-collapse print-matrix-table">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="sticky left-0 z-20 bg-slate-50 px-4 py-3 text-left whitespace-nowrap border-r border-slate-200 min-w-[140px]">แบบสินค้า</th>
                            <th class="px-3 py-3 text-left whitespace-nowrap border-r border-slate-200">ตัวเลือก</th>
                            @foreach($standardSizes as $size)
                                <th class="px-2.5 py-3 min-w-[48px] border-r border-slate-100">{{ $size->value }}</th>
                            @endforeach
                            <th class="px-3 py-3 whitespace-nowrap bg-slate-100 text-slate-800">รวม</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($products->where('has_sizes', true) as $product)
                            @php
                                $variantsGrouped = $product->variants->groupBy(fn($v) => $v->option ?? '-');
                            @endphp
                            @foreach($variantsGrouped as $opt => $variants)
                                @php $rowTotal = 0; @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-semibold text-slate-900 whitespace-nowrap border-r border-slate-200">{{ $product->name }}</td>
                                    <td class="px-3 py-2.5 text-left text-xs text-slate-500 whitespace-nowrap border-r border-slate-200">{{ $opt !== '-' ? $opt : '-' }}</td>
                                    @foreach($standardSizes as $size)
                                        @php
                                            $variant = $variants->first(fn($v) => $v->size === $size);
                                            $stockLevel = $variant?->stockLevels->first();
                                            $qty = $stockLevel?->qty ?? 0;
                                            $minQty = $stockLevel?->min_qty ?? 3;
                                            if ($stockLevel) {
                                                $rowTotal += $qty;
                                            }

                                            $cellClass = 'text-slate-700';
                                            if ($stockLevel) {
                                                if ($qty <= 0) {
                                                    $cellClass = 'cell-out-of-stock';
                                                } elseif ($minQty > 0 && $qty <= $minQty) {
                                                    $cellClass = 'cell-low-stock';
                                                }
                                            } else {
                                                $cellClass = 'text-slate-300';
                                            }
                                        @endphp
                                        <td class="px-2.5 py-2.5 num border-r border-slate-100 {{ $cellClass }}" title="{{ $variant?->full_name }}: {{ $qty }} ชิ้น (ขั้นต่ำ {{ $minQty }})">
                                            {{ $stockLevel ? $qty : '-' }}
                                        </td>
                                    @endforeach
                                    @php $grandTotalGarments += $rowTotal; @endphp
                                    <td class="px-3 py-2.5 font-bold text-slate-900 bg-slate-50 num">{{ $rowTotal }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-100 border-t border-slate-300 font-bold text-slate-900">
                        <tr>
                            <td colspan="{{ count($standardSizes) + 2 }}" class="px-4 py-2.5 text-right text-xs sm:text-sm">รวมสินค้าแบบมีไซส์ทั้งหมด (สาขา{{ $branch->name }}):</td>
                            <td class="px-3 py-2.5 num">{{ number_format($grandTotalGarments) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        {{-- Accessories Table --}}
        <section class="pos-card print-card overflow-hidden print-page-break">
            <div class="px-5 py-4 border-b border-slate-200 print:px-3 print:py-2">
                <h2 class="text-base font-bold text-slate-900 print:text-xs">อุปกรณ์เสริมและหมวก (ไม่มีไซส์)</h2>
            </div>
            <div class="overflow-x-auto print-full-table-wrap">
                <table class="w-full text-sm text-left print-matrix-table">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3">รายการอุปกรณ์</th>
                            <th class="px-5 py-3 whitespace-nowrap">รหัสสินค้า</th>
                            <th class="px-5 py-3 text-center whitespace-nowrap">คงเหลือ</th>
                            <th class="px-5 py-3 text-center whitespace-nowrap">เกณฑ์ขั้นต่ำ</th>
                            <th class="px-5 py-3 whitespace-nowrap">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($products->where('has_sizes', false) as $product)
                            @php
                                $variant = $product->variants->first();
                                $stockLevel = $variant?->stockLevels->first();
                                $qty = $stockLevel?->qty ?? 0;
                                $minQty = $stockLevel?->min_qty ?? 5;
                                $isOut = $stockLevel && $qty <= 0;
                                $isLow = $stockLevel && $minQty > 0 && $qty > 0 && $qty <= $minQty;
                            @endphp
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3 font-semibold text-slate-900 text-left">{{ $product->name }}</td>
                                <td class="px-5 py-3 whitespace-nowrap text-left">
                                    <code class="rounded bg-slate-100 px-2 py-0.5 text-xs font-mono text-slate-700">{{ $product->code }}</code>
                                </td>
                                <td class="px-5 py-3 text-center font-bold num {{ $isOut ? 'cell-out-of-stock' : ($isLow ? 'cell-low-stock' : 'text-slate-900') }}">
                                    {{ $stockLevel ? $qty : '-' }}
                                </td>
                                <td class="px-5 py-3 text-center text-slate-600 num">{{ $minQty }}</td>
                                <td class="px-5 py-3 whitespace-nowrap text-left">
                                    @if($isOut)
                                        <span class="badge-err">หมดสต็อก</span>
                                    @elseif($isLow)
                                        <span class="badge-warn">ใกล้หมด</span>
                                    @else
                                        <span class="badge-ok">ปกติ</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Print-only Sign-off Area --}}
        <div class="hidden print:grid grid-cols-3 gap-8 pt-6 text-xs text-slate-700">
            <div class="text-center">
                <div class="border-b border-slate-400 h-8"></div>
                <div class="mt-1.5">ผู้ตรวจนับสต็อก (สาขา{{ $branch->name }})</div>
            </div>
            <div class="text-center">
                <div class="border-b border-slate-400 h-8"></div>
                <div class="mt-1.5">ผู้ตรวจสอบ / ผู้จัดการร้าน</div>
            </div>
            <div class="text-center">
                <div class="border-b border-slate-400 h-8"></div>
                <div class="mt-1.5">วันที่ตรวจนับ ....../....../......</div>
            </div>
        </div>
    </main>
</body>
</html>
