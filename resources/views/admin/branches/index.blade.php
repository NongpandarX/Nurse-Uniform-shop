<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสาขา — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'branches'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">จัดการสาขา</h1>
                <p class="mt-1 text-sm text-slate-500">ข้อมูลสาขาทั้ง 4 แห่ง พิกัด GPS หน้าร้าน รัศมีเช็คชื่อ และเวลาเปิด-ปิดร้าน</p>
            </div>
            <a href="{{ route('admin.stock.index') }}" class="btn-secondary shrink-0">ดูสต็อกรายสาขา</a>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <section class="pos-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3 whitespace-nowrap">รหัสสาขา</th>
                            <th class="px-5 py-3">ชื่อสาขา</th>
                            <th class="px-5 py-3 whitespace-nowrap">พิกัด GPS หน้าร้าน</th>
                            <th class="px-5 py-3 whitespace-nowrap">รัศมีเช็คชื่อ</th>
                            <th class="px-5 py-3 whitespace-nowrap">เวลาทำการ</th>
                            <th class="px-5 py-3 whitespace-nowrap">พนักงาน</th>
                            <th class="px-5 py-3 whitespace-nowrap">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($branches as $b)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 font-bold text-slate-900 whitespace-nowrap num">{{ $b->code }}</td>
                                <td class="px-5 py-3.5 font-semibold text-slate-900 whitespace-nowrap">{{ $b->name }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($b->lat && $b->lng)
                                        <span class="font-mono text-xs text-brand-700 bg-sky-50 px-2 py-1 rounded-md border border-sky-100">
                                            {{ number_format($b->lat, 6) }}, {{ number_format($b->lng, 6) }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">ยังไม่ตั้งพิกัด</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-info num">{{ $b->geofence_radius_m ?? 50 }} เมตร</span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap num">
                                    <div class="font-medium text-slate-800">{{ substr($b->open_time, 0, 5) }} - {{ substr($b->close_time, 0, 5) }} น.</div>
                                    <div class="text-xs text-slate-500">ผ่อนปรน {{ $b->grace_minutes ?? 15 }} นาที</div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-neutral num">{{ $b->users_count ?? 0 }} คน</span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($b->is_active)
                                        <span class="badge-ok">เปิดบริการ</span>
                                    @else
                                        <span class="badge-err">ปิดบริการ</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-400">
                                    ไม่พบข้อมูลสาขาในระบบ
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
