<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายงานการนับสต็อก — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'stock-counts'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">รายงานการนับสต็อก</h1>
                <p class="mt-1 text-sm text-slate-500">ประวัติผลการนับสต็อกประจำวันของแต่ละสาขา ตรวจสอบยอดส่วนต่างก่อนปิดร้าน</p>
            </div>
            <a href="{{ route('admin.stock.index') }}" class="btn-secondary shrink-0">ดูสต็อกปัจจุบัน</a>
        </div>

        <form method="GET" action="{{ route('admin.stock-counts.index') }}" class="pos-card p-4 flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="w-full sm:w-64">
                <label for="branch_id" class="block text-xs font-semibold text-slate-600 mb-1">เลือกสาขา</label>
                <select name="branch_id" id="branch_id" class="pos-input">
                    <option value="">ทุกสาขา</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string) request('branch_id') === (string) $b->id ? 'selected' : '' }}>
                            {{ $b->name }} ({{ $b->code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary">กรองข้อมูล</button>
                @if(request('branch_id'))
                    <a href="{{ route('admin.stock-counts.index') }}" class="btn-secondary">ล้างตัวกรอง</a>
                @endif
            </div>
        </form>

        <section class="pos-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3 whitespace-nowrap">วันที่นับ</th>
                            <th class="px-5 py-3 whitespace-nowrap">สาขา</th>
                            <th class="px-5 py-3 whitespace-nowrap">รอบที่</th>
                            <th class="px-5 py-3 whitespace-nowrap">ผู้ส่งรายงาน</th>
                            <th class="px-5 py-3 whitespace-nowrap">เวลาที่ส่ง</th>
                            <th class="px-5 py-3 whitespace-nowrap">สถานะ</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($stockCounts as $sc)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 font-bold text-slate-900 whitespace-nowrap num">
                                    {{ $sc->count_date ? \Carbon\Carbon::parse($sc->count_date)->format('d/m/Y') : '-' }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-info">{{ $sc->branch?->name }}</span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap num">รอบที่ {{ $sc->revision ?? 1 }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-700">{{ $sc->submittedBy?->name ?? ($sc->startedBy?->name ?? '-') }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-500 num">
                                    {{ $sc->submitted_at ? $sc->submitted_at->format('H:i:s น.') : '-' }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($sc->status === 'submitted' || $sc->status === 'completed')
                                        <span class="badge-ok">ส่งเรียบร้อย</span>
                                    @elseif($sc->status === 'in_progress')
                                        <span class="badge-warn">กำลังนับ</span>
                                    @else
                                        <span class="badge-info">{{ $sc->status }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.stock-counts.show', $sc->id) }}" class="btn-secondary py-1.5 px-3 text-xs">
                                        ดูรายละเอียด
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-400">
                                    ไม่พบรายการรายงานการนับสต็อกตามเงื่อนไขที่เลือก
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($stockCounts->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/60">
                    {{ $stockCounts->withQueryString()->links() }}
                </div>
            @endif
        </section>
    </main>
</body>
</html>
