<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดการนับสต็อก — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'stock-counts'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="space-y-1.5">
            <a href="{{ route('admin.stock-counts.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                <span>กลับไปรายงานนับสต็อก</span>
            </a>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">รายละเอียดการนับสต็อก — สาขา {{ $stockCount->branch?->name }}</h1>
            <p class="text-sm text-slate-500 num">วันที่นับ: {{ $stockCount->count_date ? \Carbon\Carbon::parse($stockCount->count_date)->format('d/m/Y') : '-' }} · รอบที่ {{ $stockCount->revision ?? 1 }}</p>
        </div>

        <section class="pos-card p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <div class="text-xs font-medium text-slate-500">สาขา</div>
                <div class="mt-1 text-base font-semibold text-slate-900">{{ $stockCount->branch?->name }} ({{ $stockCount->branch?->code }})</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">ผู้ส่งผลการนับ</div>
                <div class="mt-1 text-base font-semibold text-slate-900">{{ $stockCount->submittedBy?->name ?? '-' }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">เวลาที่ส่ง</div>
                <div class="mt-1 text-base font-semibold text-slate-900 num">{{ $stockCount->submitted_at ? $stockCount->submitted_at->format('d/m/Y H:i:s น.') : '-' }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">สถานะ</div>
                <div class="mt-1">
                    <span class="badge-ok">{{ $stockCount->status === 'submitted' ? 'ส่งเรียบร้อยแล้ว' : $stockCount->status }}</span>
                </div>
            </div>
        </section>

        <section class="pos-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-base font-bold text-slate-900">รายการสินค้าที่นับ</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3">สินค้า / ไซส์</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">ยอดก่อนนับ</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">ยอดที่นับได้</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">ส่วนต่าง</th>
                            <th class="px-5 py-3">เหตุผล / หมายเหตุ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($stockCount->items as $item)
                            @php
                                $diff = $item->diff ?? (($item->counted_qty ?? 0) - ($item->prev_qty ?? 0));
                            @endphp
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 font-semibold text-slate-900">
                                    {{ $item->variant?->full_name ?? ($item->variant?->product?->name ?? 'สินค้า') }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-medium text-slate-600 num">{{ $item->prev_qty ?? 0 }}</td>
                                <td class="px-5 py-3.5 text-right font-bold text-brand-700 num">{{ $item->counted_qty ?? 0 }}</td>
                                <td class="px-5 py-3.5 text-right font-bold num {{ $diff === 0 ? 'text-emerald-600' : ($diff < 0 ? 'text-rose-600' : 'text-amber-600') }}">
                                    {{ $diff > 0 ? '+' . $diff : $diff }}
                                </td>
                                <td class="px-5 py-3.5 text-slate-500">{{ $item->reason ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-slate-400">
                                    ไม่มีรายการสินค้านับในรอบนี้
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
