<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายงานการนับสต็อก — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.35rem; background: #0284c7; color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.875rem; font-weight: 500; border: none; cursor: pointer; }
        .btn:hover { background: #0369a1; }
        .btn-sm { padding: 0.3rem 0.6rem; font-size: 0.8rem; border-radius: 0.25rem; }
        .btn-gray { background: #e2e8f0; color: #334155; }
        .btn-gray:hover { background: #cbd5e1; }
        .filter-bar { background: white; padding: 1rem 1.25rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; gap: 0.35rem; }
        .filter-group label { font-size: 0.8125rem; font-weight: 600; color: #475569; }
        .filter-group select { padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; font-size: 0.875rem; background: white; }
        .table-container { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 2rem; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        th, td { padding: 0.75rem; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; }
        .badge { display: inline-block; padding: 0.2rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-blue { background: #e0f2fe; color: #0284c7; }
        .badge-amber { background: #fef3c7; color: #b45309; }
        .badge-red { background: #fee2e2; color: #dc2626; }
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
                <h1 style="font-size: 1.75rem; font-weight: 700;">📋 รายงานการนับสต็อก (Stock Count Reports)</h1>
                <p style="color: #64748b; font-size: 0.875rem;">ประวัติผลการนับสต็อกประจำวันของแต่ละสาขา ตรวจสอบยอดดิฟก่อนปิดร้าน (§5.4)</p>
            </div>
            <div>
                <a href="{{ route('admin.stock.index') }}" class="btn btn-gray">📦 ดูสต็อกปัจจุบัน</a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.stock-counts.index') }}" class="filter-bar">
            <div class="filter-group">
                <label for="branch_id">เลือกสาขา:</label>
                <select name="branch_id" id="branch_id">
                    <option value="">ทุกสาขา</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ request('branch_id') == $b->id ? 'selected' : '' }}>
                            {{ $b->name }} ({{ $b->code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn">🔍 กรองข้อมูล</button>
            @if(request('branch_id'))
                <a href="{{ route('admin.stock-counts.index') }}" class="btn btn-gray">ล้างตัวกรอง</a>
            @endif
        </form>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>วันที่นับ</th>
                        <th>สาขา</th>
                        <th>รอบที่</th>
                        <th>ผู้ส่งรายงาน</th>
                        <th>เวลาที่ส่ง</th>
                        <th>สถานะ</th>
                        <th style="text-align: right;">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stockCounts as $sc)
                        <tr>
                            <td style="font-weight: 600;">
                                {{ $sc->count_date ? \Carbon\Carbon::parse($sc->count_date)->format('d/m/Y') : '-' }}
                            </td>
                            <td>
                                <span class="badge badge-blue">{{ $sc->branch?->name }}</span>
                            </td>
                            <td>รอบที่ {{ $sc->revision ?? 1 }}</td>
                            <td>{{ $sc->submittedBy?->name ?? ($sc->startedBy?->name ?? '-') }}</td>
                            <td style="color: #64748b;">
                                {{ $sc->submitted_at ? $sc->submitted_at->format('H:i:s น.') : '-' }}
                            </td>
                            <td>
                                @if($sc->status === 'submitted' || $sc->status === 'completed')
                                    <span class="badge badge-green">ส่งเรียบร้อย</span>
                                @elseif($sc->status === 'in_progress')
                                    <span class="badge badge-amber">กำลังนับ</span>
                                @else
                                    <span class="badge badge-blue">{{ $sc->status }}</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('admin.stock-counts.show', $sc->id) }}" class="btn btn-sm btn-gray">
                                    🔍 ดูรายละเอียด
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                ไม่พบรายการรายงานการนับสต็อกตามเงื่อนไขที่เลือก
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if($stockCounts->hasPages())
                <div style="margin-top: 1.5rem;">
                    {{ $stockCounts->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
</body>
</html>
