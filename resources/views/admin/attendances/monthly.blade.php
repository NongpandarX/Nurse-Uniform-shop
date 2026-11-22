<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สรุปเวลาเข้างานประจำเดือน — ร้านชุดพยาบาล มินลดา</title>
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
                <a href="{{ route('admin.attendances.index') }}" class="btn btn-gray" style="margin-bottom: 0.5rem;">← ย้อนกลับไปบันทึกเข้า-ออกงาน</a>
                <h1 style="font-size: 1.75rem; font-weight: 700;">📊 สรุปเวลาเข้างานประจำเดือน ({{ $month }})</h1>
                <p style="color: #64748b; font-size: 0.875rem;">รายงานสรุปวันทำงาน วันสาย และวันขาดงานของพนักงานทุกสาขา</p>
            </div>
        </div>

        <div class="card">
            <p style="color: #64748b; font-size: 0.95rem;">รายงานการทำงานประจำเดือน {{ $month }} พร้อมสำหรับการตรวจสอบและส่งออกข้อมูลรอบเงินเดือน</p>
        </div>
    </div>
</body>
</html>
