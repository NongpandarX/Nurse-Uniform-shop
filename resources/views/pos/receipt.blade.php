<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ใบเสร็จรับเงิน — {{ $order->order_no }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-100 py-6 px-3 flex justify-center items-start print:bg-white print:p-0">
    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-sm p-6 print:border-0 print:shadow-none print:rounded-none print:max-w-full">
        <div class="text-center border-b border-dashed border-slate-300 pb-4 mb-4">
            <img src="{{ asset('images/logo.png') }}" alt="ร้านชุดพยาบาล มินลดา" class="w-12 h-12 object-contain mx-auto mb-2 rounded-lg border border-slate-200 p-1">
            <h1 class="text-lg font-bold text-slate-900">ร้านชุดพยาบาล มินลดา</h1>
            <p class="text-xs text-slate-500 mt-0.5">สาขา{{ $order->branch?->name }} ({{ $order->branch?->code }})</p>
            <p class="text-xs text-slate-500">โทร. {{ $order->branch?->phone ?? '065-840-1328' }}</p>
            <span class="inline-block mt-2.5 badge-info">ใบเสร็จรับเงิน / ใบกำกับภาษีอย่างย่อ</span>
        </div>

        <div class="space-y-1.5 text-xs text-slate-600 mb-4">
            <div class="flex justify-between gap-2">
                <span>เลขที่บิล</span>
                <strong class="text-slate-900 num">{{ $order->order_no }}</strong>
            </div>
            <div class="flex justify-between gap-2">
                <span>วันที่-เวลา</span>
                <span class="text-slate-800 num">{{ $order->paid_at ? $order->paid_at->format('d/m/Y H:i:s') : $order->created_at->format('d/m/Y H:i:s') }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span>พนักงานขาย</span>
                <span class="text-slate-800">{{ $order->user?->name }} ({{ $order->user?->employee_code }})</span>
            </div>
            <div class="flex justify-between gap-2">
                <span>สถานะการชำระ</span>
                <span class="font-semibold text-emerald-700">ชำระเงินแล้ว (PromptPay QR)</span>
            </div>
        </div>

        <table class="w-full text-xs border-collapse my-4">
            <thead>
                <tr class="border-y border-slate-200 text-slate-500">
                    <th class="py-2 text-left font-semibold">รายการ</th>
                    <th class="py-2 text-center font-semibold w-10">จน.</th>
                    <th class="py-2 text-right font-semibold w-16">ราคา</th>
                    <th class="py-2 text-right font-semibold w-20">รวม</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-dashed divide-slate-200">
                @foreach($order->items as $item)
                    <tr>
                        <td class="py-2 pr-2">
                            <div class="font-semibold text-slate-900">{{ $item->product_name ?? $item->variant?->product?->name }}</div>
                            <div class="text-[11px] text-slate-500">ไซส์ {{ $item->variant?->size?->value ?? ($item->variant?->option ?? '-') }}</div>
                        </td>
                        <td class="py-2 text-center num">{{ $item->qty }}</td>
                        <td class="py-2 text-right num">{{ number_format($item->unit_price, 2) }}</td>
                        <td class="py-2 text-right font-semibold text-slate-900 num">{{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="border-t-2 border-slate-900 pt-3 space-y-1.5">
            <div class="flex justify-between text-xs text-slate-500">
                <span>จำนวนชิ้นรวม</span>
                <strong class="text-slate-900 num">{{ $order->total_items }} ชิ้น</strong>
            </div>
            <div class="flex justify-between items-baseline text-lg font-bold text-emerald-700">
                <span>ยอดสุทธิ</span>
                <span class="num">{{ number_format($order->total_amount, 2) }} บาท</span>
            </div>
        </div>

        <p class="text-center text-[11px] text-slate-400 border-t border-dashed border-slate-200 pt-3 mt-5 leading-relaxed">
            ขอบคุณที่ไว้วางใจ ร้านชุดพยาบาล มินลดา<br>
            ชุดพยาบาลคุณภาพ สวมใส่สบาย ภูมิฐาน
        </p>

        <div class="mt-5 space-y-2 print:hidden">
            <button type="button" onclick="window.print()" class="btn-primary w-full">พิมพ์ใบเสร็จ</button>
            <a href="{{ route('pos.index') }}" class="btn-secondary w-full">กลับไปหน้าขายหน้าร้าน (POS)</a>
        </div>
    </div>
</body>
</html>
