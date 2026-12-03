<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <main class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        {{-- Left Brand Panel --}}
        <section class="lg:col-span-5 bg-[#0f2942] text-white px-6 py-8 sm:px-10 lg:px-12 lg:py-12 flex flex-col justify-between border-b lg:border-b-0 lg:border-r border-slate-800" aria-label="ร้านชุดพยาบาล มินลดา">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="ร้านชุดพยาบาล มินลดา" class="w-11 h-11 rounded-xl object-contain bg-white p-1 shrink-0">
                <div class="min-w-0">
                    <div class="text-base font-bold text-white leading-tight">ร้านชุดพยาบาล มินลดา</div>
                    <div class="text-xs text-sky-200/80">Minlada Nurse Shop POS</div>
                </div>
            </div>

            <div class="my-8 lg:my-0 max-w-md">
                <p class="text-xs font-semibold uppercase tracking-widest text-sky-300 mb-3">ระบบจัดการร้านและจุดขายหน้าร้าน</p>
                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold leading-snug tracking-tight text-white">
                    จัดการการขาย สต็อก และเวลาทำงานทั้ง 4 สาขา
                </h1>
                <p class="mt-3 text-sm sm:text-base text-slate-300 leading-relaxed">
                    ขายหน้าร้านพร้อมคิวอาร์พร้อมเพย์ล็อคยอด อัปเดตสต็อก และตรวจสอบเวลาเข้า-ออกงานผ่านพิกัดร้านได้ในระบบเดียว
                </p>
            </div>

            <div class="hidden lg:flex items-center justify-between text-xs text-slate-400 pt-6 border-t border-white/10">
                <span>สาขาขอนแก่น · ร้อยเอ็ด · กาฬสินธุ์ · นครราชสีมา</span>
            </div>
        </section>

        {{-- Right Login Form Panel --}}
        <section class="lg:col-span-7 flex items-center justify-center p-5 sm:p-8 lg:p-12">
            <div class="w-full max-w-md pos-card p-6 sm:p-8">
                <div class="mb-6">
                    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">เข้าสู่ระบบ</h2>
                    <p class="mt-1 text-sm text-slate-500">กรอกรหัสพนักงานและรหัสผ่านเพื่อเข้าใช้งาน</p>
                </div>

                <form method="POST" action="{{ route('login') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="employee_code" class="block text-sm font-semibold text-slate-700 mb-1.5">รหัสพนักงาน</label>
                        <input type="text"
                               id="employee_code"
                               name="employee_code"
                               value="{{ old('employee_code') }}"
                               required
                               autofocus
                               autocomplete="username"
                               placeholder="เช่น KKC-001 หรือ ADMIN-001"
                               class="pos-input">
                        @error('employee_code')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">รหัสผ่าน</label>
                        <input type="password"
                               id="password"
                               name="password"
                               required
                               autocomplete="current-password"
                               placeholder="กรอกรหัสผ่าน"
                               class="pos-input">
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn-primary w-full py-3 text-base">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>
                        <span>เข้าสู่ระบบ</span>
                    </button>
                </form>

                <div class="mt-6 pt-5 border-t border-slate-200">
                    <p class="text-xs text-slate-500 leading-relaxed">
                        ใช้บัญชีพนักงานหรือผู้ดูแลระบบที่ได้รับจากทางร้าน หากต้องการลงเวลาเข้า-ออกงานด่วนสามารถไปที่หน้าเช็คชื่อได้โดยตรง
                    </p>
                    <a href="{{ route('test.checkin') }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800 hover:underline">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>ไปหน้าเช็คชื่อเข้า-ออกงาน (GPS)</span>
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
