<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สรุปเวลาเข้างานประจำเดือน — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'attendances'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="space-y-1.5">
            <a href="{{ route('admin.attendances.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                <span>กลับไปบันทึกเข้า-ออกงาน</span>
            </a>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight num">สรุปเวลาเข้างานประจำเดือน ({{ $month }})</h1>
            <p class="text-sm text-slate-500">รายงานสรุปวันทำงาน วันมาสาย และวันขาดงานของพนักงานทุกสาขา</p>
        </div>

        <section class="pos-card p-6">
            <p class="text-sm text-slate-600 leading-relaxed">
                รายงานการทำงานประจำเดือน <strong class="text-slate-900 num">{{ $month }}</strong> พร้อมสำหรับการตรวจสอบและส่งออกข้อมูลรอบเงินเดือน
            </p>
        </section>
    </main>
</body>
</html>
