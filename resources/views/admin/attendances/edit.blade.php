<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขเวลาเข้างาน — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.35rem; background: #0284c7; color: white; padding: 0.65rem 1.25rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.9375rem; font-weight: 600; border: none; cursor: pointer; }
        .btn:hover { background: #0369a1; }
        .btn-gray { background: #e2e8f0; color: #334155; }
        .btn-gray:hover { background: #cbd5e1; }
        .card { background: white; padding: 1.5rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; max-width: 600px; }
        .form-group { display: flex; flex-direction: column; gap: 0.35rem; margin-bottom: 1.25rem; }
        .form-group label { font-size: 0.875rem; font-weight: 600; color: #334155; }
        .form-control { padding: 0.625rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; font-size: 0.9375rem; background: white; }
        .form-control:focus { outline: none; border-color: #0284c7; }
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
                <a href="{{ route('admin.attendances.index') }}" class="btn btn-gray" style="margin-bottom: 0.5rem;">← ย้อนกลับไปบันทึกเวลาเข้างาน</a>
                <h1 style="font-size: 1.75rem; font-weight: 700;">✏️ แก้ไขบันทึกเวลาเข้างาน</h1>
                <p style="color: #64748b; font-size: 0.875rem;">พนักงาน: {{ $attendance->user?->name }} | วันที่: {{ $attendance->work_date ? \Carbon\Carbon::parse($attendance->work_date)->format('d/m/Y') : '-' }}</p>
            </div>
        </div>

        <div class="card">
            <form method="POST" action="{{ route('admin.attendances.update', $attendance->id) }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="status">สถานะเข้างาน:</label>
                    <select class="form-control" name="status" id="status" required>
                        <option value="present" {{ ($attendance->status?->value ?? $attendance->status) === 'present' ? 'selected' : '' }}>มาทำงานปกติ (Present)</option>
                        <option value="late" {{ ($attendance->status?->value ?? $attendance->status) === 'late' ? 'selected' : '' }}>มาสาย (Late)</option>
                        <option value="absent" {{ ($attendance->status?->value ?? $attendance->status) === 'absent' ? 'selected' : '' }}>ขาดงาน (Absent)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="manual_reason">เหตุผลในการแก้ไข (จำเป็นต้องระบุตามระเบียบระบบ):</label>
                    <textarea class="form-control" name="manual_reason" id="manual_reason" rows="3" required placeholder="ระบุเหตุผล เช่น ลืมกดเช็คชื่อ แต่มาทำงานจริง...">{{ $attendance->manual_reason }}</textarea>
                </div>

                <div style="display: flex; gap: 0.5rem; margin-top: 1.5rem;">
                    <button type="submit" class="btn">💾 บันทึกการแก้ไข</button>
                    <a href="{{ route('admin.attendances.index') }}" class="btn btn-gray">ยกเลิก</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
