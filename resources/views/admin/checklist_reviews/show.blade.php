<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตรวจสอบเช็คลิสต์ — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.35rem; background: #0284c7; color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.875rem; font-weight: 500; border: none; cursor: pointer; }
        .btn:hover { background: #0369a1; }
        .btn-green { background: #16a34a; }
        .btn-green:hover { background: #15803d; }
        .btn-red { background: #dc2626; }
        .btn-red:hover { background: #b91c1c; }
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
        .alert-success { background: #dcfce7; color: #166534; padding: 0.875rem 1rem; border-radius: 0.5rem; border: 1px solid #86efac; margin-bottom: 1.5rem; font-size: 0.875rem; }
        .photo-gallery { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.5rem; }
        .photo-thumb { width: 90px; height: 90px; object-fit: cover; border-radius: 0.375rem; border: 1px solid #cbd5e1; }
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
                <a href="{{ route('admin.checklist-reviews.index') }}" class="btn btn-gray" style="margin-bottom: 0.5rem;">← กลับไปหน้ารีวิวเช็คลิสต์</a>
                <h1 style="font-size: 1.75rem; font-weight: 700;">🔍 รายละเอียดเช็คลิสต์ — สาขา {{ $submission->branch?->name }}</h1>
                <p style="color: #64748b; font-size: 0.875rem;">แม่แบบ: {{ $submission->template?->name }} | วันที่: {{ $submission->check_date ? \Carbon\Carbon::parse($submission->check_date)->format('d/m/Y') : '-' }}</p>
            </div>
            <div>
                @php
                    $statusStr = $submission->status?->value ?? (string)$submission->status;
                @endphp
                @if($statusStr === 'pending' || $statusStr === 'submitted')
                    <div style="display: flex; gap: 0.5rem;">
                        <form method="POST" action="{{ route('admin.checklist-reviews.approve', $submission->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-green">✅ อนุมัติผ่าน</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="alert-success">
                ✅ {{ session('success') }}
            </div>
        @endif

        <div class="card">
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">สาขา</span>
                    <span class="info-value">{{ $submission->branch?->name }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">ผู้ส่งเช็คลิสต์</span>
                    <span class="info-value">{{ $submission->submitter?->name ?? '-' }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">เวลาส่ง</span>
                    <span class="info-value">{{ $submission->submitted_at ? $submission->submitted_at->format('d/m/Y H:i:s น.') : '-' }}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">สถานะการตรวจสอบ</span>
                    <div>
                        @if($statusStr === 'approved')
                            <span class="badge badge-green">อนุมัติแล้ว</span>
                        @elseif($statusStr === 'rejected')
                            <span class="badge badge-red">ตีกลับ</span>
                        @else
                            <span class="badge badge-amber">รอการตรวจ</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="table-container">
            <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1rem;">รายการตรวจ</h3>
            <table>
                <thead>
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th>หัวข้อตรวจ</th>
                        <th>ผลการตรวจ</th>
                        <th>รูปถ่ายหลักฐาน</th>
                        <th>หมายเหตุ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($submission->items as $idx => $it)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td style="font-weight: 500;">
                                {{ $it->templateItem?->title ?? 'หัวข้อตรวจ' }}
                            </td>
                            <td>
                                @if($it->is_passed)
                                    <span class="badge badge-green">ผ่าน</span>
                                @else
                                    <span class="badge badge-red">ไม่ผ่าน</span>
                                @endif
                            </td>
                            <td>
                                @if($it->photos && $it->photos->isNotEmpty())
                                    <div class="photo-gallery">
                                        @foreach($it->photos as $photo)
                                            <a href="{{ asset('storage/' . $photo->file_path) }}" target="_blank">
                                                <img src="{{ asset('storage/' . $photo->file_path) }}" class="photo-thumb" alt="หลักฐาน">
                                            </a>
                                        @endforeach
                                    </div>
                                @else
                                    <span style="color: #94a3b8; font-size: 0.8rem;">ไม่มีรูป</span>
                                @endif
                            </td>
                            <td style="color: #64748b;">{{ $it->note ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                ไม่มีรายการตรวจในชุดนี้
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
