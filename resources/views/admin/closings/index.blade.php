<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายการแจ้งปิดร้านประจำวัน — ร้านชุดพยาบาล มินลดา</title>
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
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .card { background: white; padding: 1.25rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; }
        .card-num { font-size: 1.75rem; font-weight: 700; color: #0284c7; margin-top: 0.25rem; }
        .filter-bar { background: white; padding: 1rem 1.25rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; gap: 0.35rem; }
        .filter-group label { font-size: 0.8125rem; font-weight: 600; color: #475569; }
        .filter-group select, .filter-group input { padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; font-size: 0.875rem; background: white; }
        .btn { padding: 0.5rem 1rem; border-radius: 0.375rem; font-size: 0.875rem; font-weight: 600; text-decoration: none; cursor: pointer; border: none; display: inline-flex; align-items: center; gap: 0.35rem; }
        .btn-primary { background: #0284c7; color: white; }
        .btn-primary:hover { background: #0369a1; }
        .table-container { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 1.25rem; margin-bottom: 1.5rem; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        th, td { padding: 0.75rem; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; }
        .badge { display: inline-block; padding: 0.25rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-amber { background: #fef3c7; color: #b45309; }
        .badge-blue { background: #e0f2fe; color: #0369a1; }
        .badge-red { background: #fee2e2; color: #b91c1c; }
        .alert-box { padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem; background: #fffbeb; border: 1px solid #fef3c7; color: #92400e; font-size: 0.875rem; }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'closings'])

    <div class="main">
        <div class="header">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 700;">🚪 รายการแจ้งปิดร้านประจำวัน (Daily Closing)</h1>
                <p style="color: #64748b; font-size: 0.875rem; margin-top: 0.25rem;">ตรวจสอบการแจ้งปิดร้าน การส่งนับสต็อก และเช็คลิสต์ประจำวันของแต่ละสาขา (§5.5)</p>
            </div>
        </div>

        @if($pendingBranches->isNotEmpty())
            <div class="alert-box">
                <strong>⚠️ สาขาที่ยังไม่ได้แจ้งปิดร้านในวันที่ {{ $date }}:</strong>
                <span style="margin-left: 0.5rem;">
                    @foreach($pendingBranches as $pb)
                        <span class="badge badge-amber" style="margin-right: 0.35rem;">{{ $pb->name }} (ปิด {{ $pb->close_time }})</span>
                    @endforeach
                </span>
            </div>
        @endif

        <div class="grid">
            <div class="card">
                <div style="font-size: 0.875rem; color: #64748b; font-weight: 600;">ปิดร้านแล้ว (วันที่เลือก)</div>
                <div class="card-num" style="color: #16a34a;">{{ $closings->total() }} สาขา</div>
            </div>
            <div class="card">
                <div style="font-size: 0.875rem; color: #64748b; font-weight: 600;">ยังไม่แจ้งปิดร้าน</div>
                <div class="card-num" style="color: #d97706;">{{ $pendingBranches->count() }} สาขา</div>
            </div>
            <div class="card">
                <div style="font-size: 0.875rem; color: #64748b; font-weight: 600;">สาขาทั้งหมดที่เปิดทำการ</div>
                <div class="card-num" style="color: #0284c7;">{{ $branches->count() }} สาขา</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('admin.closings.index') }}" class="filter-bar">
            <div class="filter-group">
                <label for="date">วันที่ปิดร้าน</label>
                <input type="date" id="date" name="date" value="{{ $date }}">
            </div>
            <div class="filter-group">
                <label for="branch_id">กรองตามสาขา</label>
                <select id="branch_id" name="branch_id">
                    <option value="">-- ทุกสาขา --</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string)$branchId === (string)$b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">ค้นหา / กรอง</button>
            <a href="{{ route('admin.closings.index') }}" class="btn" style="background: #e2e8f0; color: #334155;">ล้างตัวกรอง</a>
        </form>

        <!-- Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>วันที่</th>
                        <th>สาขา</th>
                        <th>เวลาปิดร้าน</th>
                        <th>ผู้แจ้งปิด</th>
                        <th>นับสต็อก</th>
                        <th>เช็คลิสต์ปิดร้าน</th>
                        <th>พนักงานเข้างาน</th>
                        <th>ของใกล้หมด</th>
                        <th>หมายเหตุ</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($closings as $c)
                        <tr>
                            <td style="font-weight: 600;">{{ $c->closing_date->format('Y-m-d') }}</td>
                            <td><span class="badge badge-blue">{{ $c->branch?->name }}</span></td>
                            <td>{{ $c->closed_at ? $c->closed_at->format('H:i:s น.') : '-' }}</td>
                            <td>{{ $c->closedBy?->name ?? '-' }} ({{ $c->closedBy?->employee_code ?? '-' }})</td>
                            <td>
                                @if($c->stockCount)
                                    <span class="badge badge-green">✓ รอบที่ #{{ $c->stockCount->id }}</span>
                                @else
                                    <span class="badge badge-amber">-</span>
                                @endif
                            </td>
                            <td>
                                @if($c->closingSubmission)
                                    <span class="badge badge-green">✓ ส่งแล้ว ({{ $c->closingSubmission->status }})</span>
                                @else
                                    <span class="badge badge-amber">-</span>
                                @endif
                            </td>
                            <td>{{ $c->staff_present }} คน</td>
                            <td>
                                @if($c->low_stock_count > 0)
                                    <span class="badge badge-red">{{ $c->low_stock_count }} รายการ</span>
                                @else
                                    <span class="badge badge-green">0 รายการ</span>
                                @endif
                            </td>
                            <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                {{ $c->note ?: '-' }}
                            </td>
                            <td>
                                <a href="{{ route('admin.closings.show', $c->id) }}" class="btn" style="background: #f1f5f9; color: #0284c7; padding: 0.35rem 0.75rem;">
                                    ดูรายละเอียด
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 2rem; color: #94a3b8;">
                                ไม่พบรายการแจ้งปิดร้านตามเงื่อนไขที่เลือก
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div style="margin-top: 1rem;">
                {{ $closings->links() }}
            </div>
        </div>
    </div>
</body>
</html>

