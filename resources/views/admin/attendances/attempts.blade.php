<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติความพยายามเช็คชื่อ — ร้านชุดพยาบาล มินลดา</title>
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
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">ประวัติความพยายามเช็คชื่อไม่ผ่าน</h1>
            <p class="text-sm text-slate-500">บันทึกทุกครั้งที่กดเช็คชื่อแล้วไม่ผ่านพิกัด ความแม่นยำ หรือเงื่อนไขความปลอดภัย</p>
        </div>

        <section class="pos-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3 whitespace-nowrap">เวลา</th>
                            <th class="px-5 py-3">พนักงาน</th>
                            <th class="px-5 py-3 whitespace-nowrap">สาขา</th>
                            <th class="px-5 py-3 whitespace-nowrap">รายการ</th>
                            <th class="px-5 py-3 whitespace-nowrap">ระยะห่าง</th>
                            <th class="px-5 py-3 whitespace-nowrap">ความแม่นยำ</th>
                            <th class="px-5 py-3">เหตุผลที่ไม่ผ่าน</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($attempts as $att)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 text-slate-500 whitespace-nowrap num">
                                    {{ $att->created_at ? $att->created_at->format('d/m/Y H:i:s น.') : '-' }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ $att->user?->name ?? 'ไม่ทราบ' }}</div>
                                    <div class="text-xs text-slate-500 num">รหัส: {{ $att->user?->employee_code ?? '-' }}</div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($att->branch)
                                        <span class="badge-info">{{ $att->branch->name }}</span>
                                    @else
                                        <span class="badge-neutral">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if(str_contains((string) $att->action, 'out'))
                                        <span class="badge-warn">ออกงาน</span>
                                    @else
                                        <span class="badge-info">เข้างาน</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-700 num">{{ $att->distance_m !== null ? number_format($att->distance_m, 1) . ' ม.' : '-' }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-700 num">{{ $att->accuracy !== null ? '±' . number_format($att->accuracy, 1) . ' ม.' : '-' }}</td>
                                <td class="px-5 py-3.5 text-rose-600 font-semibold text-xs sm:text-sm">
                                    {{ $att->reason ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-400">
                                    ยังไม่มีข้อมูลความพยายามเช็คชื่อที่ไม่ผ่านในระบบ
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($attempts->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/60">
                    {{ $attempts->links() }}
                </div>
            @endif
        </section>
    </main>
</body>
</html>
