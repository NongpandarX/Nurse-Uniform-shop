<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดบิลขาย — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'sales'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div class="space-y-1.5">
                <a href="{{ route('admin.sales.orders') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                    <span>กลับไปประวัติบิลขาย</span>
                </a>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight num">รายละเอียดบิลขาย #{{ $order->order_no }}</h1>
                <p class="text-sm text-slate-500">สาขา: {{ $order->branch?->name }} · วันที่: {{ $order->paid_at ? $order->paid_at->format('d/m/Y H:i:s น.') : '-' }}</p>
            </div>
            <a href="{{ route('pos.receipt', $order->id) }}" target="_blank" class="btn-primary shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                <span>พิมพ์ใบเสร็จ</span>
            </a>
        </div>

        {{-- Order Metadata --}}
        <section class="pos-card p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
                <div class="text-xs font-medium text-slate-500">เลขที่คำสั่งซื้อ</div>
                <div class="mt-1 text-base font-bold text-brand-700 num">{{ $order->order_no }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">สาขา</div>
                <div class="mt-1 text-base font-semibold text-slate-900">{{ $order->branch?->name }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">พนักงานแคชเชียร์</div>
                <div class="mt-1 text-base font-semibold text-slate-900">{{ $order->seller?->name ?? ($order->user?->name ?? '-') }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">วิธีชำระเงิน</div>
                <div class="mt-1 text-sm font-semibold text-slate-800">
                    @if($order->payment_method === 'qr_scan')
                        สแกน QR พร้อมเพย์
                    @elseif($order->payment_method === 'qr_cash')
                        QR หรือเงินสด
                    @else
                        เงินสด
                    @endif
                </div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">สถานะบิล</div>
                <div class="mt-1">
                    @if($order->status === 'paid')
                        <span class="badge-ok">ชำระเงินแล้ว</span>
                    @elseif($order->status === 'cancelled')
                        <span class="badge-err">ยกเลิกแล้ว</span>
                    @else
                        <span class="badge-info">{{ $order->status }}</span>
                    @endif
                </div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">ยอดรวมทั้งสิ้น</div>
                <div class="mt-1 text-xl font-bold text-emerald-700 num">฿{{ number_format($order->total_amount, 2) }}</div>
            </div>
        </section>

        {{-- Items Table --}}
        <section class="pos-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-base font-bold text-slate-900">รายการสินค้าในบิล</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3 w-14">#</th>
                            <th class="px-5 py-3">สินค้า / ไซส์</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">ราคาต่อหน่วย (บาท)</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">จำนวน (ชิ้น)</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">ยอดรวม (บาท)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($order->items as $idx => $item)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 text-slate-500 num">{{ $idx + 1 }}</td>
                                <td class="px-5 py-3.5 font-semibold text-slate-900">
                                    {{ $item->variant_name ?? $item->product_name }}
                                </td>
                                <td class="px-5 py-3.5 text-right text-slate-700 num">฿{{ number_format($item->unit_price, 2) }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold text-slate-900 num">{{ $item->qty }}</td>
                                <td class="px-5 py-3.5 text-right font-bold text-emerald-700 num">฿{{ number_format($item->subtotal, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 border-t border-slate-200">
                        <tr>
                            <th colspan="4" class="px-5 py-4 text-right text-sm font-bold text-slate-700">ยอดรวมสุทธิ ({{ $order->total_items }} ชิ้น):</th>
                            <th class="px-5 py-4 text-right text-lg font-bold text-emerald-700 num">฿{{ number_format($order->total_amount, 2) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
