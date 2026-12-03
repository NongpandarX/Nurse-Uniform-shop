<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>อนุมัติและจัดการเครื่องพนักงาน — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'devices'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">อนุมัติและจัดการเครื่องพนักงาน</h1>
            <p class="mt-1 text-sm text-slate-500">ควบคุมการผูกสมาร์ตโฟนของพนักงานประจำสาขา (1 คน ต่อ 1 เครื่อง) เพื่อป้องกันการเช็คชื่อแทนกัน</p>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        {{-- Stats --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="pos-card p-5">
                <p class="text-xs font-semibold text-slate-500">อุปกรณ์ทั้งหมดในระบบ</p>
                <p class="mt-2 text-2xl font-bold text-slate-900 num">{{ $stats['total'] }} เครื่อง</p>
            </div>
            <div class="pos-card p-5">
                <p class="text-xs font-semibold text-slate-500">รอการอนุมัติ</p>
                <p class="mt-2 text-2xl font-bold num {{ $stats['pending'] > 0 ? 'text-amber-600' : 'text-slate-500' }}">
                    {{ $stats['pending'] }} เครื่อง
                </p>
            </div>
            <div class="pos-card p-5">
                <p class="text-xs font-semibold text-slate-500">อนุมัติใช้งานแล้ว</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600 num">{{ $stats['approved'] }} เครื่อง</p>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('admin.devices.index') }}" class="pos-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label for="status" class="block text-xs font-semibold text-slate-600 mb-1">สถานะการอนุมัติ</label>
                <select id="status" name="status" class="pos-input">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>ทั้งหมด</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>รออนุมัติ (Pending)</option>
                    <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>อนุมัติแล้ว (Approved)</option>
                </select>
            </div>
            <div>
                <label for="branch_id" class="block text-xs font-semibold text-slate-600 mb-1">กรองตามสาขา</label>
                <select id="branch_id" name="branch_id" class="pos-input">
                    <option value="">ทุกสาขา</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string) $branchId === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="q" class="block text-xs font-semibold text-slate-600 mb-1">ค้นหา</label>
                <input type="text" id="q" name="q" placeholder="ชื่อ / รหัสพนักงาน / Device UID" value="{{ $search }}" class="pos-input">
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary flex-1 sm:flex-none">ค้นหา</button>
                <a href="{{ route('admin.devices.index') }}" class="btn-secondary">ล้างตัวกรอง</a>
            </div>
        </form>

        {{-- Devices Table --}}
        <section class="pos-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3">พนักงาน</th>
                            <th class="px-5 py-3 whitespace-nowrap">สาขา</th>
                            <th class="px-5 py-3 whitespace-nowrap">Device UID</th>
                            <th class="px-5 py-3 whitespace-nowrap">แพลตฟอร์ม</th>
                            <th class="px-5 py-3 whitespace-nowrap">สถานะ</th>
                            <th class="px-5 py-3 whitespace-nowrap">ใช้งานล่าสุด</th>
                            <th class="px-5 py-3 whitespace-nowrap">ลงทะเบียนเมื่อ</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($devices as $d)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ $d->user?->name ?? 'ไม่ระบุ' }}</div>
                                    <div class="text-xs text-slate-500 num">รหัส: {{ $d->user?->employee_code ?? '-' }}</div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($d->user?->branch)
                                        <span class="badge-info">{{ $d->user->branch->name }}</span>
                                    @else
                                        <span class="badge-neutral">ส่วนกลาง/แอดมิน</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <code class="rounded bg-slate-100 px-2 py-1 text-xs font-mono text-slate-800">{{ $d->device_uid }}</code>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-neutral uppercase">{{ $d->platform?->value ?? (string) $d->platform }}</span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($d->is_approved)
                                        <span class="badge-ok">อนุมัติแล้ว</span>
                                    @else
                                        <span class="badge-warn">รออนุมัติ</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-500 num">{{ $d->last_seen_at ? $d->last_seen_at->format('Y-m-d H:i') : '-' }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-500 num">{{ $d->created_at ? $d->created_at->format('Y-m-d') : '-' }}</td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if(!$d->is_approved)
                                            <form method="POST" action="{{ route('admin.devices.approve', $d->id) }}" onsubmit="return confirm('ยืนยันอนุมัติอุปกรณ์นี้สำหรับ {{ $d->user?->name }}? (หากมีเครื่องอื่นของพนักงานคนนี้ ระบบจะปลดอนุมัติเครื่องเก่าอัตโนมัติ)');">
                                                @csrf
                                                <button type="submit" class="btn-success py-1.5 px-2.5 text-xs">อนุมัติ</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.devices.revoke', $d->id) }}" onsubmit="return confirm('ยืนยันเพิกถอนสิทธิ์อุปกรณ์นี้? พนักงานจะไม่สามารถลงเวลาผ่านเครื่องนี้ได้');">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 transition">เพิกถอน</button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('admin.devices.destroy', $d->id) }}" onsubmit="return confirm('ยืนยันลบอุปกรณ์นี้ออกจากระบบถาวร?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition">ลบ</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center text-slate-400">
                                    ไม่พบรายการอุปกรณ์พนักงานตามเงื่อนไขที่เลือก
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($devices->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/60">
                    {{ $devices->links() }}
                </div>
            @endif
        </section>
    </main>
</body>
</html>
