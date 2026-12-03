<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการพนักงาน — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'employees'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">จัดการบัญชีพนักงาน</h1>
                <p class="mt-1 text-sm text-slate-500">เพิ่ม แก้ไข ระงับบัญชี และเปลี่ยนรหัสผ่านพนักงานประจำสาขา</p>
            </div>
            <a href="{{ route('admin.employees.create') }}" class="btn-primary shrink-0">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                <span>เพิ่มพนักงานใหม่</span>
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <section class="pos-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3 whitespace-nowrap">รหัสพนักงาน</th>
                            <th class="px-5 py-3 whitespace-nowrap">ชื่อ-นามสกุล</th>
                            <th class="px-5 py-3 whitespace-nowrap">เบอร์โทรศัพท์</th>
                            <th class="px-5 py-3 whitespace-nowrap">สาขาประจำ</th>
                            <th class="px-5 py-3 whitespace-nowrap">บทบาท</th>
                            <th class="px-5 py-3 whitespace-nowrap">สถานะ</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($employees as $emp)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 font-bold text-slate-900 whitespace-nowrap num">{{ $emp->employee_code }}</td>
                                <td class="px-5 py-3.5 font-semibold text-slate-900 whitespace-nowrap">{{ $emp->name }}</td>
                                <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap num">{{ $emp->phone ?? '-' }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($emp->branch)
                                        <span class="badge-info">{{ $emp->branch->name }}</span>
                                    @else
                                        <span class="text-slate-400">ยังไม่ผูกสาขา</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-neutral">พนักงานประจำ</span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($emp->is_active)
                                        <span class="badge-ok">เปิดใช้งาน</span>
                                    @else
                                        <span class="badge-err">ระงับการใช้งาน</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.employees.edit', $emp->id) }}" class="btn-secondary py-1.5 px-2.5 text-xs">แก้ไข</a>

                                        <form method="POST" action="{{ route('admin.employees.toggle-active', $emp->id) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="{{ $emp->is_active ? 'btn-danger' : 'btn-success' }} py-1.5 px-2.5 text-xs"
                                                    onclick="return confirm('ยืนยันการเปลี่ยนสถานะของ {{ $emp->name }}?')">
                                                {{ $emp->is_active ? 'ปิดบัญชี' : 'เปิดบัญชี' }}
                                            </button>
                                        </form>

                                        <button type="button"
                                                class="inline-flex items-center gap-1 justify-center rounded-lg border border-brand-200 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-brand-800 hover:bg-sky-100 transition"
                                                data-emp-id="{{ $emp->id }}"
                                                data-emp-name="{{ $emp->name }}"
                                                data-emp-code="{{ $emp->employee_code }}"
                                                data-action="{{ route('admin.employees.reset-password', $emp->id) }}"
                                                onclick="openChangePasswordModal(this)">
                                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                            <span>เปลี่ยนรหัสผ่าน</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-400">
                                    ยังไม่มีข้อมูลพนักงานในระบบ
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($employees->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/60">
                    {{ $employees->links() }}
                </div>
            @endif
        </section>
    </main>

    {{-- Change Employee Password Modal --}}
    <div id="changePasswordModal"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="changePasswordModalTitle">
        <div class="w-full max-w-md rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="changePasswordModalTitle" class="text-base font-bold text-slate-900">เปลี่ยนรหัสผ่านพนักงาน</h2>
                    <p id="changePasswordEmpMeta" class="mt-0.5 text-xs text-slate-500 truncate"></p>
                </div>
                <button type="button"
                        onclick="closeChangePasswordModal()"
                        aria-label="ปิดหน้าต่าง"
                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>

            <form id="changePasswordForm" method="POST" action="" class="p-5 space-y-4">
                @csrf

                <div>
                    <label for="modalNewPassword" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        รหัสผ่านใหม่ <span class="text-rose-600">*</span>
                    </label>
                    <div class="relative">
                        <input type="password"
                               id="modalNewPassword"
                               name="password"
                               minlength="6"
                               required
                               autocomplete="new-password"
                               placeholder="กรอกรหัสผ่านใหม่อย่างน้อย 6 ตัวอักษร"
                               class="pos-input pr-11">
                        <button type="button"
                                onclick="toggleInputVisibility('modalNewPassword', this)"
                                aria-label="แสดงหรือซ่อนรหัสผ่าน"
                                class="absolute inset-y-0 right-0 px-3 inline-flex items-center text-slate-400 hover:text-slate-700">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="modalConfirmPassword" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        ยืนยันรหัสผ่านใหม่ <span class="text-rose-600">*</span>
                    </label>
                    <div class="relative">
                        <input type="password"
                               id="modalConfirmPassword"
                               name="password_confirmation"
                               minlength="6"
                               required
                               autocomplete="new-password"
                               placeholder="กรอกรหัสผ่านใหม่อีกครั้ง"
                               class="pos-input pr-11">
                        <button type="button"
                                onclick="toggleInputVisibility('modalConfirmPassword', this)"
                                aria-label="แสดงหรือซ่อนยืนยันรหัสผ่าน"
                                class="absolute inset-y-0 right-0 px-3 inline-flex items-center text-slate-400 hover:text-slate-700">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <p id="modalPasswordFeedback" class="hidden text-xs font-semibold text-rose-600"></p>

                <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                    <button type="button" onclick="closeChangePasswordModal()" class="btn-secondary w-full sm:w-auto">ยกเลิก</button>
                    <button type="submit" id="modalPasswordSubmitBtn" class="btn-primary w-full sm:w-auto">บันทึกรหัสผ่านใหม่</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modalEl = document.getElementById('changePasswordModal');
        const formEl = document.getElementById('changePasswordForm');
        const empMetaEl = document.getElementById('changePasswordEmpMeta');
        const newPassEl = document.getElementById('modalNewPassword');
        const confirmPassEl = document.getElementById('modalConfirmPassword');
        const feedbackEl = document.getElementById('modalPasswordFeedback');

        function openChangePasswordModal(btn) {
            formEl.action = btn.dataset.action;
            empMetaEl.textContent = `${btn.dataset.empName} (รหัส: ${btn.dataset.empCode})`;
            newPassEl.value = '';
            confirmPassEl.value = '';
            newPassEl.type = 'password';
            confirmPassEl.type = 'password';
            feedbackEl.textContent = '';
            feedbackEl.classList.add('hidden');

            modalEl.classList.remove('hidden');
            modalEl.classList.add('flex');
            setTimeout(() => newPassEl.focus(), 50);
        }

        function closeChangePasswordModal() {
            modalEl.classList.add('hidden');
            modalEl.classList.remove('flex');
        }

        function toggleInputVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.classList.toggle('text-brand-700', isHidden);
        }

        function validateModalPasswords() {
            const pw = newPassEl.value;
            const confirm = confirmPassEl.value;

            if (pw.length > 0 && pw.length < 6) {
                feedbackEl.textContent = 'รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 6 ตัวอักษร';
                feedbackEl.classList.remove('hidden');
                return false;
            }
            if (confirm.length > 0 && pw !== confirm) {
                feedbackEl.textContent = 'รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน';
                feedbackEl.classList.remove('hidden');
                return false;
            }
            feedbackEl.textContent = '';
            feedbackEl.classList.add('hidden');
            return true;
        }

        newPassEl.addEventListener('input', validateModalPasswords);
        confirmPassEl.addEventListener('input', validateModalPasswords);

        formEl.addEventListener('submit', function (e) {
            if (newPassEl.value.length < 6) {
                e.preventDefault();
                feedbackEl.textContent = 'รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 6 ตัวอักษร';
                feedbackEl.classList.remove('hidden');
                newPassEl.focus();
                return;
            }
            if (newPassEl.value !== confirmPassEl.value) {
                e.preventDefault();
                feedbackEl.textContent = 'รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน';
                feedbackEl.classList.remove('hidden');
                confirmPassEl.focus();
            }
        });

        modalEl.addEventListener('click', function (e) {
            if (e.target === modalEl) closeChangePasswordModal();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modalEl.classList.contains('hidden')) {
                closeChangePasswordModal();
            }
        });
    </script>
</body>
</html>
