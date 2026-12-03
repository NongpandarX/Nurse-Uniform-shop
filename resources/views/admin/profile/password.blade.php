<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เปลี่ยนรหัสผ่านแอดมิน — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'admin-password'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="max-w-xl">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">เปลี่ยนรหัสผ่านแอดมิน</h1>
            <p class="mt-1 text-sm text-slate-500">อัปเดตรหัสผ่านสำหรับบัญชีผู้ดูแลระบบของคุณเพื่อความปลอดภัย</p>
        </div>

        @if(session('success'))
            <div class="max-w-xl rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <section class="pos-card p-5 sm:p-6 max-w-xl space-y-5">
            <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-xs font-medium text-slate-500">บัญชีที่กำลังใช้งาน</div>
                    <div class="text-sm font-bold text-slate-900 truncate">{{ auth()->user()->name }}</div>
                </div>
                <span class="badge-info num shrink-0">{{ auth()->user()->employee_code }}</span>
            </div>

            <form method="POST" action="{{ route('admin.password.update') }}" class="space-y-4" id="adminPasswordForm">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        รหัสผ่านปัจจุบัน <span class="text-rose-600">*</span>
                    </label>
                    <div class="relative">
                        <input type="password"
                               id="current_password"
                               name="current_password"
                               required
                               autocomplete="current-password"
                               placeholder="กรอกรหัสผ่านปัจจุบัน"
                               class="pos-input pr-11">
                        <button type="button"
                                onclick="togglePass('current_password', this)"
                                aria-label="แสดงหรือซ่อนรหัสผ่านปัจจุบัน"
                                class="absolute inset-y-0 right-0 px-3 inline-flex items-center text-slate-400 hover:text-slate-700">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    @error('current_password')
                        <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        รหัสผ่านใหม่ <span class="text-rose-600">*</span>
                    </label>
                    <div class="relative">
                        <input type="password"
                               id="password"
                               name="password"
                               minlength="6"
                               required
                               autocomplete="new-password"
                               placeholder="กรอกรหัสผ่านใหม่อย่างน้อย 6 ตัวอักษร"
                               class="pos-input pr-11">
                        <button type="button"
                                onclick="togglePass('password', this)"
                                aria-label="แสดงหรือซ่อนรหัสผ่านใหม่"
                                class="absolute inset-y-0 right-0 px-3 inline-flex items-center text-slate-400 hover:text-slate-700">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        ยืนยันรหัสผ่านใหม่ <span class="text-rose-600">*</span>
                    </label>
                    <div class="relative">
                        <input type="password"
                               id="password_confirmation"
                               name="password_confirmation"
                               minlength="6"
                               required
                               autocomplete="new-password"
                               placeholder="กรอกรหัสผ่านใหม่อีกครั้ง"
                               class="pos-input pr-11">
                        <button type="button"
                                onclick="togglePass('password_confirmation', this)"
                                aria-label="แสดงหรือซ่อนยืนยันรหัสผ่านใหม่"
                                class="absolute inset-y-0 right-0 px-3 inline-flex items-center text-slate-400 hover:text-slate-700">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <p id="confirmFeedback" class="hidden mt-1.5 text-xs font-semibold text-rose-600"></p>
                </div>

                <div class="pt-2 flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn-primary px-5">บันทึกรหัสผ่านใหม่</button>
                    <a href="{{ route('admin.dashboard') }}" class="btn-secondary">ยกเลิก</a>
                </div>
            </form>
        </section>
    </main>

    <script>
        function togglePass(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.classList.toggle('text-brand-700', show);
        }

        (function () {
            const form = document.getElementById('adminPasswordForm');
            const pass = document.getElementById('password');
            const confirm = document.getElementById('password_confirmation');
            const feedback = document.getElementById('confirmFeedback');

            function checkMatch() {
                if (confirm.value.length > 0 && pass.value !== confirm.value) {
                    feedback.textContent = 'รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน';
                    feedback.classList.remove('hidden');
                    return false;
                }
                feedback.textContent = '';
                feedback.classList.add('hidden');
                return true;
            }

            pass.addEventListener('input', checkMatch);
            confirm.addEventListener('input', checkMatch);

            form.addEventListener('submit', function (e) {
                if (pass.value !== confirm.value) {
                    e.preventDefault();
                    checkMatch();
                    confirm.focus();
                }
            });
        })();
    </script>
</body>
</html>
