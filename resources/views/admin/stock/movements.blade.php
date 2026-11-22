<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติการเคลื่อนไหวสต็อก (Ledger) — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: #0f172a; color: #f8fafc; padding: 1.5rem; display: flex; flex-direction: column; }
        .sidebar h2 { font-size: 1.125rem; font-weight: 700; color: #38bdf8; margin-bottom: 2rem; }
        .sidebar a { color: #94a3b8; text-decoration: none; padding: 0.625rem 0.75rem; border-radius: 0.375rem; display: block; margin-bottom: 0.375rem; font-size: 0.9375rem; }
        .sidebar a.active, .sidebar a:hover { background: #1e293b; color: white; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .table-container { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 2rem; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        th, td { padding: 0.75rem; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; }
        .btn-logout { background: none; border: none; color: #ef4444; cursor: pointer; padding: 0.5rem 0; font-size: 0.875rem; }
        .btn { display: inline-block; background: #0284c7; color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.875rem; font-weight: 500; }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'stock'])

    <div class="main">
        <div class="header">
            <div>
                <a href="{{ route('admin.stock.index') }}" style="color: #64748b; text-decoration: none; font-size: 0.875rem;">← ย้อนกลับไปหน้าสต็อก</a>
                <h1 style="font-size: 1.75rem; font-weight: 700; margin-top: 0.25rem;">ประวัติการเคลื่อนไหวสต็อก (Stock Ledger)</h1>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>เวลา</th>
                        <th>สาขา</th>
                        <th>สินค้า / ไซส์</th>
                        <th>เหตุผล</th>
                        <th>ก่อนหน้า</th>
                        <th>เปลี่ยนแปลง</th>
                        <th>คงเหลือหลังเปลี่ยน</th>
                        <th>ผู้ดำเนินการ</th>
                        <th>หมายเหตุ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $m)
                        <tr>
                            <td style="white-space: nowrap; color: #64748b;">{{ $m->created_at ? $m->created_at->format('d/m/Y H:i:s') : '-' }}</td>
                            <td>{{ $m->branch?->name }}</td>
                            <td style="font-weight: 500;">{{ $m->variant?->full_name }}</td>
                            <td><code>{{ $m->reason->value ?? $m->reason }}</code></td>
                            <td>{{ $m->qty_before }}</td>
                            <td style="font-weight: 700; color: {{ $m->qty_change >= 0 ? '#10b981' : '#ef4444' }};">
                                {{ $m->qty_change > 0 ? "+{$m->qty_change}" : $m->qty_change }}
                            </td>
                            <td style="font-weight: 700;">{{ $m->qty_after }}</td>
                            <td>{{ $m->user?->name ?? 'ระบบ' }}</td>
                            <td style="color: #64748b;">{{ $m->note ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; color: #94a3b8; padding: 2rem;">ไม่มีประวัติการเคลื่อนไหวสต็อก</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div style="margin-top: 1.5rem;">
                {{ $movements->links() }}
            </div>
        </div>
    </div>
</body>
</html>

