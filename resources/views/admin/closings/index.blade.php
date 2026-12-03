<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายการแจ้งปิดร้านประจำวัน — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'closings'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">รายการแจ้งปิดร้านประจำวัน</h1>
            <p class="mt-1 text-sm text-slate-500">ตรวจสอบการแจ้งปิดร้าน การส่งนับสต็อก และเช็คลิสต์ประจำวันของแต่ละสาขา</p>
        </div>

        @if($pendingBranches->isNotEmpty())
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-sm text-amber-900">
                <div class="font-semibold">สาขาที่ยังไม่ได้แจ้งปิดร้านในวันที่ {{ $date }}:</div>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @foreach($pendingBranches as $pb)
                        <span class="badge-warn num">{{ $pb->name }} (ปิด {{ substr($pb->close_time, 0, 5) }})</span>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="pos-card p-5">
                <p class="text-xs font-semibold text-slate-500">ปิดร้านแล้ว (วันที่เลือก)</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600 num">{{ $closings->total() }} สาขา</p>
            </div>
            <div class="pos-card p-5">
                <p class="text-xs font-semibold text-slate-500">ยังไม่แจ้งปิดร้าน</p>
                <p class="mt-2 text-2xl font-bold text-amber-600 num">{{ $pendingBranches->count() }} สาขา</p>
            </div>
            <div class="pos-card p-5">
                <p class="text-xs font-semibold text-slate-500">สาขาทั้งหมดที่เปิดทำการ</p>
                <p class="mt-2 text-2xl font-bold text-slate-900 num">{{ $branches->count() }} สาขา</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.closings.index') }}" class="pos-card p-4 flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="w-full sm:w-48">
                <label for="date" class="block text-xs font-semibold text-slate-600 mb-1">วันที่ปิดร้าน</label>
                <input type="date" id="date" name="date" value="{{ $date }}" class="pos-input">
            </div>
            <div class="w-full sm:w-64">
                <label for="branch_id" class="block text-xs font-semibold text-slate-600 mb-1">กรองตามสาขา</label>
                <select id="branch_id" name="branch_id" class="pos-input">
                    <option value="">ทุกสาขา</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string) $branchId === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary">ค้นหา</button>
                <a href="{{ route('admin.closings.index') }}" class="btn-secondary">ล้างตัวกรอง</a>
            </div>
        </form>

        <section class="pos-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3 whitespace-nowrap">วันที่</th>
                            <th class="px-5 py-3 whitespace-nowrap">สาขา</th>
                            <th class="px-5 py-3 whitespace-nowrap">เวลาปิดร้าน</th>
                            <th class="px-5 py-3 whitespace-nowrap">ผู้แจ้งปิด</th>
                            <th class="px-5 py-3 whitespace-nowrap">นับสต็อก</th>
                            <th class="px-5 py-3 whitespace-nowrap">เช็คลิสต์ปิดร้าน</th>
                            <th class="px-5 py-3 whitespace-nowrap">พนักงานเข้างาน</th>
                            <th class="px-5 py-3 whitespace-nowrap">ของใกล้หมด</th>
                            <th class="px-5 py-3">หมายเหตุ</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($closings as $c)
                            @php
                                $subStatus = $c->closingSubmission?->status instanceof \BackedEnum
                                    ? $c->closingSubmission->status->value
                                    : (string) ($c->closingSubmission?->status ?? '');
                            @endphp
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 font-bold text-slate-900 whitespace-nowrap num">{{ $c->closing_date->format('Y-m-d') }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap"><span class="badge-info">{{ $c->branch?->name }}</span></td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-600 num">{{ $c->closed_at ? $c->closed_at->format('H:i:s น.') : '-' }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-800">{{ $c->closedBy?->name ?? '-' }} ({{ $c->closedBy?->employee_code ?? '-' }})</td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($c->stockCount)
                                        <span class="badge-ok num">รอบที่ #{{ $c->stockCount->id }}</span>
                                    @else
                                        <span class="badge-warn">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($c->closingSubmission)
                                        <span class="badge-ok">ส่งแล้ว ({{ $subStatus }})</span>
                                    @else
                                        <span class="badge-warn">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap num">{{ $c->staff_present }} คน</td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($c->low_stock_count > 0)
                                        <span class="badge-err num">{{ $c->low_stock_count }} รายการ</span>
                                    @else
                                        <span class="badge-ok num">0 รายการ</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 max-w-[200px] truncate text-slate-600">
                                    {{ $c->note ?: '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.closings.show', $c->id) }}" class="btn-secondary py-1.5 px-3 text-xs">ดูรายละเอียด</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-5 py-10 text-center text-slate-400">
                                    ไม่พบรายการแจ้งปิดร้านตามเงื่อนไขที่เลือก
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($closings->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/60">
                    {{ $closings->links() }}
                </div>
            @endif
        </section>
    </main>
</body>
</html>
