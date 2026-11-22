<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสต็อกสินค้า — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: #0f172a; color: #f8fafc; padding: 1.5rem; display: flex; flex-direction: column; }
        .sidebar h2 { font-size: 1.125rem; font-weight: 700; color: #38bdf8; margin-bottom: 2rem; }
        .sidebar a { color: #94a3b8; text-decoration: none; padding: 0.625rem 0.75rem; border-radius: 0.375rem; display: block; margin-bottom: 0.375rem; font-size: 0.9375rem; }
        .sidebar a.active, .sidebar a:hover { background: #1e293b; color: white; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; margin-bottom: 2rem; }
        .card { background: white; padding: 1.5rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; }
        .btn-logout { background: none; border: none; color: #ef4444; cursor: pointer; padding: 0.5rem 0; font-size: 0.875rem; }
        .btn { display: inline-block; background: #0284c7; color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.875rem; font-weight: 500; }
        .btn:hover { background: #0369a1; }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'stock'])

    <div class="main">
        <div class="header">
            <div>
                <h1 style="font-size: 1.75rem; font-weight: 700;">เลือกสาขาเพื่อดูตารางสต็อก</h1>
                <p style="color: #64748b; font-size: 0.875rem;">ดูตารางเมทริกซ์สินค้า × ไซส์ และตรวจสถานะของใกล้หมดของแต่ละสาขา</p>
            </div>
            <div>
                <a href="{{ route('admin.stock.movements') }}" class="btn" style="background: #475569;">📜 ดูประวัติการเคลื่อนไหวสต็อก (Ledger)</a>
            </div>
        </div>

        <div class="grid">
            @foreach($branches as $branch)
                @php
                    $lowCount = \App\Models\StockLevel::withoutGlobalScopes()
                        ->where('branch_id', $branch->id)
                        ->whereColumn('qty', '<=', 'min_qty')
                        ->count();
                @endphp
                <div class="card">
                    <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">{{ $branch->name }}</h3>
                    <p style="color: #64748b; font-size: 0.875rem; margin-bottom: 1rem;">รหัสสาขา: {{ $branch->code }} | เวลาทำการ: {{ $branch->open_time }} - {{ $branch->close_time }}</p>
                    <div style="margin-bottom: 1.25rem;">
                        @if($lowCount > 0)
                            <span style="background: #fee2e2; color: #dc2626; padding: 0.25rem 0.625rem; border-radius: 9999px; font-size: 0.8125rem; font-weight: 600;">
                                ⚠️ ใกล้หมด/หมด: {{ $lowCount }} รายการ
                            </span>
                        @else
                            <span style="background: #dcfce7; color: #16a34a; padding: 0.25rem 0.625rem; border-radius: 9999px; font-size: 0.8125rem; font-weight: 600;">
                                ✅ สต็อกปกติทุกรายการ
                            </span>
                        @endif
                    </div>
                    <a href="{{ route('admin.stock.show', $branch->id) }}" class="btn">ดูตารางสต็อกสาขานี้ →</a>
                </div>
            @endforeach
        </div>
    </div>
</body>
</html>

