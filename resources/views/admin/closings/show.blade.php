<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดการปิดร้าน — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: #0f172a; color: #f8fafc; padding: 1.5rem; display: flex; flex-direction: column; flex-shrink: 0; }
        .sidebar h2 { font-size: 1.125rem; font-weight: 700; color: #38bdf8; margin-bottom: 2rem; }
        .sidebar a { color: #94a3b8; text-decoration: none; padding: 0.625rem 0.75rem; border-radius: 0.375rem; display: block; margin-bottom: 0.375rem; font-size: 0.9375rem; }
        .sidebar a.active, .sidebar a:hover { background: #1e293b; color: white; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .btn-logout { background: none; border: none; color: #ef4444; cursor: pointer; padding: 0.5rem 0; font-size: 0.875rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .card { background: white; padding: 1.25rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; }
        .card-num { font-size: 1.75rem; font-weight: 700; color: #0284c7; margin-top: 0.25rem; }
        .section-box { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 1.5rem; }
        .section-title { font-size: 1.125rem; font-weight: 700; margin-bottom: 1rem; color: #0f172a; display: flex; align-items: center; gap: 0.5rem; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        th, td { padding: 0.75rem; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; }
        .badge { display: inline-block; padding: 0.25rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-amber { background: #fef3c7; color: #b45309; }
        .badge-blue { background: #e0f2fe; color: #0369a1; }
        .badge-red { background: #fee2e2; color: #b91c1c; }
        .btn { padding: 0.5rem 1rem; border-radius: 0.375rem; font-size: 0.875rem; font-weight: 600; text-decoration: none; cursor: pointer; border: none; display: inline-flex; align-items: center; gap: 0.35rem; }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'closings'])

    <div class="main">
        <div class="header">
            <div>
                <a href="{{ route('admin.closings.index') }}" class="btn" style="background: #e2e8f0; color: #334155; margin-bottom: 0.5rem;">← กลับไปหน้ารายการปิดร้าน</a>
                <h1 style="font-size: 1.5rem; font-weight: 700;">🚪 รายละเอียดการปิดร้าน — สาขา {{ $closing->branch?->name }}</h1>
                <p style="color: #64748b; font-size: 0.875rem; margin-top: 0.25rem;">ประจำวันที่ {{ $closing->closing_date->format('Y-m-d') }} | ปิดเมื่อ {{ $closing->closed_at ? $closing->closed_at->format('H:i:s น.') : '-' }}</p>
            </div>
        </div>

        <div class="grid">
            <div class="card">
                <div style="font-size: 0.875rem; color: #64748b; font-weight: 600;">ผู้แจ้งปิดร้าน</div>
                <div style="font-size: 1.125rem; font-weight: 700; margin-top: 0.25rem; color: #0f172a;">
                    {{ $closing->closedBy?->name ?? 'ไม่ระบุ' }}
                </div>
                <div style="font-size: 0.8125rem; color: #64748b;">รหัสพนักงาน: {{ $closing->closedBy?->employee_code ?? '-' }}</div>
            </div>
            <div class="card">
                <div style="font-size: 0.875rem; color: #64748b; font-weight: 600;">พนักงานที่เข้างานวันนี้</div>
                <div class="card-num" style="color: #0284c7;">{{ $closing->staff_present }} คน</div>
            </div>
            <div class="card">
                <div style="font-size: 0.875rem; color: #64748b; font-weight: 600;">สินค้าใกล้หมด/หมดสต็อก</div>
                <div class="card-num" style="color: {{ $closing->low_stock_count > 0 ? '#dc2626' : '#16a34a' }};">
                    {{ $closing->low_stock_count }} รายการ
                </div>
            </div>
        </div>

        @if($closing->note)
            <div class="section-box" style="background: #f0fdf4; border-color: #bbf7d0;">
                <h2 class="section-title" style="color: #166534; font-size: 1rem;">📝 หมายเหตุการปิดร้าน</h2>
                <p style="font-size: 0.9375rem; color: #14532d;">{{ $closing->note }}</p>
            </div>
        @endif

        <!-- Stock Count Summary -->
        <div class="section-box">
            <h2 class="section-title">
                📋 การนับสต็อกประจำวัน
                @if($closing->stockCount)
                    <span class="badge badge-green">✓ รอบที่ #{{ $closing->stockCount->id }} (ส่งแล้ว)</span>
                @else
                    <span class="badge badge-amber">ไม่มีข้อมูล</span>
                @endif
            </h2>
            @if($closing->stockCount && $closing->stockCount->items)
                <p style="font-size: 0.875rem; color: #64748b; margin-bottom: 1rem;">
                    ส่งเมื่อ: {{ $closing->stockCount->submitted_at ? $closing->stockCount->submitted_at->format('Y-m-d H:i') : '-' }}
                    | รวมรายการที่นับ: {{ $closing->stockCount->items->count() }} รายการ
                </p>
                <table>
                    <thead>
                        <tr>
                            <th>สินค้า</th>
                            <th>ไซส์/ตัวเลือก</th>
                            <th>ยอดก่อนนับ</th>
                            <th>ยอดที่นับได้</th>
                            <th>ส่วนต่าง</th>
                            <th>ผู้ตรวจนับ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($closing->stockCount->items->take(10) as $item)
                            <tr>
                                <td>{{ $item->variant?->product?->name }}</td>
                                <td>{{ $item->variant?->size?->value ?? $item->variant?->option ?? '-' }}</td>
                                <td>{{ $item->prev_qty }}</td>
                                <td style="font-weight: 700;">{{ $item->counted_qty }}</td>
                                <td>
                                    @if($item->diff == 0)
                                        <span class="badge badge-green">0</span>
                                    @elseif($item->diff > 0)
                                        <span class="badge badge-blue">+{{ $item->diff }}</span>
                                    @else
                                        <span class="badge badge-red">{{ $item->diff }}</span>
                                    @endif
                                </td>
                                <td>{{ $item->countedBy?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if($closing->stockCount->items->count() > 10)
                    <p style="font-size: 0.8125rem; color: #94a3b8; margin-top: 0.5rem; text-align: center;">(แสดงตัวอย่าง 10 รายการแรก จากทั้งหมด {{ $closing->stockCount->items->count() }} รายการ)</p>
                @endif
            @else
                <p style="color: #94a3b8; font-size: 0.875rem;">ไม่มีข้อมูลการนับสต็อกสำหรับรอบนี้</p>
            @endif
        </div>

        <!-- Closing Checklist Summary -->
        <div class="section-box">
            <h2 class="section-title">
                📝 เช็คลิสต์ปิดร้าน
                @if($closing->closingSubmission)
                    <span class="badge badge-green">✓ สถานะ: {{ $closing->closingSubmission->status }}</span>
                @else
                    <span class="badge badge-amber">ไม่มีข้อมูล</span>
                @endif
            </h2>
            @if($closing->closingSubmission && $closing->closingSubmission->items)
                <table>
                    <thead>
                        <tr>
                            <th>ข้อกำหนด</th>
                            <th>ผลตรวจ</th>
                            <th>รูปภาพหลักฐาน</th>
                            <th>หมายเหตุ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($closing->closingSubmission->items as $item)
                            <tr>
                                <td>{{ $item->templateItem?->label ?? '-' }}</td>
                                <td>
                                    @if($item->is_ok)
                                        <span class="badge badge-green">✓ เรียบร้อย</span>
                                    @else
                                        <span class="badge badge-red">✗ ไม่เรียบร้อย</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-blue">{{ $item->photos->count() }} รูป</span>
                                </td>
                                <td>{{ $item->note ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p style="color: #94a3b8; font-size: 0.875rem;">ไม่มีข้อมูลเช็คลิสต์ปิดร้าน</p>
            @endif
        </div>
    </div>
</body>
</html>

