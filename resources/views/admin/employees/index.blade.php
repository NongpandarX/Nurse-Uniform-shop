<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการพนักงาน — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: #0f172a; color: #f8fafc; padding: 1.5rem; display: flex; flex-direction: column; }
        .sidebar h2 { font-size: 1.125rem; font-weight: 700; color: #38bdf8; margin-bottom: 2rem; }
        .sidebar a { color: #94a3b8; text-decoration: none; padding: 0.625rem 0.75rem; border-radius: 0.375rem; display: block; margin-bottom: 0.375rem; font-size: 0.9375rem; }
        .sidebar a.active, .sidebar a:hover { background: #1e293b; color: white; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .btn-logout { background: none; border: none; color: #ef4444; cursor: pointer; padding: 0.5rem 0; font-size: 0.875rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.35rem; background: #0284c7; color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.875rem; font-weight: 500; border: none; cursor: pointer; }
        .btn:hover { background: #0369a1; }
        .btn-sm { padding: 0.3rem 0.6rem; font-size: 0.8rem; border-radius: 0.25rem; }
        .btn-gray { background: #e2e8f0; color: #334155; }
        .btn-gray:hover { background: #cbd5e1; }
        .btn-amber { background: #f59e0b; color: white; }
        .btn-amber:hover { background: #d97706; }
        .btn-red { background: #ef4444; color: white; }
        .btn-red:hover { background: #dc2626; }
        .btn-green { background: #10b981; color: white; }
        .btn-green:hover { background: #059669; }
        .table-container { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 2rem; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        th, td { padding: 0.75rem; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; }
        .badge { display: inline-block; padding: 0.2rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-red { background: #fee2e2; color: #dc2626; }
        .badge-blue { background: #e0f2fe; color: #0284c7; }
        .alert-success { background: #dcfce7; color: #166534; padding: 0.875rem 1rem; border-radius: 0.5rem; border: 1px solid #86efac; margin-bottom: 1.5rem; font-size: 0.875rem; }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'employees'])

    <div class="main">
        <div class="header">
            <div>
                <h1 style="font-size: 1.75rem; font-weight: 700;">จัดการบัญชีพนักงาน</h1>
                <p style="color: #64748b; font-size: 0.875rem;">เพิ่มและจัดการบัญชีพนักงานประจำสาขา (สิทธิ์ employee เท่านั้น)</p>
            </div>
            <div>
                <a href="{{ route('admin.employees.create') }}" class="btn">
                    ➕ เพิ่มพนักงานใหม่
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert-success">
                ✅ {{ session('success') }}
            </div>
        @endif

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>รหัสพนักงาน</th>
                        <th>ชื่อ-นามสกุล</th>
                        <th>เบอร์โทรศัพท์</th>
                        <th>สาขาประจำ</th>
                        <th>บทบาท</th>
                        <th>สถานะ</th>
                        <th style="text-align: right;">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $emp)
                        <tr>
                            <td><strong>{{ $emp->employee_code }}</strong></td>
                            <td>{{ $emp->name }}</td>
                            <td>{{ $emp->phone ?? '-' }}</td>
                            <td>
                                @if($emp->branch)
                                    <span class="badge badge-blue">{{ $emp->branch->name }}</span>
                                @else
                                    <span style="color: #94a3b8;">ยังไม่ผูกสาขา</span>
                                @endif
                            </td>
                            <td><span class="badge" style="background: #f1f5f9; color: #475569;">พนักงานประจำ (Employee)</span></td>
                            <td>
                                @if($emp->is_active)
                                    <span class="badge badge-green">เปิดใช้งาน</span>
                                @else
                                    <span class="badge badge-red">ระงับการใช้งาน</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 0.35rem; align-items: center;">
                                    <a href="{{ route('admin.employees.edit', $emp->id) }}" class="btn btn-sm btn-gray">✏️ แก้ไข</a>

                                    <form method="POST" action="{{ route('admin.employees.toggle-active', $emp->id) }}" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $emp->is_active ? 'btn-red' : 'btn-green' }}" onclick="return confirm('ยืนยันการเปลี่ยนสถานะของ {{ $emp->name }}?')">
                                            {{ $emp->is_active ? '🔒 ปิดบัญชี' : '🔓 เปิดบัญชี' }}
                                        </button>
                                    </form>

                                    <button type="button" class="btn btn-sm btn-amber" onclick="promptResetPassword('{{ $emp->id }}', '{{ $emp->name }}')">
                                        🔑 รีเซ็ตรหัส
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                ยังไม่มีข้อมูลพนักงานในระบบ
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div style="margin-top: 1.5rem;">
                {{ $employees->links() }}
            </div>
        </div>
    </div>

    <!-- ฟอร์มรีเซ็ตรหัสผ่านแบบซ่อน (ใช้ร่วมกับ JS Prompt) -->
    <form id="resetPasswordForm" method="POST" action="" style="display: none;">
        @csrf
        <input type="hidden" name="password" id="resetPasswordInput">
    </form>

    <script>
        function promptResetPassword(empId, empName) {
            const newPassword = prompt(`กรุณากรอกรหัสผ่านใหม่สำหรับ ${empName} (อย่างน้อย 6 ตัวอักษร):`);
            if (newPassword && newPassword.length >= 6) {
                const form = document.getElementById('resetPasswordForm');
                form.action = `/admin/employees/${empId}/reset-password`;
                document.getElementById('resetPasswordInput').value = newPassword;
                form.submit();
            } else if (newPassword !== null) {
                alert('รหัสผ่านต้องมีความยาวอย่างน้อย 6 ตัวอักษร');
            }
        }
    </script>
</body>
</html>

