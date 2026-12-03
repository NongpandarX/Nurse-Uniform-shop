<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>อัปเดตสต็อกสินค้า — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900">

    @include('partials.staff-nav', ['active' => 'stock', 'subtitle' => 'รับสต็อกเข้าใหม่และนับยอดสต็อกประจำสาขา'])

    <main class="w-full max-w-[1360px] mx-auto px-3 sm:px-5 py-4 flex-1 space-y-4 pb-32 md:pb-10">
        {{-- KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <button type="button" onclick="setStatusFilter('ALL')" class="pos-card p-3.5 text-left hover:border-brand-300 transition">
                <div class="text-xs font-medium text-slate-500">รายการไซส์ทั้งหมด</div>
                <div class="text-2xl font-bold text-slate-900 mt-1 num">{{ number_format($totalVariants) }}</div>
            </button>
            <div class="pos-card p-3.5">
                <div class="text-xs font-medium text-slate-500 truncate">สต็อกรวม สาขา{{ $currentBranch->name }}</div>
                <div id="kpiTotalUnits" class="text-2xl font-bold text-emerald-700 mt-1 num">{{ number_format($totalUnits) }}</div>
            </div>
            <button type="button" onclick="setStatusFilter('LOW')" class="pos-card p-3.5 text-left hover:border-amber-300 transition">
                <div class="text-xs font-medium text-slate-500">สินค้าใกล้หมด</div>
                <div id="kpiLowCount" class="text-2xl font-bold text-amber-600 mt-1 num">{{ number_format($lowStockCount) }}</div>
            </button>
            <button type="button" onclick="setStatusFilter('OUT')" class="pos-card p-3.5 text-left hover:border-rose-300 transition">
                <div class="text-xs font-medium text-slate-500">สินค้าหมดสต็อก</div>
                <div id="kpiOutCount" class="text-2xl font-bold text-rose-600 mt-1 num">{{ number_format($outOfStockCount) }}</div>
            </button>
        </section>

        {{-- Mode Toggle & Filters --}}
        <section class="pos-card p-3.5 sm:p-4 space-y-3.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-1 rounded-xl bg-slate-100 border border-slate-200/80">
                <button type="button" id="modeReceiveBtn" onclick="setUpdateMode('receive')"
                        class="rounded-lg px-3.5 py-2.5 text-left transition bg-white text-brand-800 shadow-sm ring-1 ring-slate-200/80">
                    <div class="text-sm font-bold">รับสต็อกเข้าใหม่ (+ เพิ่มจำนวน)</div>
                    <div class="text-xs text-slate-500 mt-0.5">เติมเพิ่มจากยอดคงเหลือเดิมเมื่อมีสินค้าเข้าใหม่</div>
                </button>
                <button type="button" id="modeCountBtn" onclick="setUpdateMode('count')"
                        class="rounded-lg px-3.5 py-2.5 text-left transition text-slate-600 hover:text-slate-900">
                    <div class="text-sm font-bold">นับและตั้งยอดสต็อกจริง</div>
                    <div class="text-xs text-slate-500 mt-0.5">กรอกจำนวนที่นับได้จริงบนชั้นวางเพื่อปรับให้ตรงระบบ</div>
                </button>
            </div>

            <div class="flex flex-col sm:flex-row gap-2.5">
                <div class="relative flex-1 min-w-0">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="text" id="stockSearchInput" class="pos-input pl-10"
                           placeholder="ค้นหาชื่อสินค้า หรือรหัส (เช่น กรุงเทพ, กางเกง, TOP-001)..."
                           oninput="filterStockProducts()">
                </div>
                <select id="statusFilterSelect" onchange="filterStockProducts()" class="pos-input sm:w-52 shrink-0">
                    <option value="ALL">สถานะทั้งหมด</option>
                    <option value="LOW_OR_OUT">เฉพาะใกล้หมด / หมดสต็อก</option>
                    <option value="LOW">เฉพาะใกล้หมด</option>
                    <option value="OUT">เฉพาะหมดสต็อก (0)</option>
                </select>
            </div>

            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                <button type="button" data-cat="ALL" onclick="setCategory('ALL', this)" class="cat-pill shrink-0 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-brand-700 text-white">ทั้งหมด</button>
                <button type="button" data-cat="TOP" onclick="setCategory('TOP', this)" class="cat-pill shrink-0 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200">เสื้อพยาบาล</button>
                <button type="button" data-cat="PANTS" onclick="setCategory('PANTS', this)" class="cat-pill shrink-0 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200">กางเกง</button>
                <button type="button" data-cat="SKIRT" onclick="setCategory('SKIRT', this)" class="cat-pill shrink-0 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200">กระโปรง</button>
                <button type="button" data-cat="ACC" onclick="setCategory('ACC', this)" class="cat-pill shrink-0 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200">หมวกและอุปกรณ์เสริม</button>
            </div>
        </section>

        {{-- Product Stock Cards --}}
        <div id="stockProductsList" class="space-y-3.5">
            @foreach($products as $product)
                @php
                    $catGroup = match($product->category?->value ?? (string) $product->category) {
                        'TOP' => 'TOP',
                        'PANTS' => 'PANTS',
                        'SKIRT' => 'SKIRT',
                        default => 'ACC',
                    };
                @endphp
                <section class="product-stock-card pos-card p-3.5 sm:p-4"
                         data-code="{{ $product->code }}"
                         data-name="{{ $product->name }}"
                         data-category="{{ $catGroup }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="badge-info num">{{ $product->code }}</span>
                            <h2 class="text-sm sm:text-base font-bold text-slate-900 truncate">{{ $product->name }}</h2>
                        </div>
                        <span class="badge-neutral">{{ $product->category?->label() ?? $catGroup }}</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach($product->variants as $variant)
                            @php
                                $lv = $stockLevels->get($variant->id);
                                $qty = $lv ? (int) $lv->qty : 0;
                                $minQty = $lv ? (int) $lv->min_qty : ($product->has_sizes ? 7 : 5);
                                $sizeText = $variant->size?->value ?? 'มาตรฐาน';
                                if ($variant->option) {
                                    $sizeText = ($variant->option === 'plus' ? 'พิเศษ ' : '') . $sizeText;
                                }
                                $stStatus = $qty <= 0 ? 'OUT' : ($qty <= $minQty ? 'LOW' : 'OK');
                            @endphp
                            <div id="vbox-{{ $variant->id }}"
                                 class="variant-box rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2 transition min-w-0"
                                 data-variant-id="{{ $variant->id }}"
                                 data-current-qty="{{ $qty }}"
                                 data-min-qty="{{ $minQty }}"
                                 data-status="{{ $stStatus }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-bold text-slate-900">ไซส์ {{ $sizeText }}</span>
                                    <span id="badge-{{ $variant->id }}">
                                        @if($qty <= 0)
                                            <span class="badge-err num">หมด (0)</span>
                                        @elseif($qty <= $minQty)
                                            <span class="badge-warn num">เหลือ {{ $qty }} (ใกล้หมด)</span>
                                        @else
                                            <span class="badge-ok num">คงเหลือ {{ $qty }}</span>
                                        @endif
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-2 text-xs text-slate-500 num">
                                    <span>ราคา {{ number_format($variant->price, 0) }} บาท | ขั้นต่ำ {{ $minQty }}</span>
                                    <strong id="preview-{{ $variant->id }}" class="text-brand-700"></strong>
                                </div>

                                <div class="flex items-center gap-1.5 pt-0.5">
                                    <div class="inline-flex items-center rounded-lg border border-slate-300 bg-white overflow-hidden shrink-0">
                                        <button type="button" onclick="stepInput({{ $variant->id }}, -1)" class="w-8 h-9 flex items-center justify-center text-slate-600 hover:bg-slate-100 font-bold">−</button>
                                        <input type="number" id="input-{{ $variant->id }}" min="0" value="0"
                                               oninput="onQtyInputChange({{ $variant->id }})"
                                               class="w-12 h-9 border-x border-slate-200 text-center text-sm font-semibold text-slate-900 num focus:outline-none">
                                        <button type="button" onclick="stepInput({{ $variant->id }}, 1)" class="w-8 h-9 flex items-center justify-center text-slate-600 hover:bg-slate-100 font-bold">+</button>
                                    </div>
                                    <button type="button" onclick="stepInput({{ $variant->id }}, 5)" class="rounded-lg border border-slate-200 bg-white hover:bg-slate-100 px-2 h-9 text-xs font-semibold text-slate-700 shrink-0 num">+5</button>
                                    <button type="button" onclick="stepInput({{ $variant->id }}, 10)" class="rounded-lg border border-slate-200 bg-white hover:bg-slate-100 px-2 h-9 text-xs font-semibold text-slate-700 shrink-0 num">+10</button>
                                    <button type="button" id="savebtn-{{ $variant->id }}" onclick="saveSingleVariant({{ $variant->id }})"
                                            class="btn-primary flex-1 h-9 py-0 px-2.5 text-xs">
                                        บันทึก
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        {{-- Recent Stock Movements --}}
        <section class="pos-card p-4">
            <h2 class="text-sm font-bold text-slate-900 mb-3">ประวัติการอัปเดตสต็อกล่าสุด (สาขา{{ $currentBranch->name }})</h2>
            <div class="overflow-x-auto -mx-4 sm:mx-0">
                <table class="w-full text-xs sm:text-sm text-left border-collapse min-w-[540px]">
                    <thead>
                        <tr class="border-y border-slate-200 bg-slate-50 text-slate-500">
                            <th class="py-2.5 px-3 font-semibold">เวลา</th>
                            <th class="py-2.5 px-3 font-semibold">สินค้า / ไซส์</th>
                            <th class="py-2.5 px-3 font-semibold">ประเภท</th>
                            <th class="py-2.5 px-3 font-semibold text-right">เปลี่ยน</th>
                            <th class="py-2.5 px-3 font-semibold text-right">คงเหลือใหม่</th>
                            <th class="py-2.5 px-3 font-semibold">ผู้บันทึก</th>
                        </tr>
                    </thead>
                    <tbody id="recentMovementsBody" class="divide-y divide-slate-100">
                        @forelse($recentMovements as $m)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-3 text-slate-500 whitespace-nowrap num">{{ $m->created_at ? $m->created_at->format('d/m H:i') : '-' }}</td>
                                <td class="py-2.5 px-3 font-semibold text-slate-900">{{ $m->variant?->full_name }}</td>
                                <td class="py-2.5 px-3"><span class="badge-info">{{ $m->reason?->label() ?? $m->reason }}</span></td>
                                <td class="py-2.5 px-3 text-right font-bold num {{ $m->qty_change >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $m->qty_change > 0 ? '+' . $m->qty_change : $m->qty_change }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-bold text-slate-900 num">{{ $m->qty_after }}</td>
                                <td class="py-2.5 px-3 text-slate-600">{{ $m->user?->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">ยังไม่มีประวัติการเคลื่อนไหวสต็อก</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    {{-- Floating Bulk Save Bar --}}
    <div id="bulkSaveBar" class="hidden fixed left-3 right-3 sm:left-1/2 sm:right-auto sm:-translate-x-1/2 bottom-[72px] md:bottom-5 z-30 rounded-xl bg-brand-900 text-white px-4 py-3 shadow-xl flex items-center justify-between gap-4 sm:min-w-[340px]">
        <div>
            <div id="bulkCountText" class="text-sm font-bold num">0 รายการ</div>
            <div class="text-xs text-sky-200">ที่กรอกตัวเลขรออัปเดต</div>
        </div>
        <button type="button" onclick="saveAllDirty()" class="rounded-lg bg-emerald-500 hover:bg-emerald-600 px-4 py-2 text-sm font-bold text-white transition shrink-0">
            บันทึกทั้งหมด
        </button>
    </div>

    <div id="toastNotify" class="hidden fixed bottom-20 md:bottom-5 right-4 left-4 md:left-auto z-50 rounded-xl px-4 py-3 text-sm font-semibold shadow-lg border max-w-sm"></div>

    <script>
        const CURRENT_BRANCH_ID = {{ $currentBranch->id }};
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;

        let currentMode = 'receive';
        let activeCategory = 'ALL';
        const dirtyMap = new Map();
        let toastTimer = null;

        function setUpdateMode(mode) {
            currentMode = mode;
            const recBtn = document.getElementById('modeReceiveBtn');
            const cntBtn = document.getElementById('modeCountBtn');

            const activeCls = 'rounded-lg px-3.5 py-2.5 text-left transition bg-white text-brand-800 shadow-sm ring-1 ring-slate-200/80';
            const inactiveCls = 'rounded-lg px-3.5 py-2.5 text-left transition text-slate-600 hover:text-slate-900';

            recBtn.className = mode === 'receive' ? activeCls : inactiveCls;
            cntBtn.className = mode === 'count' ? activeCls : inactiveCls;
            dirtyMap.clear();

            document.querySelectorAll('.variant-box').forEach(box => {
                const vid = parseInt(box.dataset.variantId);
                const curr = parseInt(box.dataset.currentQty) || 0;
                const inp = document.getElementById(`input-${vid}`);
                inp.value = mode === 'receive' ? 0 : curr;
                box.classList.remove('border-brand-500', 'bg-brand-50/50');
                box.classList.add('border-slate-200', 'bg-slate-50/70');
                updatePreview(vid);
            });
            refreshBulkBar();
        }

        function setCategory(cat, btn) {
            activeCategory = cat;
            document.querySelectorAll('.cat-pill').forEach(b => {
                b.className = 'cat-pill shrink-0 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200';
            });
            btn.className = 'cat-pill shrink-0 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-brand-700 text-white';
            filterStockProducts();
        }

        function setStatusFilter(status) {
            document.getElementById('statusFilterSelect').value = status;
            filterStockProducts();
        }

        function filterStockProducts() {
            const q = document.getElementById('stockSearchInput').value.toLowerCase().trim();
            const statusFilter = document.getElementById('statusFilterSelect').value;

            document.querySelectorAll('.product-stock-card').forEach(card => {
                const name = card.dataset.name.toLowerCase();
                const code = card.dataset.code.toLowerCase();
                const cat = card.dataset.category;
                const matchesSearch = !q || name.includes(q) || code.includes(q);
                const matchesCat = activeCategory === 'ALL' || cat === activeCategory;

                let visibleVariants = 0;
                card.querySelectorAll('.variant-box').forEach(vbox => {
                    const st = vbox.dataset.status;
                    let matchesSt = true;
                    if (statusFilter === 'LOW_OR_OUT') matchesSt = (st === 'LOW' || st === 'OUT');
                    else if (statusFilter === 'LOW') matchesSt = (st === 'LOW');
                    else if (statusFilter === 'OUT') matchesSt = (st === 'OUT');

                    vbox.style.display = matchesSt ? '' : 'none';
                    if (matchesSt) visibleVariants++;
                });

                card.style.display = (matchesSearch && matchesCat && visibleVariants > 0) ? '' : 'none';
            });
        }

        function stepInput(vid, delta) {
            const inp = document.getElementById(`input-${vid}`);
            inp.value = Math.max(0, (parseInt(inp.value) || 0) + delta);
            onQtyInputChange(vid);
        }

        function onQtyInputChange(vid) {
            const box = document.getElementById(`vbox-${vid}`);
            const inp = document.getElementById(`input-${vid}`);
            const val = Math.max(0, parseInt(inp.value) || 0);
            const curr = parseInt(box.dataset.currentQty) || 0;
            const isChanged = currentMode === 'receive' ? val > 0 : val !== curr;

            if (isChanged) {
                box.classList.add('border-brand-500', 'bg-brand-50/50');
                box.classList.remove('border-slate-200', 'bg-slate-50/70');
                dirtyMap.set(vid, val);
            } else {
                box.classList.remove('border-brand-500', 'bg-brand-50/50');
                box.classList.add('border-slate-200', 'bg-slate-50/70');
                dirtyMap.delete(vid);
            }
            updatePreview(vid);
            refreshBulkBar();
        }

        function updatePreview(vid) {
            const box = document.getElementById(`vbox-${vid}`);
            const inp = document.getElementById(`input-${vid}`);
            const previewEl = document.getElementById(`preview-${vid}`);
            const curr = parseInt(box.dataset.currentQty) || 0;
            const val = Math.max(0, parseInt(inp.value) || 0);

            if (currentMode === 'receive') {
                previewEl.innerText = val > 0 ? `${curr} + ${val} = ${curr + val} ชิ้น` : '';
            } else {
                const diff = val - curr;
                previewEl.innerText = diff === 0 ? '' : `ส่วนต่าง ${diff > 0 ? '+' + diff : diff} (ใหม่ ${val})`;
            }
        }

        function refreshBulkBar() {
            const bar = document.getElementById('bulkSaveBar');
            if (dirtyMap.size > 0) {
                document.getElementById('bulkCountText').innerText = `${dirtyMap.size} รายการ`;
                bar.classList.remove('hidden');
            } else {
                bar.classList.add('hidden');
            }
        }

        async function saveSingleVariant(vid) {
            const inp = document.getElementById(`input-${vid}`);
            const btn = document.getElementById(`savebtn-${vid}`);
            const val = Math.max(0, parseInt(inp.value) || 0);

            if (currentMode === 'receive' && val < 1) {
                showToast('กรุณาระบุจำนวนที่รับเข้าอย่างน้อย 1 ชิ้น', 'error');
                return;
            }

            btn.disabled = true;
            btn.innerText = 'กำลังบันทึก...';

            try {
                const res = await fetch('{{ route("staff.stock.update") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify({ branch_id: CURRENT_BRANCH_ID, variant_id: vid, mode: currentMode, qty: val })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    applyUpdatedVariant(vid, data.qty_after, data.min_qty, data.status);
                    showToast(data.message, 'success');
                } else {
                    showToast(data.message || 'บันทึกไม่สำเร็จ', 'error');
                }
            } catch (e) {
                showToast('เชื่อมต่อเซิร์ฟเวอร์ล้มเหลว', 'error');
            } finally {
                btn.disabled = false;
                btn.innerText = 'บันทึก';
            }
        }

        async function saveAllDirty() {
            if (dirtyMap.size === 0) return;
            const items = [];
            dirtyMap.forEach((qty, variant_id) => items.push({ variant_id, qty }));

            try {
                const res = await fetch('{{ route("staff.stock.bulk-update") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify({ branch_id: CURRENT_BRANCH_ID, mode: currentMode, items })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    (data.items || []).forEach(it => applyUpdatedVariant(it.variant_id, it.qty_after, it.min_qty, it.status));
                    showToast(data.message, 'success');
                } else {
                    showToast(data.message || 'ไม่สามารถบันทึกทั้งหมดได้', 'error');
                }
            } catch (e) {
                showToast('เชื่อมต่อเซิร์ฟเวอร์ล้มเหลว', 'error');
            }
        }

        function applyUpdatedVariant(vid, newQty, minQty, statusKey) {
            const box = document.getElementById(`vbox-${vid}`);
            const badgeEl = document.getElementById(`badge-${vid}`);
            const inp = document.getElementById(`input-${vid}`);

            box.dataset.currentQty = newQty;
            box.dataset.status = statusKey.toUpperCase();
            box.classList.remove('border-brand-500', 'bg-brand-50/50');
            box.classList.add('border-slate-200', 'bg-slate-50/70');
            dirtyMap.delete(vid);

            inp.value = currentMode === 'receive' ? 0 : newQty;
            updatePreview(vid);

            if (newQty <= 0) badgeEl.innerHTML = '<span class="badge-err num">หมด (0)</span>';
            else if (newQty <= minQty) badgeEl.innerHTML = `<span class="badge-warn num">เหลือ ${newQty} (ใกล้หมด)</span>`;
            else badgeEl.innerHTML = `<span class="badge-ok num">คงเหลือ ${newQty}</span>`;

            recalcKpis();
            refreshBulkBar();
        }

        function recalcKpis() {
            let totalUnits = 0, lowCount = 0, outCount = 0;
            document.querySelectorAll('.variant-box').forEach(box => {
                const qty = parseInt(box.dataset.currentQty) || 0;
                const minQty = parseInt(box.dataset.minQty) || 7;
                totalUnits += qty;
                if (qty <= 0) outCount++;
                else if (qty <= minQty) lowCount++;
            });
            document.getElementById('kpiTotalUnits').innerText = totalUnits.toLocaleString('th-TH');
            document.getElementById('kpiLowCount').innerText = lowCount.toLocaleString('th-TH');
            document.getElementById('kpiOutCount').innerText = outCount.toLocaleString('th-TH');
        }

        function showToast(message, type = 'info') {
            const toast = document.getElementById('toastNotify');
            const styles = {
                success: 'bg-emerald-50 text-emerald-900 border-emerald-200',
                error: 'bg-rose-50 text-rose-900 border-rose-200',
                info: 'bg-sky-50 text-sky-900 border-sky-200'
            };
            toast.className = `fixed bottom-20 md:bottom-5 right-4 left-4 md:left-auto z-50 rounded-xl px-4 py-3 text-sm font-semibold shadow-lg border max-w-sm ${styles[type] || styles.info}`;
            toast.innerText = message;
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => { toast.classList.add('hidden'); }, 3500);
        }
    </script>
</body>
</html>
