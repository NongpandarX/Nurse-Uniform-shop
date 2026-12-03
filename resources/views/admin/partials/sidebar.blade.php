{{-- resources/views/admin/partials/sidebar.blade.php --}}
@php
    $active = $active ?? '';
    $navLink = function (string $key) use ($active): string {
        return $active === $key
            ? 'flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-semibold bg-white/15 text-white'
            : 'flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium text-slate-300 hover:bg-white/10 hover:text-white transition';
    };
@endphp

<aside id="adminSidebarComponent" class="print:hidden w-full lg:w-64 lg:shrink-0 bg-[#0f2942] text-slate-100 sticky top-0 z-40 lg:h-screen flex flex-col border-b lg:border-b-0 lg:border-r border-slate-800/40">
    {{-- Header + Mobile 3-line Hamburger Button --}}
    <div class="px-4 h-14 lg:h-16 flex items-center justify-between gap-2 border-b border-white/10 shrink-0">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
            <img src="{{ asset('images/logo.png') }}" alt="ร้านชุดพยาบาล มินลดา" class="w-8 h-8 rounded-lg object-contain bg-white p-0.5 shrink-0">
            <div class="min-w-0">
                <div class="text-sm font-bold text-white leading-tight truncate">ร้านชุดพยาบาล มินลดา</div>
                <div class="text-[11px] text-sky-200/80 leading-tight truncate">ระบบผู้ดูแลร้าน</div>
            </div>
        </a>

        <button type="button"
                id="mobileMenuToggleBtn"
                aria-label="เปิดเมนูนำทาง"
                aria-expanded="false"
                class="lg:hidden inline-flex flex-col justify-center items-center gap-[5px] w-10 h-10 rounded-lg bg-white/10 border border-white/15 hover:bg-white/20 transition shrink-0">
            <span class="hamburger-bar block w-5 h-[2px] bg-white rounded-full transition-transform duration-200"></span>
            <span class="hamburger-bar block w-5 h-[2px] bg-white rounded-full transition-opacity duration-200"></span>
            <span class="hamburger-bar block w-5 h-[2px] bg-white rounded-full transition-transform duration-200"></span>
        </button>
    </div>

    {{-- Navigation Drawer --}}
    <nav id="sidebarNavContainer" class="hidden lg:flex flex-col flex-1 overflow-y-auto px-3 py-3 space-y-4 max-h-[calc(100vh-3.5rem)] lg:max-h-none bg-[#0f2942]">
        <div class="space-y-0.5">
            <div class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">ภาพรวมและการขาย</div>
            <a href="{{ route('admin.dashboard') }}" class="{{ $navLink('dashboard') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                <span>แดชบอร์ด</span>
            </a>
            <a href="{{ route('admin.sales.index') }}" class="{{ $navLink('sales') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><line x1="12" x2="12" y1="20" y2="10"/><line x1="18" x2="18" y1="20" y2="4"/><line x1="6" x2="6" y1="20" y2="16"/></svg>
                <span>สรุปยอดขาย 4 สาขา</span>
            </a>
        </div>

        <div class="space-y-0.5">
            <div class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">สาขาและบุคลากร</div>
            <a href="{{ route('admin.branches.index') }}" class="{{ $navLink('branches') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/></svg>
                <span>จัดการสาขา</span>
            </a>
            <a href="{{ route('admin.employees.index') }}" class="{{ $navLink('employees') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>พนักงาน</span>
            </a>
            <a href="{{ route('admin.devices.index') }}" class="{{ $navLink('devices') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/></svg>
                <span>เครื่องพนักงาน</span>
            </a>
            <a href="{{ route('admin.attendances.index') }}" class="{{ $navLink('attendances') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>บันทึกเข้า-ออกงาน</span>
            </a>
        </div>

        <div class="space-y-0.5">
            <div class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">สินค้าและสต็อก</div>
            <a href="{{ route('admin.products.index') }}" class="{{ $navLink('products') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg>
                <span>สินค้าและราคาไซส์</span>
            </a>
            <a href="{{ route('admin.stock.index') }}" class="{{ $navLink('stock') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                <span>สต็อกสินค้า</span>
            </a>
            <a href="{{ route('admin.stock-counts.index') }}" class="{{ $navLink('stock-counts') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/></svg>
                <span>รายงานนับสต็อก</span>
            </a>
            <a href="{{ route('admin.checklist-templates.index') }}" class="{{ $navLink('checklist-templates') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/></svg>
                <span>แม่แบบเช็คลิสต์</span>
            </a>
            <a href="{{ route('admin.checklist-reviews.index') }}" class="{{ $navLink('checklist-reviews') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <span>รีวิวเช็คลิสต์</span>
            </a>
            <a href="{{ route('admin.closings.index') }}" class="{{ $navLink('closings') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 20V6a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v14"/><path d="M2 20h20"/><path d="M14 12v.01"/></svg>
                <span>รายการปิดร้าน</span>
            </a>
            <a href="{{ route('admin.settings.edit') }}" class="{{ $navLink('settings') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
                <span>ตั้งค่าระบบ</span>
            </a>
            <a href="{{ route('admin.password.edit') }}" class="{{ $navLink('admin-password') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span>เปลี่ยนรหัสผ่านแอดมิน</span>
            </a>
        </div>

        <div class="space-y-0.5 pt-2 border-t border-white/10">
            <div class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">หน้าปฏิบัติงานหน้าร้าน</div>
            <a href="{{ route('pos.index') }}" class="{{ $navLink('pos') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                <span>ขายหน้าร้าน (POS)</span>
            </a>
            <a href="{{ route('staff.stock.index') }}" class="{{ $navLink('staff-stock') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                <span>อัปเดตสต็อกหน้าร้าน</span>
            </a>
            <a href="{{ route('test.checkin') }}" class="{{ $navLink('checkin') }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                <span>เช็คชื่อพนักงาน (GPS)</span>
            </a>
        </div>

        {{-- Footer User + Logout --}}
        <div class="mt-auto pt-3 border-t border-white/10 px-2 pb-2 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-xs font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                <div class="text-[11px] text-slate-400 truncate">{{ auth()->user()->employee_code }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1.5 text-xs font-semibold text-rose-200 hover:bg-rose-500/20 hover:text-white transition">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                    <span>ออก</span>
                </button>
            </form>
        </div>
    </nav>
</aside>

<script>
    (function () {
        const toggleBtn = document.getElementById('mobileMenuToggleBtn');
        const navContainer = document.getElementById('sidebarNavContainer');

        if (toggleBtn && navContainer) {
            const bars = toggleBtn.querySelectorAll('.hamburger-bar');
            const setOpen = (open) => {
                navContainer.classList.toggle('hidden', !open);
                navContainer.classList.toggle('flex', open);
                toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (bars.length === 3) {
                    bars[0].style.transform = open ? 'translateY(7px) rotate(45deg)' : '';
                    bars[1].style.opacity = open ? '0' : '1';
                    bars[2].style.transform = open ? 'translateY(-7px) rotate(-45deg)' : '';
                }
            };

            let isOpen = false;
            toggleBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                isOpen = !isOpen;
                setOpen(isOpen);
            });

            document.addEventListener('click', function (e) {
                if (isOpen && !toggleBtn.contains(e.target) && !navContainer.contains(e.target)) {
                    isOpen = false;
                    setOpen(false);
                }
            });
        }
    })();
</script>
