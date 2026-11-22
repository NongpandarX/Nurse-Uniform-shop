<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติรายการขาย (Orders) — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.35rem; background: #0284c7; color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.875rem; font-weight: 500; border: none; cursor: pointer; }
        .btn:hover { background: #0369a1; }
        .btn-sm { padding: 0.3rem 0.6rem; font-size: 0.8rem; border-radius: 0.25rem; }
        .btn-gray { background: #e2e8f0; color: #334155; }
        .btn-gray:hover { background: #cbd5e1; }
        .filter-bar { background: white; padding: 1rem 1.25rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; gap: 0.35rem; }
        .filter-group label { font-size: 0.8125rem; font-weight: 600; color: #475569; }
        .filter-group select, .filter-group input { padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; font-size: 0.875rem; background: white; }
        .table-container { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 1.5rem; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        th, td { padding: 0.75rem; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; }
        .badge { display: inline-block; padding: 0.2rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-blue { background: #e0f2fe; color: #0284c7; }
        .badge-red { background: #fee2e2; color: #dc2626; }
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
                <a href="{{ route('admin.sales.index') }}" class="btn btn-gray" style="margin-bottom: 0.5rem;">← กลับไปหน้าสรุปยอดขาย</a>
                <h1 style="font-size: 1.75rem; font-weight: 700;">🧾 ประวัติรายการบิลขาย (Order History)</h1>
                <p style="color: #64748b; font-size: 0.875rem;">รายการบิลขายหน้าร้าน POS ของทั้ง 4 สาขา (§5.8)</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.sales.orders') }}" class="filter-bar">
            <div class="filter-group">
                <label for="branch_id">สาขา:</label>
                <select name="branch_id" id="branch_id">
                    <option value="">ทุกสาขา</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $branchId == $b->id ? 'selected' : '' }}>
                            {{ $b->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="filter-group">
                <label for="date">วันที่:</label>
                <input type="date" name="date" id="date" value="{{ $date }}">
            </div>
            <div class="filter-group">
                <label for="search">ค้นหาเลขบิล:</label>
                <input type="text" name="search" id="search" placeholder="เช่น ORD-202611..." value="{{ $search }}">
            </div>
            <button type="submit" class="btn">🔍 ค้นหา</button>
            <a href="{{ route('admin.sales.orders') }}" class="btn btn-gray">ล้างตัวกรอง</a>
        </form>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>เลขที่บิล (Order No.)</th>
                        <th>สาขา</th>
                        <th>พนักงานขาย</th>
                        <th>วันที่ / เวลา</th>
                        <th style="text-align: right;">ยอดรวม (บาท)</th>
                        <th>การชำระเงิน</th>
                        <th>สถานะ</th>
                        <th style="text-align: right;">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $ord)
                        <tr>
                            <td style="font-weight: 700; color: #0284c7;">{{ $ord->order_number }}</td>
                            <td><span class="badge badge-blue">{{ $ord->branch?->name }}</span></td>
                            <td>{{ $ord->cashier?->name ?? '-' }}</td>
                            <td style="color: #64748b;">
                                {{ $ord->paid_at ? $ord->paid_at->format('d/m/Y H:i:s น.') : ($ord->created_at ? $ord->created_at->format('d/m/Y H:i:s น.') : '-') }}
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #059669;">
                                ฿{{ number_format($ord->total_amount, 2) }}
                            </td>
                            <td>
                                <span class="badge" style="background: #f1f5f9; color: #334155;">
                                    {{ $ord->payment_method === 'qr_scan' ? '📱 สแกน QR' : '💵 เงินสด' }}
                                </span>
                            </td>
                            <td>
                                @if($ord->status === 'paid')
                                    <span class="badge badge-green">ชำระแล้ว</span>
                                @elseif($ord->status === 'cancelled')
                                    <span class="badge badge-red">ยกเลิกแล้ว</span>
                                @else
                                    <span class="badge badge-blue">{{ $ord->status }}</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('admin.sales.show', $ord->id) }}" class="btn btn-sm btn-gray">
                                    🔍 ดูบิล
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                ไม่พบรายการบิลขายตามเงื่อนไขที่เลือก
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if($orders->hasPages())
                <div style="margin-top: 1.5rem;">
                    {{ $orders->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
</body>
</html>
