<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดบิลขาย — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.35rem; background: #0284c7; color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.875rem; font-weight: 500; border: none; cursor: pointer; }
        .btn:hover { background: #0369a1; }
        .btn-gray { background: #e2e8f0; color: #334155; }
        .btn-gray:hover { background: #cbd5e1; }
        .card { background: white; padding: 1.5rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; margin-bottom: 1.5rem; }
        .table-container { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 1.5rem; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        th, td { padding: 0.75rem; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; }
        .badge { display: inline-block; padding: 0.2rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-blue { background: #e0f2fe; color: #0284c7; }
        .badge-red { background: #fee2e2; color: #dc2626; }
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        .info-item { display: flex; flex-direction: column; gap: 0.25rem; }
        .info-label { font-size: 0.8125rem; color: #64748b; }
        .info-value { font-size: 1rem; font-weight: 600; color: #0f172a; }
        @media (max-width: 768px) {
            body { display: block; }
            .main { padding: 1.1rem; }
            .header { flex-direction: column; align-items: flex-start; gap: 0.75rem; }
        }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'sales'])

    <div class="main">
        <div class="header">
            <div>
                <a href="{{ route('admin.sales.orders') }}" class="btn btn-gray" style="margin-bottom: 0.5rem;">← ย้อนกลับไปประวัติบิลขาย</a>
                <h1 style="font-size: 1.75rem; font-weight: 700;">🧾 รายละเอียดบิลขาย #{{ $order->order_number }}</h1>
                <p style="color: #64748b; font-size: 0.875rem;">สาขา: {{ $order->branch?->name }} | วันที่: {{ $order->paid_at ? $order->paid_at->format('d/m/Y H:i:s น.') : '-' }}</p>
            </div>
        </div>

        <div class="card">
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">เลขที่คำสั่งซื้อ</span>
                    <span class="info-value" style="color: #0284c7;">{{ $order->order_number }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">สาขา</span>
                    <span class="info-value">{{ $order->branch?->name }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">พนักงานแคชเชียร์</span>
                    <span class="info-value">{{ $order->cashier?->name ?? '-' }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">วิธีชำระเงิน</span>
                    <span class="info-value">{{ $order->payment_method === 'qr_scan' ? '📱 สแกน QR' : '💵 เงินสด' }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">สถานะบิล</span>
                    <div>
                        @if($order->status === 'paid')
                            <span class="badge badge-green">ชำระเงินแล้ว</span>
                        @elseif($order->status === 'cancelled')
                            <span class="badge badge-red">ยกเลิกแล้ว</span>
                        @else
                            <span class="badge badge-blue">{{ $order->status }}</span>
                        @endif
                    </div>
                </div>
                <div class="info-item">
                    <span class="info-label">ยอดรวมทั้งสิ้น</span>
                    <span class="info-value" style="color: #059669; font-size: 1.25rem;">฿{{ number_format($order->total_amount, 2) }}</span>
                </div>
            </div>
        </div>

        <div class="table-container">
            <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1rem;">รายการสินค้าในบิล</h3>
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>สินค้า / ไซส์</th>
                        <th style="text-align: right;">ราคาต่อหน่วย (บาท)</th>
                        <th style="text-align: right;">จำนวน (ชิ้น)</th>
                        <th style="text-align: right;">ยอดรวม (บาท)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $idx => $item)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td style="font-weight: 500;">
                                {{ $item->product_name }}
                                @if($item->size)
                                    <span class="badge badge-blue">{{ $item->size }}</span>
                                @endif
                            </td>
                            <td style="text-align: right;">฿{{ number_format($item->unit_price, 2) }}</td>
                            <td style="text-align: right; font-weight: 600;">{{ $item->quantity }}</td>
                            <td style="text-align: right; font-weight: 700; color: #059669;">฿{{ number_format($item->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" style="text-align: right; font-size: 1rem;">ยอดรวมสุทธิ:</th>
                        <th style="text-align: right; font-size: 1.15rem; color: #059669;">฿{{ number_format($order->total_amount, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</body>
</html>
