<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เพิ่มพนักงานใหม่ — ร้านชุดพยาบาล มินลดา</title>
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
        .btn { display: inline-flex; align-items: center; gap: 0.35rem; background: #0284c7; color: white; padding: 0.625rem 1.25rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.9375rem; font-weight: 600; border: none; cursor: pointer; }
        .btn:hover { background: #0369a1; }
        .btn-gray { background: #64748b; color: white; }
        .btn-gray:hover { background: #475569; }
        .card { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 2rem; max-width: 680px; }
        .form-group { margin-bottom: 1.25rem; }
        label { display: block; font-weight: 600; font-size: 0.875rem; color: #334155; margin-bottom: 0.375rem; }
        input[type="text"], input[type="password"], select {
            width: 100%; padding: 0.625rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; font-size: 0.9375rem; background: white;
        }
        input:focus, select:focus { outline: none; border-color: #0284c7; }
        .text-error { color: #dc2626; font-size: 0.8rem; margin-top: 0.25rem; }
        .role-notice { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 0.5rem; padding: 0.75rem 1rem; font-size: 0.875rem; color: #1e40af; margin-bottom: 1.5rem; line-height: 1.5; }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'employees'])

    <div class="main">
        <div class="header">
            <div>
                <h1 style="font-size: 1.75rem; font-weight: 700;">➕ เพิ่มพนักงานใหม่</h1>
                <p style="color: #64748b; font-size: 0.875rem;">สร้างบัญชีพนักงานประจำสาขาสำหรับเข้าใช้งานแอปมือถือและเช็คชื่อ</p>
            </div>
            <div>
                <a href="{{ route('admin.employees.index') }}" class="btn btn-gray">⬅️ กลับไปหน้ารายชื่อ</a>
            </div>
        </div>

        <div class="card">
            <!-- กล่องแจ้งเตือนบทบาท: เฉพาะ Employee เท่านั้น -->
            <div class="role-notice">
                🛡️ <strong>ข้อกำหนดสิทธิ์ผู้ใช้:</strong> หน้านี้ใช้สำหรับสร้าง <strong>บัญชีพนักงาน (Employee) เท่านั้น</strong> โดยพนักงานทุกคนจะต้องผูกกับสาขาประจำร้าน 1 สาขาเสมอ ไม่สามารถสร้างบัญชีผู้ดูแลระบบ (Admin) จากหน้านี้ได้
            </div>

            <form method="POST" action="{{ route('admin.employees.store') }}">
                @csrf

                <div class="form-group">
                    <label for="employee_code">รหัสพนักงาน (Employee Code) <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="employee_code" name="employee_code" value="{{ old('employee_code') }}" placeholder="เช่น KKC-002, NMA-002, UBP-002" required>
                    @error('employee_code') <div class="text-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="name">ชื่อ-นามสกุล <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="เช่น น.ส. วาสนา ใจงาม" required>
                    @error('name') <div class="text-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="phone">เบอร์โทรศัพท์</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" placeholder="เช่น 0812345678">
                    @error('phone') <div class="text-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="branch_id">สาขาประจำร้าน <span style="color: #dc2626;">*</span></label>
                    <select id="branch_id" name="branch_id" required>
                        <option value="">-- กรุณาเลือกสาขา --</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }} ({{ $branch->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('branch_id') <div class="text-error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="password">รหัสผ่านเริ่มต้น <span style="color: #dc2626;">*</span></label>
                    <input type="password" id="password" name="password" placeholder="อย่างน้อย 6 ตัวอักษร" required>
                    @error('password') <div class="text-error">{{ $message }}</div> @enderror
                </div>

                <div style="margin-top: 2rem; display: flex; gap: 0.75rem;">
                    <button type="submit" class="btn">
                        💾 บันทึกบัญชีพนักงาน
                    </button>
                    <a href="{{ route('admin.employees.index') }}" class="btn btn-gray">ยกเลิก</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

