<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>อนุมัติและจัดการเครื่องพนักงาน — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: #0f172a; color: #f8fafc; padding: 1.5rem; display: flex; flex-direction: column; flex-shrink: 0; }
        .sidebar h2 { font-size: 1.125rem; font-weight: 700; color: #38bdf8; margin-bottom: 2rem; }
        .sidebar a { color: #94a3b8; text-decoration: none; padding: 0.625rem 0.75rem; border-radius: 0.375rem; display: block; margin-bottom: 0.375rem; font-size: 0.9375rem; }
        .sidebar a.active, .sidebar a:hover { background: #1e293b; color: white; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .btn-logout { background: none; border: none; color: #ef4444; cursor: pointer; padding: 0.5rem 0; font-size: 0.875rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .card { background: white; padding: 1.25rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; }
        .card-num { font-size: 1.75rem; font-weight: 700; color: #0284c7; margin-top: 0.25rem; }
        .filter-bar { background: white; padding: 1rem 1.25rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; gap: 0.35rem; }
        .filter-group label { font-size: 0.8125rem; font-weight: 600; color: #475569; }
        .filter-group select, .filter-group input { padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; font-size: 0.875rem; background: white; }
        .btn { padding: 0.5rem 1rem; border-radius: 0.375rem; font-size: 0.875rem; font-weight: 600; text-decoration: none; cursor: pointer; border: none; display: inline-flex; align-items: center; gap: 0.35rem; }
        .btn-primary { background: #0284c7; color: white; }
        .btn-primary:hover { background: #0369a1; }
        .btn-sm { padding: 0.3rem 0.6rem; font-size: 0.8125rem; border-radius: 0.25rem; }
        .btn-green { background: #16a34a; color: white; }
        .btn-green:hover { background: #15803d; }
        .btn-amber { background: #d97706; color: white; }
        .btn-amber:hover { background: #b45309; }
        .btn-red { background: #ef4444; color: white; }
        .btn-red:hover { background: #dc2626; }
        .table-container { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 1.25rem; margin-bottom: 1.5rem; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        th, td { padding: 0.75rem; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; }
        .badge { display: inline-block; padding: 0.25rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-amber { background: #fef3c7; color: #b45309; }
        .badge-blue { background: #e0f2fe; color: #0369a1; }
        .badge-gray { background: #f1f5f9; color: #475569; }
        .alert-success { background: #dcfce7; color: #166534; padding: 0.875rem 1rem; border-radius: 0.5rem; border: 1px solid #86efac; margin-bottom: 1.5rem; font-size: 0.875rem; }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'devices'])

    <div class="main">
        <div class="header">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 700;">📱 อนุมัติและจัดการเครื่องพนักงาน (Device Approval)</h1>
                <p style="color: #64748b; font-size: 0.875rem; margin-top: 0.25rem;">
                    ควบคุมการผูกอุปกรณ์สมาร์ตโฟนของพนักงานประจำสาขา (1 คน ต่อ 1 เครื่อง) เพื่อป้องกันการเช็คชื่อแทนกัน (§5.1, §5.2)
                </p>
            </div>
        </div>

        @if(session('success'))
            <div class="alert-success">
                ✓ {{ session('success') }}
            </div>
        @endif

        <div class="grid">
            <div class="card">
                <div style="font-size: 0.875rem; color: #64748b; font-weight: 600;">อุปกรณ์ทั้งหมดในระบบ</div>
                <div class="card-num">{{ $stats['total'] }} เครื่อง</div>
            </div>
            <div class="card">
                <div style="font-size: 0.875rem; color: #64748b; font-weight: 600;">รอการอนุมัติ (Pending)</div>
                <div class="card-num" style="color: {{ $stats['pending'] > 0 ? '#d97706' : '#64748b' }};">
                    {{ $stats['pending'] }} เครื่อง
                </div>
            </div>
            <div class="card">
                <div style="font-size: 0.875rem; color: #64748b; font-weight: 600;">ได้รับอนุมัติแล้ว (Active)</div>
                <div class="card-num" style="color: #16a34a;">{{ $stats['approved'] }} เครื่อง</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('admin.devices.index') }}" class="filter-bar">
            <div class="filter-group">
                <label for="status">สถานะการอนุมัติ</label>
                <select id="status" name="status">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>-- ทั้งหมด --</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>⏳ รออนุมัติ (Pending)</option>
                    <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>✓ อนุมัติแล้ว (Approved)</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="branch_id">กรองตามสาขา</label>
                <select id="branch_id" name="branch_id">
                    <option value="">-- ทุกสาขา --</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string)$branchId === (string)$b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-group">
                <label for="q">ค้นหา</label>
                <input type="text" id="q" name="q" placeholder="ชื่อ / รหัสพนักงาน / Device UID" value="{{ $search }}">
            </div>
            <button type="submit" class="btn btn-primary">ค้นหา / กรอง</button>
            <a href="{{ route('admin.devices.index') }}" class="btn" style="background: #e2e8f0; color: #334155;">ล้างตัวกรอง</a>
        </form>

        <!-- Devices Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>พนักงาน</th>
                        <th>สาขา</th>
                        <th>Device UID</th>
                        <th>แพลตฟอร์ม</th>
                        <th>สถานะ</th>
                        <th>ใช้งานล่าสุด</th>
                        <th>ลงทะเบียนเมื่อ</th>
                        <th style="text-align: right;">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($devices as $d)
                        <tr>
                            <td>
                                <div style="font-weight: 600;">{{ $d->user?->name ?? 'ไม่ระบุ' }}</div>
                                <div style="font-size: 0.8125rem; color: #64748b;">รหัส: {{ $d->user?->employee_code ?? '-' }}</div>
                            </td>
                            <td>
                                @if($d->user?->branch)
                                    <span class="badge badge-blue">{{ $d->user->branch->name }}</span>
                                @else
                                    <span class="badge badge-gray">ส่วนกลาง/แอดมิน</span>
                                @endif
                            </td>
                            <td>
                                <code style="background: #f1f5f9; padding: 0.2rem 0.4rem; border-radius: 0.25rem; font-size: 0.8125rem;">{{ $d->device_uid }}</code>
                            </td>
                            <td>
                                <span class="badge badge-gray" style="text-transform: uppercase;">{{ $d->platform?->value ?? (string)$d->platform }}</span>
                            </td>
                            <td>
                                @if($d->is_approved)
                                    <span class="badge badge-green">✓ อนุมัติแล้ว</span>
                                @else
                                    <span class="badge badge-amber">⏳ รออนุมัติ</span>
                                @endif
                            </td>
                            <td>{{ $d->last_seen_at ? $d->last_seen_at->format('Y-m-d H:i') : '-' }}</td>
                            <td>{{ $d->created_at ? $d->created_at->format('Y-m-d') : '-' }}</td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 0.35rem; align-items: center;">
                                    @if(!$d->is_approved)
                                        <form method="POST" action="{{ route('admin.devices.approve', $d->id) }}" onsubmit="return confirm('ยืนยันอนุมัติอุปกรณ์นี้สำหรับ {{ $d->user?->name }}? (หากมีเครื่องอื่นของพนักงานคนนี้ ระบบจะปลดอนุมัติเครื่องเก่าอัตโนมัติ)');">
                                            @csrf
                                            <button type="submit" class="btn btn-green btn-sm">อนุมัติ</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.devices.revoke', $d->id) }}" onsubmit="return confirm('ยืนยันเพิกถอนสิทธิ์อุปกรณ์นี้? พนักงานจะไม่สามารถลงเวลาผ่านเครื่องนี้ได้');">
                                            @csrf
                                            <button type="submit" class="btn btn-amber btn-sm">เพิกถอน</button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('admin.devices.destroy', $d->id) }}" onsubmit="return confirm('ยืนยันลบอุปกรณ์นี้ออกจากระบบถาวร?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-red btn-sm" style="background: #fee2e2; color: #dc2626;">ลบ</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 2rem; color: #94a3b8;">
                                ไม่พบรายการอุปกรณ์พนักงานตามเงื่อนไขที่เลือก
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div style="margin-top: 1rem;">
                {{ $devices->links() }}
            </div>
        </div>
    </div>
</body>
</html>

