<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสาขา — ร้านชุดพยาบาล มินลดา</title>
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
        .table-container { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 2rem; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        th, td { padding: 0.75rem; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; }
        .badge { display: inline-block; padding: 0.2rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-blue { background: #e0f2fe; color: #0284c7; }
        .badge-amber { background: #fef3c7; color: #b45309; }
        .badge-red { background: #fee2e2; color: #dc2626; }
        .alert-success { background: #dcfce7; color: #166534; padding: 0.875rem 1rem; border-radius: 0.5rem; border: 1px solid #86efac; margin-bottom: 1.5rem; font-size: 0.875rem; }
        @media (max-width: 768px) {
            body { display: block; }
            .main { padding: 1.1rem; }
            .header { flex-direction: column; align-items: flex-start; gap: 0.75rem; }
        }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'branches'])

    <div class="main">
        <div class="header">
            <div>
                <h1 style="font-size: 1.75rem; font-weight: 700;">🏢 จัดการสาขา (Branches)</h1>
                <p style="color: #64748b; font-size: 0.875rem;">ข้อมูลสาขาทั้ง 4 แห่ง พิกัด GPS รัศมี Geofence 50 เมตร และเวลาเปิด-ปิดร้าน (§3)</p>
            </div>
            <div>
                <a href="{{ route('admin.stock.index') }}" class="btn btn-gray">📦 ไปสต็อกรายสาขา</a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert-success">
                ✅ {{ session('success') }}
            </div>
        @endif

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>รหัสสาขา</th>
                        <th>ชื่อสาขา</th>
                        <th>พิกัด GPS หน้าร้าน</th>
                        <th>รัศมี Geofence</th>
                        <th>เวลาทำการ</th>
                        <th>จำนวนพนักงาน</th>
                        <th>สถานะ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($branches as $b)
                        <tr>
                            <td><strong>{{ $b->code }}</strong></td>
                            <td style="font-weight: 600; color: #0f172a;">{{ $b->name }}</td>
                            <td>
                                @if($b->lat && $b->lng)
                                    <span style="font-size: 0.8rem; color: #0369a1; font-family: monospace;">
                                        {{ number_format($b->lat, 6) }}, {{ number_format($b->lng, 6) }}
                                    </span>
                                @else
                                    <span style="color: #94a3b8;">ยังไม่ตั้งพิกัด</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-blue">{{ $b->geofence_radius_m ?? 50 }} เมตร</span>
                            </td>
                            <td style="font-size: 0.85rem;">
                                {{ substr($b->open_time, 0, 5) }} - {{ substr($b->close_time, 0, 5) }} น.
                                <div style="font-size: 0.75rem; color: #64748b;">(ผ่อนปรน {{ $b->grace_minutes ?? 15 }} นาที)</div>
                            </td>
                            <td>
                                <span class="badge" style="background: #f1f5f9; color: #334155;">
                                    👥 {{ $b->users_count ?? 0 }} คน
                                </span>
                            </td>
                            <td>
                                @if($b->is_active)
                                    <span class="badge badge-green">เปิดบริการ</span>
                                @else
                                    <span class="badge badge-red">ปิดบริการ</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                ไม่พบข้อมูลสาขาในระบบ
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
