<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แดชบอร์ด — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'dashboard'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">แดชบอร์ดภาพรวมประจำวัน</h1>
                <p class="mt-1 text-sm text-slate-500">
                    สวัสดี {{ auth()->user()->name }} · {{ \Illuminate\Support\Carbon::parse($today)->locale('th')->translatedFormat('วันlที่ j F Y') }} ({{ $today }})
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('pos.index') }}" class="btn-success">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                    <span>เปิดหน้าขาย POS</span>
                </a>
                <a href="{{ route('admin.sales.index') }}" class="btn-primary">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" x2="12" y1="20" y2="10"/><line x1="18" x2="18" y1="20" y2="4"/><line x1="6" x2="6" y1="20" y2="16"/></svg>
                    <span>สรุปยอดขาย 4 สาขา</span>
                </a>
            </div>
        </div>

        {{-- KPI Grid --}}
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 sm:gap-4">
            <div class="pos-card p-4">
                <p class="text-xs font-medium text-slate-500">สาขาที่เปิดให้บริการ</p>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-slate-900 num">{{ $stats['total_branches'] }}</p>
            </div>
            <div class="pos-card p-4">
                <p class="text-xs font-medium text-slate-500">พนักงานเช็คชื่อเข้างาน</p>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-emerald-600 num">{{ $stats['present_count'] }}</p>
            </div>
            <div class="pos-card p-4">
                <p class="text-xs font-medium text-slate-500">มาสายวันนี้</p>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-amber-600 num">{{ $stats['late_count'] }}</p>
            </div>
            <div class="pos-card p-4">
                <p class="text-xs font-medium text-slate-500">ส่งผลนับสต็อกแล้ว</p>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-slate-900 num">{{ $stats['stock_counted_branches'] }}</p>
            </div>
            <div class="pos-card p-4">
                <p class="text-xs font-medium text-slate-500">สินค้าใกล้หมด / หมดสต็อก</p>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-rose-600 num">{{ $stats['low_stock_count'] }}</p>
            </div>
            <div class="pos-card p-4">
                <p class="text-xs font-medium text-slate-500">เช็คลิสต์รอตรวจสอบ</p>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-brand-700 num">{{ $stats['pending_checklists'] }}</p>
            </div>
        </div>

        {{-- Recent Notifications --}}
        <section class="pos-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
                <h2 class="text-base font-bold text-slate-900">การแจ้งเตือนล่าสุด</h2>
                <span class="text-xs text-slate-500 num">{{ $recentNotifications->count() }} รายการ</span>
            </div>

            @if($recentNotifications->isEmpty())
                <div class="px-5 py-8 text-center text-sm text-slate-500">
                    ยังไม่มีการแจ้งเตือนใหม่
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                            <tr>
                                <th class="px-5 py-3 whitespace-nowrap">เวลา</th>
                                <th class="px-5 py-3 whitespace-nowrap">ประเภท</th>
                                <th class="px-5 py-3">หัวข้อข้อความ</th>
                                <th class="px-5 py-3">รายละเอียด</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($recentNotifications as $notif)
                                <tr class="hover:bg-slate-50/80">
                                    <td class="px-5 py-3 whitespace-nowrap text-slate-500 num">
                                        {{ $notif->created_at ? $notif->created_at->format('H:i:s d/m/Y') : '-' }}
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        @if($notif->type === 'out_of_stock')
                                            <span class="badge-err">สินค้าหมด</span>
                                        @elseif($notif->type === 'low_stock')
                                            <span class="badge-warn">สินค้าใกล้หมด</span>
                                        @elseif($notif->type === 'abnormal_stock_drop')
                                            <span class="badge-warn">ลดผิดปกติ</span>
                                        @else
                                            <span class="badge-info">{{ $notif->type }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 font-semibold text-slate-900">{{ $notif->title }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $notif->body }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Low Stock Table --}}
        <section class="pos-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-bold text-slate-900">สินค้าใกล้หมดหรือหมดสต็อกที่ต้องเติมของ</h2>
                <a href="{{ route('admin.stock.index') }}" class="btn-secondary py-1.5 px-3 text-xs">
                    <span>ดูสต็อกทั้งหมด</span>
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            </div>

            @if($lowStockItems->isEmpty())
                <div class="px-5 py-8 text-center text-sm font-medium text-emerald-700 bg-emerald-50/40">
                    สินค้าทุกรายการอยู่ในระดับปลอดภัย ไม่มีรายการใกล้หมดสต็อก
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                            <tr>
                                <th class="px-5 py-3 whitespace-nowrap">สาขา</th>
                                <th class="px-5 py-3">สินค้า / ไซส์</th>
                                <th class="px-5 py-3 text-right whitespace-nowrap">คงเหลือ</th>
                                <th class="px-5 py-3 text-right whitespace-nowrap">ขั้นต่ำ</th>
                                <th class="px-5 py-3 whitespace-nowrap">สถานะ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($lowStockItems as $item)
                                <tr class="hover:bg-slate-50/80">
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <span class="badge-info">{{ $item->branch?->name }}</span>
                                    </td>
                                    <td class="px-5 py-3 font-semibold text-slate-900">{{ $item->item_name }}</td>
                                    <td class="px-5 py-3 text-right font-bold num {{ $item->qty <= 0 ? 'text-rose-600' : 'text-amber-600' }}">
                                        {{ $item->qty }}
                                    </td>
                                    <td class="px-5 py-3 text-right text-slate-600 num">{{ $item->min_qty }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        @if($item->qty <= 0)
                                            <span class="badge-err">หมดสต็อก</span>
                                        @else
                                            <span class="badge-warn">ใกล้หมด</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>
</body>
</html>
