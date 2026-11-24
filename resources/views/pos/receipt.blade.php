<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ใบเสร็จรับเงิน — {{ $order->order_no }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f1f5f9; padding: 1.5rem; display: flex; justify-content: center; min-height: 100vh; }
        .receipt-card {
            background: white; width: 100%; max-width: 400px; padding: 1.5rem; border-radius: 0.75rem;
            border: 1px solid #cbd5e1; box-shadow: 0 4px 6px rgba(0,0,0,0.05); font-size: 0.875rem;
        }
        .header { text-align: center; border-bottom: 1px dashed #cbd5e1; padding-bottom: 1rem; margin-bottom: 1rem; }
        .shop-name { font-size: 1.25rem; font-weight: 700; color: #0f172a; }
        .sub { font-size: 0.8rem; color: #64748b; margin-top: 0.2rem; }
        .meta-row { display: flex; justify-content: space-between; margin-bottom: 0.35rem; font-size: 0.825rem; }
        .table { width: 100%; border-collapse: collapse; margin: 1rem 0; font-size: 0.85rem; }
        .table th { border-bottom: 1px solid #cbd5e1; padding: 0.4rem 0; text-align: left; color: #475569; }
        .table td { padding: 0.5rem 0; border-bottom: 1px dashed #f1f5f9; }
        .total-box { border-top: 1.5px solid #0f172a; padding-top: 0.75rem; margin-top: 0.5rem; }
        .total-row { display: flex; justify-content: space-between; font-size: 1.15rem; font-weight: 800; color: #16a34a; }
        .btn-print {
            width: 100%; margin-top: 1.5rem; background: #0284c7; color: white; border: none;
            padding: 0.75rem; border-radius: 0.375rem; font-size: 0.95rem; font-weight: 600; cursor: pointer;
        }
        .btn-print:hover { background: #0369a1; }
        .btn-back {
            display: block; text-align: center; margin-top: 0.75rem; color: #64748b; text-decoration: none; font-size: 0.825rem;
        }
        @media print {
            body { background: white; padding: 0; }
            .receipt-card { border: none; box-shadow: none; max-width: 100%; padding: 0; }
            .btn-print, .btn-back { display: none; }
        }
    </style>
</head>
<body>
    <div class="receipt-card">
        <div class="header">
            <div class="shop-name">ร้านชุดพยาบาล มินลดา</div>
            <div class="sub">สาขา{{ $order->branch?->name }} ({{ $order->branch?->code }})</div>
            <div class="sub">โทร. {{ $order->branch?->phone ?? '043-xxx-xxx' }}</div>
            <div style="margin-top: 0.5rem; font-weight: 700; color: #0284c7;">ใบเสร็จรับเงิน / ใบกำกับภาษีอย่างย่อ</div>
        </div>

        <div class="meta-row">
            <span style="color: #64748b;">เลขที่บิล:</span>
            <strong>{{ $order->order_no }}</strong>
        </div>
        <div class="meta-row">
            <span style="color: #64748b;">วันที่-เวลา:</span>
            <span>{{ $order->paid_at ? $order->paid_at->format('d/m/Y H:i:s') : $order->created_at->format('d/m/Y H:i:s') }}</span>
        </div>
        <div class="meta-row">
            <span style="color: #64748b;">พนักงานขาย:</span>
            <span>{{ $order->user?->name }} ({{ $order->user?->employee_code }})</span>
        </div>
        <div class="meta-row">
            <span style="color: #64748b;">สถานะ:</span>
            <span style="color: #16a34a; font-weight: 700;">ชำระเงินแล้ว (Paid)</span>
        </div>

        <table class="table">
            <thead>
                <tr>
                    <th>รายการ</th>
                    <th style="text-align: center; width: 40px;">จน.</th>
                    <th style="text-align: right; width: 70px;">ราคา</th>
                    <th style="text-align: right; width: 80px;">รวม</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>
                            <div style="font-weight: 600; color: #0f172a;">{{ $item->variant?->product?->name }}</div>
                            <div style="font-size: 0.75rem; color: #64748b;">
                                ไซส์: {{ $item->variant?->size?->value ?? ($item->variant?->option ?? '-') }}
                            </div>
                        </td>
                        <td style="text-align: center;">{{ $item->qty }}</td>
                        <td style="text-align: right;">{{ number_format($item->unit_price, 2) }}</td>
                        <td style="text-align: right; font-weight: 600;">{{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="total-box">
            <div class="meta-row">
                <span style="color: #64748b;">จำนวนชิ้นรวม:</span>
                <strong>{{ $order->total_items }} ชิ้น</strong>
            </div>
            <div class="total-row">
                <span>ยอดสุทธิ:</span>
                <span>{{ number_format($order->total_amount, 2) }} ฿</span>
            </div>
        </div>

        <div style="text-align: center; margin-top: 1.5rem; font-size: 0.775rem; color: #94a3b8; border-top: 1px dashed #cbd5e1; padding-top: 0.75rem;">
            ขอบคุณที่ไว้วางใจ ร้านชุดพยาบาล มินลดา<br>
            ชุดพยาบาลคุณภาพ สวมใส่สบาย ภูมิฐาน
        </div>

        <button type="button" class="btn-print" onclick="window.print()">
            🖨️ พิมพ์ใบเสร็จ
        </button>
        <a href="{{ route('pos.index') }}" class="btn-back">
            ← กลับไปหน้าขายหน้าร้าน (POS)
        </a>
    </div>
</body>
</html>
