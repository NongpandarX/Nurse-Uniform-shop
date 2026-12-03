<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รีวิวเช็คลิสต์ — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'checklist-reviews'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">รีวิวเช็คลิสต์ประจำวัน</h1>
                <p class="mt-1 text-sm text-slate-500">ตรวจสอบผลการส่งเช็คลิสต์เปิด-ปิดร้าน รูปถ่ายสถานที่จริง และอนุมัติรายการ</p>
            </div>
            <a href="{{ route('admin.checklist-templates.index') }}" class="btn-secondary shrink-0">จัดการแม่แบบเช็คลิสต์</a>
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
                            <th class="px-5 py-3 whitespace-nowrap">วันที่ตรวจ</th>
                            <th class="px-5 py-3 whitespace-nowrap">สาขา</th>
                            <th class="px-5 py-3">แม่แบบ</th>
                            <th class="px-5 py-3 whitespace-nowrap">ผู้ส่ง</th>
                            <th class="px-5 py-3 whitespace-nowrap">เวลาส่ง</th>
                            <th class="px-5 py-3 whitespace-nowrap">สถานะ</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($submissions as $sub)
                            @php
                                $st = $sub->status instanceof \BackedEnum ? $sub->status->value : (string) $sub->status;
                            @endphp
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 font-bold text-slate-900 whitespace-nowrap num">
                                    {{ $sub->check_date ? \Carbon\Carbon::parse($sub->check_date)->format('d/m/Y') : '-' }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-info">{{ $sub->branch?->name }}</span>
                                </td>
                                <td class="px-5 py-3.5 font-medium text-slate-800">{{ $sub->template?->name ?? 'เช็คลิสต์' }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-700">{{ $sub->submitter?->name ?? '-' }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-500 num">
                                    {{ $sub->submitted_at ? $sub->submitted_at->format('H:i:s น.') : '-' }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($st === 'approved')
                                        <span class="badge-ok">อนุมัติแล้ว</span>
                                    @elseif($st === 'rejected')
                                        <span class="badge-err">ตีกลับให้แก้ไข</span>
                                    @else
                                        <span class="badge-warn">รอตรวจสอบ</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.checklist-reviews.show', $sub->id) }}" class="btn-secondary py-1.5 px-3 text-xs">
                                        ตรวจสอบ
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-400">
                                    ยังไม่มีรายการเช็คลิสต์ที่ต้องตรวจสอบ
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($submissions->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/60">
                    {{ $submissions->links() }}
                </div>
            @endif
        </section>
    </main>
</body>
</html>
