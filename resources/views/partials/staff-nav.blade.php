{{-- resources/views/partials/staff-nav.blade.php --}}
@php
    $active = $active ?? '';
    $subtitle = $subtitle ?? 'ระบบปฏิบัติงานหน้าร้าน';
    $showBranchSelector = isset($branches) && isset($currentBranch);
@endphp

<header class="sticky top-0 z-40 w-full bg-white/95 backdrop-blur border-b border-slate-200/90">
    {{-- Row 1: Main Bar --}}
    <div class="max-w-[1520px] mx-auto px-3.5 sm:px-5 h-14 md:h-16 flex items-center justify-between gap-2 md:gap-4">
        {{-- Brand --}}
        <div class="flex items-center gap-2.5 min-w-0 flex-1 md:flex-initial">
            <img src="{{ asset('images/logo.png') }}" alt="ร้านชุดพยาบาล มินลดา" class="w-8 h-8 md:w-9 md:h-9 rounded-lg object-contain border border-slate-200 bg-white p-0.5 shrink-0">
            <div class="min-w-0">
                <div class="text-sm md:text-[15px] font-bold text-slate-900 leading-tight truncate">ร้านชุดพยาบาล มินลดา</div>
                <div class="text-[11px] md:text-xs text-slate-500 leading-tight truncate">{{ $subtitle }}</div>
            </div>
        </div>

        {{-- Desktop Center Tabs --}}
        <nav class="hidden md:flex items-center gap-1 bg-slate-100/90 p-1 rounded-xl border border-slate-200/80" aria-label="เมนูพนักงาน">
            <a href="{{ route('test.checkin') }}"
               class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-sm font-semibold transition {{ $active === 'checkin' ? 'bg-white text-brand-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                <span>เช็คชื่อ GPS</span>
            </a>
            <a href="{{ route('staff.stock.index') }}"
               class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-sm font-semibold transition {{ $active === 'stock' ? 'bg-white text-brand-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                <span>อัปเดตสต็อก</span>
            </a>
            <a href="{{ route('pos.index') }}"
               class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-sm font-semibold transition {{ $active === 'pos' ? 'bg-white text-brand-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                <span>ชำระเงิน POS</span>
            </a>
        </nav>

        {{-- Right Actions --}}
        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
            @if($showBranchSelector)
                <div class="hidden md:inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700">
                    <svg class="w-3.5 h-3.5 text-brand-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/></svg>
                    @auth
                        @if(auth()->user()->isAdmin())
                            <form method="GET" action="{{ $active === 'stock' ? route('staff.stock.index') : route('pos.index') }}" class="inline">
                                <select name="branch_id" onchange="this.form.submit()" aria-label="เลือกสาขา" class="bg-transparent text-xs font-semibold text-slate-800 focus:outline-none cursor-pointer">
                                    @foreach($branches as $b)
                                        <option value="{{ $b->id }}" {{ $currentBranch->id === $b->id ? 'selected' : '' }}>
                                            สาขา{{ $b->name }} ({{ $b->code }})
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        @else
                            <span>สาขา{{ $currentBranch->name }} ({{ $currentBranch->code }})</span>
                        @endif
                    @endauth
                </div>
            @endif

            @auth
                <div class="hidden xl:inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600">
                    <span>{{ auth()->user()->name }}</span>
                    <span class="text-slate-400">({{ auth()->user()->employee_code }})</span>
                </div>

                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100 transition">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                        <span>แอดมิน</span>
                    </a>
                @endif

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 transition">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                        <span class="hidden sm:inline">ออกจากระบบ</span>
                        <span class="sm:hidden">ออก</span>
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-brand-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-800 transition">
                    <span>เข้าสู่ระบบ</span>
                </a>
            @endauth
        </div>
    </div>

    {{-- Row 2 (Mobile Only): Clean Branch & User Sub-strip so nothing overlaps --}}
    @if($showBranchSelector || auth()->check())
        <div class="md:hidden border-t border-slate-100 bg-slate-50 px-3.5 py-1.5 flex items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-1.5 min-w-0 text-slate-700 font-semibold">
                @if($showBranchSelector)
                    <svg class="w-3.5 h-3.5 text-brand-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/></svg>
                    @auth
                        @if(auth()->user()->isAdmin())
                            <form method="GET" action="{{ $active === 'stock' ? route('staff.stock.index') : route('pos.index') }}" class="min-w-0 flex-1">
                                <select name="branch_id" onchange="this.form.submit()" aria-label="เลือกสาขา" class="w-full max-w-[200px] bg-transparent text-xs font-semibold text-slate-800 focus:outline-none truncate">
                                    @foreach($branches as $b)
                                        <option value="{{ $b->id }}" {{ $currentBranch->id === $b->id ? 'selected' : '' }}>
                                            สาขา{{ $b->name }} ({{ $b->code }})
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        @else
                            <span class="truncate">สาขา{{ $currentBranch->name }} ({{ $currentBranch->code }})</span>
                        @endif
                    @endauth
                @elseif(auth()->check())
                    <span class="truncate">{{ auth()->user()->branch ? 'สาขา' . auth()->user()->branch->name : 'ผู้ดูแลระบบกลาง' }}</span>
                @endif
            </div>
            @auth
                <span class="shrink-0 text-[11px] font-medium text-slate-500">{{ auth()->user()->employee_code }}</span>
            @endauth
        </div>
    @endif
</header>

{{-- Mobile Bottom Navigation Bar --}}
<nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-slate-200 grid grid-cols-3 gap-1 px-2 pt-1.5 pb-[calc(0.45rem+env(safe-area-inset-bottom))]" aria-label="เมนูนำทางมือถือ">
    <a href="{{ route('test.checkin') }}"
       class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-lg text-[11px] font-semibold transition {{ $active === 'checkin' ? 'text-brand-700 bg-brand-50' : 'text-slate-500 hover:text-slate-800' }}">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
        <span>เช็คชื่อ GPS</span>
    </a>
    <a href="{{ route('staff.stock.index') }}"
       class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-lg text-[11px] font-semibold transition {{ $active === 'stock' ? 'text-brand-700 bg-brand-50' : 'text-slate-500 hover:text-slate-800' }}">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
        <span>อัปเดตสต็อก</span>
    </a>
    <a href="{{ route('pos.index') }}"
       class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-lg text-[11px] font-semibold transition {{ $active === 'pos' ? 'text-brand-700 bg-brand-50' : 'text-slate-500 hover:text-slate-800' }}">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
        <span>ชำระเงิน POS</span>
    </a>
</nav>
