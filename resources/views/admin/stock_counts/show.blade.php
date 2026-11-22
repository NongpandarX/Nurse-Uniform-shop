<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดการนับสต็อก — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.35rem; background: #0284c7; color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.875rem; font-weight: 500; border: none; cursor: pointer; }
        .btn:hover { background: #0369a1; }
        .btn-gray { background: #e2e8f0; color: #334155; }
        .btn-gray:hover { background: #cbd5e1; }
        .card { background: white; padding: 1.5rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; margin-bottom: 1.5rem; }
        .table-container { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 2rem; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        th, td { padding: 0.75rem; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; }
        .badge { display: inline-block; padding: 0.2rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-blue { background: #e0f2fe; color: #0284c7; }
        .badge-amber { background: #fef3c7; color: #b45309; }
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
    @include('admin.partials.sidebar', ['active' => 'stock-counts'])

    <div class="main">
        <div class="header">
            <div>
                <a href="{{ route('admin.stock-counts.index') }}" class="btn btn-gray" style="margin-bottom: 0.5rem;">← ย้อนกลับไปรายงานนับสต็อก</a>
                <h1 style="font-size: 1.75rem; font-weight: 700;">📋 รายละเอียดการนับสต็อก — สาขา {{ $stockCount->branch?->name }}</h1>
                <p style="color: #64748b; font-size: 0.875rem;">วันที่นับ: {{ $stockCount->count_date ? \Carbon\Carbon::parse($stockCount->count_date)->format('d/m/Y') : '-' }} | รอบที่ {{ $stockCount->revision ?? 1 }}</p>
            </div>
        </div>

        <div class="card">
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">สาขา</span>
                    <span class="info-value">{{ $stockCount->branch?->name }} ({{ $stockCount->branch?->code }})</span>
                </div>
                <div class="info-item">
                    <span class="info-label">ผู้ส่งผลการนับ</span>
                    <span class="info-value">{{ $stockCount->submittedBy?->name ?? '-' }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">เวลาที่ส่ง</span>
                    <span class="info-value">{{ $stockCount->submitted_at ? $stockCount->submitted_at->format('d/m/Y H:i:s น.') : '-' }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">สถานะ</span>
                    <div><span class="badge badge-green">ส่งเรียบร้อยแล้ว</span></div>
                </div>
            </div>
            @if($stockCount->note)
                <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px dashed #e2e8f0; font-size: 0.875rem; color: #475569;">
                    <strong>หมายเหตุจากพนักงาน:</strong> {{ $stockCount->note }}
                </div>
            @endif
        </div>

        <div class="table-container">
            <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1rem;">รายการสินค้าที่นับ</h3>
            <table>
                <thead>
                    <tr>
                        <th>สินค้า / ไซส์</th>
                        <th style="text-align: right;">จำนวนในระบบ (System)</th>
                        <th style="text-align: right;">จำนวนที่นับได้ (Physical)</th>
                        <th style="text-align: right;">ผลต่าง (Diff)</th>
                        <th>หมายเหตุรายการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stockCount->items as $item)
                        @php
                            $diff = ($item->physical_qty ?? 0) - ($item->system_qty ?? 0);
                        @endphp
                        <tr>
                            <td style="font-weight: 500;">
                                {{ $item->variant?->product?->name ?? 'สินค้า' }}
                                <span class="badge badge-blue">
                                    {{ $item->variant?->size?->value ?? (string)($item->variant?->size ?? '-') }}
                                </span>
                            </td>
                            <td style="text-align: right; font-weight: 600;">{{ $item->system_qty ?? 0 }}</td>
                            <td style="text-align: right; font-weight: 700; color: #0284c7;">{{ $item->physical_qty ?? 0 }}</td>
                            <td style="text-align: right; font-weight: 700; color: {{ $diff === 0 ? '#10b981' : ($diff < 0 ? '#dc2626' : '#d97706') }};">
                                {{ $diff > 0 ? '+' . $diff : $diff }}
                            </td>
                            <td style="color: #64748b;">{{ $item->note ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                ไม่มีรายการสินค้านับในรอบนี้
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
