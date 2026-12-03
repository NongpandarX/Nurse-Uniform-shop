<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เพิ่มพนักงานใหม่ — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'employees'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 max-w-2xl">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">เพิ่มพนักงานใหม่</h1>
                <p class="mt-1 text-sm text-slate-500">สร้างบัญชีพนักงานประจำสาขาสำหรับเข้าใช้งาน POS, อัปเดตสต็อก และเช็คชื่อ GPS</p>
            </div>
            <a href="{{ route('admin.employees.index') }}" class="btn-secondary shrink-0">กลับไปหน้ารายชื่อ</a>
        </div>

        <section class="pos-card p-5 sm:p-6 max-w-2xl space-y-5">
            <div class="rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-xs sm:text-sm text-sky-900">
                <strong>ข้อกำหนดสิทธิ์ผู้ใช้:</strong> หน้านี้ใช้สำหรับสร้างบัญชีพนักงาน (Employee) เท่านั้น โดยพนักงานทุกคนจะต้องผูกกับสาขาประจำร้าน 1 สาขาเสมอ
            </div>

            <form method="POST" action="{{ route('admin.employees.store') }}" class="space-y-4" id="createEmployeeForm">
                @csrf

                <div>
                    <label for="employee_code" class="block text-sm font-semibold text-slate-700 mb-1.5">รหัสพนักงาน <span class="text-rose-600">*</span></label>
                    <input type="text" class="pos-input" id="employee_code" name="employee_code" value="{{ old('employee_code') }}" placeholder="เช่น KKC-002, NMA-002, UBP-002" required>
                    @error('employee_code') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">ชื่อ-นามสกุล <span class="text-rose-600">*</span></label>
                    <input type="text" class="pos-input" id="name" name="name" value="{{ old('name') }}" placeholder="เช่น น.ส. วาสนา ใจงาม" required>
                    @error('name') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="phone" class="block text-sm font-semibold text-slate-700">เบอร์โทรศัพท์ (10 หลัก · ใช้เช็คชื่อ GPS ได้)</label>
                        <span id="phoneDigitCounter" class="text-xs font-semibold num text-slate-500">0/10 หลัก</span>
                    </div>
                    <input type="tel"
                           inputmode="numeric"
                           maxlength="10"
                           pattern="[0-9]{10}"
                           title="กรุณากรอกเบอร์โทรศัพท์เป็นตัวเลขให้ครบ 10 หลัก (เช่น 0812345678)"
                           class="pos-input num"
                           id="phone"
                           name="phone"
                           value="{{ old('phone') }}"
                           placeholder="เช่น 0812345678">
                    <p id="phoneHint" class="mt-1 text-xs text-slate-500">หากกรอกเบอร์โทรศัพท์ กรุณาใส่ตัวเลขให้ครบ 10 หลัก</p>
                    @error('phone') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="branch_id" class="block text-sm font-semibold text-slate-700 mb-1.5">สาขาประจำร้าน <span class="text-rose-600">*</span></label>
                    <select class="pos-input" id="branch_id" name="branch_id" required>
                        <option value="">-- กรุณาเลือกสาขา --</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }} ({{ $branch->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('branch_id') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">รหัสผ่านเริ่มต้น <span class="text-rose-600">*</span></label>
                    <input type="password" class="pos-input" id="password" name="password" minlength="6" placeholder="อย่างน้อย 6 ตัวอักษร" required>
                    @error('password') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="pt-2 flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn-primary">บันทึกบัญชีพนักงาน</button>
                    <a href="{{ route('admin.employees.index') }}" class="btn-secondary">ยกเลิก</a>
                </div>
            </form>
        </section>
    </main>

    <script>
        (function () {
            const phoneInput = document.getElementById('phone');
            const counter = document.getElementById('phoneDigitCounter');
            const hint = document.getElementById('phoneHint');
            const form = document.getElementById('createEmployeeForm');

            function syncPhoneDigits() {
                const digits = phoneInput.value.replace(/\D/g, '').slice(0, 10);
                if (phoneInput.value !== digits) {
                    phoneInput.value = digits;
                }
                const len = digits.length;
                counter.textContent = `${len}/10 หลัก`;
                counter.classList.toggle('text-emerald-600', len === 10);
                counter.classList.toggle('text-rose-600', len > 0 && len !== 10);
                counter.classList.toggle('text-slate-500', len === 0);
            }

            phoneInput.addEventListener('input', syncPhoneDigits);
            syncPhoneDigits();

            form.addEventListener('submit', function (e) {
                syncPhoneDigits();
                if (phoneInput.value.length > 0 && !/^[0-9]{10}$/.test(phoneInput.value)) {
                    e.preventDefault();
                    hint.textContent = 'กรุณากรอกเบอร์โทรศัพท์เป็นตัวเลขให้ครบ 10 หลัก (เช่น 0812345678)';
                    hint.className = 'mt-1 text-xs font-semibold text-rose-600';
                    phoneInput.focus();
                }
            });
        })();
    </script>
</body>
</html>
