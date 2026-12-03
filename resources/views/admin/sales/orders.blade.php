<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติรายการขาย — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'sales'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="space-y-2">
            <a href="{{ route('admin.sales.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                <span>กลับไปหน้าสรุปยอดขาย</span>
            </a>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">ประวัติรายการบิลขาย</h1>
            <p class="text-sm text-slate-500">รายการบิลขายหน้าร้าน POS ของทุกสาขา</p>
        </div>

        <form method="GET" action="{{ route('admin.sales.orders') }}" class="pos-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label for="branch_id" class="block text-xs font-semibold text-slate-600 mb-1">สาขา</label>
                <select name="branch_id" id="branch_id" class="pos-input">
                    <option value="">ทุกสาขา</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string) $branchId === (string) $b->id ? 'selected' : '' }}>
                            {{ $b->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="date" class="block text-xs font-semibold text-slate-600 mb-1">วันที่</label>
                <input type="date" name="date" id="date" value="{{ $date }}" class="pos-input">
            </div>
            <div>
                <label for="search" class="block text-xs font-semibold text-slate-600 mb-1">ค้นหาเลขบิล</label>
                <input type="text" name="search" id="search" placeholder="เช่น ORD-KKC-..." value="{{ $search }}" class="pos-input">
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary flex-1 sm:flex-none">ค้นหา</button>
                <a href="{{ route('admin.sales.orders') }}" class="btn-secondary">ล้างตัวกรอง</a>
            </div>
        </form>

        <section class="pos-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3 whitespace-nowrap">เลขที่บิล</th>
                            <th class="px-5 py-3 whitespace-nowrap">สาขา</th>
                            <th class="px-5 py-3 whitespace-nowrap">พนักงานขาย</th>
                            <th class="px-5 py-3 whitespace-nowrap">วันที่ / เวลา</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">ยอดรวม (บาท)</th>
                            <th class="px-5 py-3 whitespace-nowrap">การชำระเงิน</th>
                            <th class="px-5 py-3 whitespace-nowrap">สถานะ</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($orders as $ord)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 font-bold text-brand-700 whitespace-nowrap num">{{ $ord->order_no }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-info">{{ $ord->branch?->name }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-slate-700 whitespace-nowrap">{{ $ord->seller?->name ?? ($ord->user?->name ?? '-') }}</td>
                                <td class="px-5 py-3.5 text-slate-500 whitespace-nowrap num">
                                    {{ $ord->paid_at ? $ord->paid_at->format('d/m/Y H:i:s น.') : ($ord->created_at ? $ord->created_at->format('d/m/Y H:i:s น.') : '-') }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-bold text-emerald-700 whitespace-nowrap num">
                                    ฿{{ number_format($ord->total_amount, 2) }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-neutral">
                                        @if($ord->payment_method === 'qr_scan')
                                            สแกน QR พร้อมเพย์
                                        @elseif($ord->payment_method === 'qr_cash')
                                            QR หรือเงินสด
                                        @else
                                            เงินสด
                                        @endif
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($ord->status === 'paid')
                                        <span class="badge-ok">ชำระแล้ว</span>
                                    @elseif($ord->status === 'cancelled')
                                        <span class="badge-err">ยกเลิกแล้ว</span>
                                    @else
                                        <span class="badge-info">{{ $ord->status }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.sales.show', $ord->id) }}" class="btn-secondary py-1.5 px-3 text-xs">ดูบิล</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center text-slate-400">
                                    ไม่พบรายการบิลขายตามเงื่อนไขที่เลือก
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($orders->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/60">
                    {{ $orders->withQueryString()->links() }}
                </div>
            @endif
        </section>
    </main>
</body>
</html>
