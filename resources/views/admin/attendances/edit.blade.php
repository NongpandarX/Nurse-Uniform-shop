<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขเวลาเข้างาน — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'attendances'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="space-y-1.5 max-w-xl">
            <a href="{{ route('admin.attendances.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                <span>กลับไปบันทึกเวลาเข้างาน</span>
            </a>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">แก้ไขบันทึกเวลาเข้างาน</h1>
            <p class="text-sm text-slate-500">พนักงาน: {{ $attendance->user?->name }} · วันที่: {{ $attendance->work_date ? \Carbon\Carbon::parse($attendance->work_date)->format('d/m/Y') : '-' }}</p>
        </div>

        <section class="pos-card p-5 sm:p-6 max-w-xl">
            <form method="POST" action="{{ route('admin.attendances.update', $attendance->id) }}" class="space-y-4">
                @csrf
                @method('PUT')

                @php $currStatus = $attendance->status instanceof \BackedEnum ? $attendance->status->value : (string) $attendance->status; @endphp

                <div>
                    <label for="status" class="block text-sm font-semibold text-slate-700 mb-1.5">สถานะเข้างาน</label>
                    <select class="pos-input" name="status" id="status" required>
                        <option value="on_time" {{ $currStatus === 'on_time' ? 'selected' : '' }}>ตรงเวลา (On Time)</option>
                        <option value="late" {{ $currStatus === 'late' ? 'selected' : '' }}>มาสาย (Late)</option>
                        <option value="early_leave" {{ $currStatus === 'early_leave' ? 'selected' : '' }}>ออกก่อนเวลา (Early Leave)</option>
                        <option value="absent" {{ $currStatus === 'absent' ? 'selected' : '' }}>ขาดงาน (Absent)</option>
                        <option value="manual" {{ $currStatus === 'manual' ? 'selected' : '' }}>บันทึก/แก้ไขโดยแอดมิน (Manual)</option>
                    </select>
                </div>

                <div>
                    <label for="manual_reason" class="block text-sm font-semibold text-slate-700 mb-1.5">เหตุผลในการแก้ไข <span class="text-rose-600">*</span></label>
                    <textarea class="pos-input" name="manual_reason" id="manual_reason" rows="3" required placeholder="ระบุเหตุผล เช่น ลืมกดเช็คชื่อ แต่มาทำงานจริง...">{{ $attendance->manual_reason }}</textarea>
                </div>

                <div class="pt-2 flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn-primary">บันทึกการแก้ไข</button>
                    <a href="{{ route('admin.attendances.index') }}" class="btn-secondary">ยกเลิก</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
