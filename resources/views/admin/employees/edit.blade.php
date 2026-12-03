<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขข้อมูลพนักงาน — ร้านชุดพยาบาล มินลดา</title>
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
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">แก้ไขข้อมูลพนักงาน</h1>
                <p class="mt-1 text-sm text-slate-500">แก้ไขชื่อ เบอร์โทรศัพท์ หรือย้ายสาขาประจำของ {{ $employee->name }}</p>
            </div>
            <a href="{{ route('admin.employees.index') }}" class="btn-secondary shrink-0">กลับไปหน้ารายชื่อ</a>
        </div>

        <section class="pos-card p-5 sm:p-6 max-w-2xl">
            <form method="POST" action="{{ route('admin.employees.update', $employee->id) }}" class="space-y-4" id="editEmployeeForm">
                @csrf
                @method('PUT')

                <div>
                    <label for="employee_code" class="block text-sm font-semibold text-slate-700 mb-1.5">รหัสพนักงาน (ไม่สามารถแก้ไขได้)</label>
                    <input type="text" class="pos-input bg-slate-100 text-slate-500 cursor-not-allowed" id="employee_code" value="{{ $employee->employee_code }}" disabled>
                </div>

                <div>
                    <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">ชื่อ-นามสกุล <span class="text-rose-600">*</span></label>
                    <input type="text" class="pos-input" id="name" name="name" value="{{ old('name', $employee->name) }}" required>
                    @error('name') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="phone" class="block text-sm font-semibold text-slate-700">เบอร์โทรศัพท์ (10 หลัก · ใช้เช็คชื่อ GPS ได้) <span class="text-rose-600">*</span></label>
                        <span id="phoneDigitCounter" class="text-xs font-semibold num text-slate-500">0/10 หลัก</span>
                    </div>
                    <input type="tel"
                           inputmode="numeric"
                           maxlength="10"
                           minlength="10"
                           pattern="[0-9]{10}"
                           title="กรุณากรอกเบอร์โทรศัพท์เป็นตัวเลขให้ครบ 10 หลัก (เช่น 0812345678)"
                           class="pos-input num"
                           id="phone"
                           name="phone"
                           placeholder="เช่น 0812345678"
                           value="{{ old('phone', $employee->phone) }}"
                           required>
                    <p id="phoneHint" class="mt-1 text-xs text-slate-500">กรอกเฉพาะตัวเลขให้ครบ 10 หลัก ไม่ต้องใส่ขีด</p>
                    @error('phone') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="branch_id" class="block text-sm font-semibold text-slate-700 mb-1.5">สาขาประจำร้าน <span class="text-rose-600">*</span></label>
                    <select class="pos-input" id="branch_id" name="branch_id" required>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ old('branch_id', $employee->branch_id) == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }} ({{ $branch->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('branch_id') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="pt-2 flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn-primary">บันทึกการแก้ไข</button>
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
            const form = document.getElementById('editEmployeeForm');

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

                if (len === 10) {
                    hint.textContent = 'เบอร์โทรศัพท์ครบ 10 หลักแล้ว';
                    hint.className = 'mt-1 text-xs font-medium text-emerald-600';
                } else {
                    hint.textContent = 'กรอกเฉพาะตัวเลขให้ครบ 10 หลัก ไม่ต้องใส่ขีด';
                    hint.className = 'mt-1 text-xs text-slate-500';
                }
            }

            phoneInput.addEventListener('input', syncPhoneDigits);
            syncPhoneDigits();

            form.addEventListener('submit', function (e) {
                syncPhoneDigits();
                if (!/^[0-9]{10}$/.test(phoneInput.value)) {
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
