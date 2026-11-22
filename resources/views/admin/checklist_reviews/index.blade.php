<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รีวิวเช็คลิสต์ — ร้านชุดพยาบาล มินลดา</title>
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
    @include('admin.partials.sidebar', ['active' => 'checklist-reviews'])

    <div class="main">
        <div class="header">
            <div>
                <h1 style="font-size: 1.75rem; font-weight: 700;">🔍 รีวิวเช็คลิสต์ประจำวัน (Checklist Reviews)</h1>
                <p style="color: #64748b; font-size: 0.875rem;">ตรวจสอบผลการส่งเช็คลิสต์เปิด-ปิดร้าน รูปถ่ายสถานที่จริง และกดอนุมัติ/ตีกลับ (§5.3)</p>
            </div>
            <div>
                <a href="{{ route('admin.checklist-templates.index') }}" class="btn btn-gray">📝 จัดการแม่แบบเช็คลิสต์</a>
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
                        <th>วันที่ตรวจ</th>
                        <th>สาขา</th>
                        <th>แม่แบบ</th>
                        <th>ผู้ส่ง</th>
                        <th>เวลาส่ง</th>
                        <th>สถานะการรีวิว</th>
                        <th style="text-align: right;">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($submissions as $sub)
                        <tr>
                            <td style="font-weight: 600;">
                                {{ $sub->check_date ? \Carbon\Carbon::parse($sub->check_date)->format('d/m/Y') : '-' }}
                            </td>
                            <td>
                                <span class="badge badge-blue">{{ $sub->branch?->name }}</span>
                            </td>
                            <td>{{ $sub->template?->name ?? 'เช็คลิสต์' }}</td>
                            <td>{{ $sub->submitter?->name ?? '-' }}</td>
                            <td style="color: #64748b;">
                                {{ $sub->submitted_at ? $sub->submitted_at->format('H:i:s น.') : '-' }}
                            </td>
                            <td>
                                @php
                                    $st = $sub->status?->value ?? (string)$sub->status;
                                @endphp
                                @if($st === 'approved')
                                    <span class="badge badge-green">อนุมัติแล้ว</span>
                                @elseif($st === 'rejected')
                                    <span class="badge badge-red">ตีกลับให้แก้ไข</span>
                                @else
                                    <span class="badge badge-amber">รอตรวจสอบ</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('admin.checklist-reviews.show', $sub->id) }}" class="btn btn-sm btn-gray">
                                    🔍 ตรวจสอบ
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                ยังไม่มีรายการเช็คลิสต์ที่ต้องตรวจสอบ
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if($submissions->hasPages())
                <div style="margin-top: 1.5rem;">
                    {{ $submissions->links() }}
                </div>
            @endif
        </div>
    </div>
</body>
</html>
