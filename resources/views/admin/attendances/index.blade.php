<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>บันทึกเวลาเข้า-ออกงาน — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'attendances'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">บันทึกเข้า-ออกงาน</h1>
                <p class="mt-1 text-sm text-slate-500">ติดตามเวลาลงชื่อเข้าและเลิกงานของพนักงาน พร้อมระยะห่างจากพิกัดหน้าร้าน</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('admin.attendances.attempts') }}" class="btn-secondary">ประวัติเช็คชื่อไม่ผ่าน</a>
                <a href="{{ route('test.checkin') }}" class="btn-primary">หน้าเช็คชื่อพนักงาน</a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <form method="GET" action="{{ route('admin.attendances.index') }}" class="pos-card p-4 flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="w-full sm:w-52">
                <label for="date" class="block text-xs font-semibold text-slate-600 mb-1">เลือกวันที่</label>
                <input type="date" name="date" id="date" value="{{ $date }}" class="pos-input">
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary">ค้นหา</button>
                <a href="{{ route('admin.attendances.index') }}" class="btn-secondary">วันนี้</a>
            </div>
        </form>

        <section class="pos-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3">พนักงาน</th>
                            <th class="px-5 py-3 whitespace-nowrap">สาขา</th>
                            <th class="px-5 py-3 whitespace-nowrap">เวลาเข้างาน</th>
                            <th class="px-5 py-3 whitespace-nowrap">ระยะห่าง</th>
                            <th class="px-5 py-3 whitespace-nowrap">เวลาออกงาน</th>
                            <th class="px-5 py-3 whitespace-nowrap">สถานะ</th>
                            <th class="px-5 py-3">หมายเหตุ</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($attendances as $att)
                            @php
                                $statusVal = $att->status instanceof \BackedEnum ? $att->status->value : (string) $att->status;
                            @endphp
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ $att->user?->name }}</div>
                                    <div class="text-xs text-slate-500 num">รหัส: {{ $att->user?->employee_code }}</div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-info">{{ $att->branch?->name }}</span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap num">
                                    @if($att->check_in_at)
                                        <span class="font-bold text-emerald-700">{{ $att->check_in_at->format('H:i:s น.') }}</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-600 num">
                                    {{ $att->check_in_distance_m !== null ? number_format($att->check_in_distance_m, 1) . ' ม.' : '-' }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap num">
                                    @if($att->check_out_at)
                                        <span class="font-bold text-brand-700">{{ $att->check_out_at->format('H:i:s น.') }}</span>
                                    @else
                                        <span class="text-slate-400">ยังไม่ออกงาน</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($statusVal === 'present' || $statusVal === 'on_time')
                                        <span class="badge-ok">ตรงเวลา</span>
                                    @elseif($statusVal === 'late')
                                        <span class="badge-warn num">มาสาย ({{ $att->late_minutes }} นาที)</span>
                                    @elseif($statusVal === 'absent')
                                        <span class="badge-err">ขาดงาน</span>
                                    @else
                                        <span class="badge-info">{{ $att->status instanceof \App\Enums\AttendanceStatus ? $att->status->label() : $statusVal }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-500">
                                    {{ $att->note ?? ($att->manual_reason ?? '-') }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.attendances.edit', $att->id) }}" class="btn-secondary py-1.5 px-3 text-xs">แก้ไข</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center text-slate-400">
                                    ไม่พบบันทึกเวลาเข้างานในวันที่เลือก
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($attendances->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/60">
                    {{ $attendances->withQueryString()->links() }}
                </div>
            @endif
        </section>
    </main>
</body>
</html>
