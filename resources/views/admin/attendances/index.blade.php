<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>บันทึกเวลาเข้า-ออกงาน — ร้านชุดพยาบาล มินลดา</title>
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
        .filter-group input[type="date"] { padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; font-size: 0.875rem; background: white; }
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
    @include('admin.partials.sidebar', ['active' => 'attendances'])

    <div class="main">
        <div class="header">
            <div>
                <h1 style="font-size: 1.75rem; font-weight: 700;">⏰ บันทึกเข้า-ออกงาน (Attendance Records)</h1>
                <p style="color: #64748b; font-size: 0.875rem;">ติดตามเวลาลงชื่อเข้าและเลิกงานของพนักงาน พร้อมพิกัด GPS รัศมี 50 เมตร (§5.1)</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="{{ route('test.checkin') }}" class="btn btn-gray">📱 หน้าเช็คชื่อพนักงาน</a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert-success">
                ✅ {{ session('success') }}
            </div>
        @endif

        <form method="GET" action="{{ route('admin.attendances.index') }}" class="filter-bar">
            <div class="filter-group">
                <label for="date">เลือกวันที่:</label>
                <input type="date" name="date" id="date" value="{{ $date }}">
            </div>
            <button type="submit" class="btn">🔍 ค้นหา</button>
            <a href="{{ route('admin.attendances.index') }}" class="btn btn-gray">วันนี้</a>
        </form>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>พนักงาน</th>
                        <th>สาขา</th>
                        <th>เวลาเข้างาน</th>
                        <th>ระยะห่างเข้างาน</th>
                        <th>เวลาออกงาน</th>
                        <th>สถานะ</th>
                        <th>หมายเหตุ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $att)
                        <tr>
                            <td>
                                <strong>{{ $att->user?->name }}</strong>
                                <div style="font-size: 0.75rem; color: #64748b;">รหัส: {{ $att->user?->employee_code }}</div>
                            </td>
                            <td>
                                <span class="badge badge-blue">{{ $att->branch?->name }}</span>
                            </td>
                            <td>
                                @if($att->check_in_at)
                                    <span style="font-weight: 600; color: #15803d;">{{ $att->check_in_at->format('H:i:s น.') }}</span>
                                @else
                                    <span style="color: #94a3b8;">-</span>
                                @endif
                            </td>
                            <td>
                                @if($att->check_in_distance_m !== null)
                                    <span style="font-size: 0.8rem; color: #475569;">{{ number_format($att->check_in_distance_m, 1) }} ม.</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if($att->check_out_at)
                                    <span style="font-weight: 600; color: #0284c7;">{{ $att->check_out_at->format('H:i:s น.') }}</span>
                                @else
                                    <span style="color: #94a3b8;">ยังไม่ออกงาน</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $statusVal = $att->status?->value ?? (string)$att->status;
                                @endphp
                                @if($statusVal === 'present' || $statusVal === 'on_time')
                                    <span class="badge badge-green">ตรงเวลา</span>
                                @elseif($statusVal === 'late')
                                    <span class="badge badge-amber">มาสาย ({{ $att->late_minutes }} นาที)</span>
                                @elseif($statusVal === 'absent')
                                    <span class="badge badge-red">ขาดงาน</span>
                                @else
                                    <span class="badge badge-blue">{{ $att->status?->label() ?? $statusVal }}</span>
                                @endif
                            </td>
                            <td style="color: #64748b; font-size: 0.8rem;">
                                {{ $att->note ?? ($att->manual_reason ?? '-') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                ไม่พบบันทึกเวลาเข้างานในวันที่เลือก
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if($attendances->hasPages())
                <div style="margin-top: 1.5rem;">
                    {{ $attendances->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
</body>
</html>
