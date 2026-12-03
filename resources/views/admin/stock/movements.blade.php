<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติการเคลื่อนไหวสต็อก — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'stock'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="space-y-1.5">
            <a href="{{ route('admin.stock.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                <span>กลับไปหน้าสต็อก</span>
            </a>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">ประวัติการเคลื่อนไหวสต็อก</h1>
            <p class="text-sm text-slate-500">บันทึกการรับเข้า ขายออก และปรับยอดสต็อกทุกครั้งอย่างตรวจสอบได้</p>
        </div>

        <form method="GET" action="{{ route('admin.stock.movements') }}" class="pos-card p-4 flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="w-full sm:w-64">
                <label for="branch_id" class="block text-xs font-semibold text-slate-600 mb-1">กรองตามสาขา</label>
                <select name="branch_id" id="branch_id" class="pos-input">
                    <option value="">ทุกสาขา</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string) request('branch_id') === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary">กรองข้อมูล</button>
                @if(request('branch_id'))
                    <a href="{{ route('admin.stock.movements') }}" class="btn-secondary">ล้างตัวกรอง</a>
                @endif
            </div>
        </form>

        <section class="pos-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3 whitespace-nowrap">เวลา</th>
                            <th class="px-5 py-3 whitespace-nowrap">สาขา</th>
                            <th class="px-5 py-3">สินค้า / ไซส์</th>
                            <th class="px-5 py-3 whitespace-nowrap">เหตุผล</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">ก่อนหน้า</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">เปลี่ยนแปลง</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">คงเหลือใหม่</th>
                            <th class="px-5 py-3 whitespace-nowrap">ผู้ดำเนินการ</th>
                            <th class="px-5 py-3">หมายเหตุ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($movements as $m)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-500 num">{{ $m->created_at ? $m->created_at->format('d/m/Y H:i:s') : '-' }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap"><span class="badge-info">{{ $m->branch?->name }}</span></td>
                                <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $m->variant?->full_name }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-neutral">{{ $m->reason?->label() ?? ($m->reason->value ?? $m->reason) }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right text-slate-600 num">{{ $m->qty_before }}</td>
                                <td class="px-5 py-3.5 text-right font-bold num {{ $m->qty_change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $m->qty_change > 0 ? "+{$m->qty_change}" : $m->qty_change }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-bold text-slate-900 num">{{ $m->qty_after }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-700">{{ $m->user?->name ?? 'ระบบ' }}</td>
                                <td class="px-5 py-3.5 text-slate-500">{{ $m->note ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-5 py-10 text-center text-slate-400">ไม่มีประวัติการเคลื่อนไหวสต็อก</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($movements->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/60">
                    {{ $movements->withQueryString()->links() }}
                </div>
            @endif
        </section>
    </main>
</body>
</html>
