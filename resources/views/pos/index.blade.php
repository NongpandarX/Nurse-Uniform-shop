<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ชำระเงินหน้าร้าน (POS) — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900">

    @include('partials.staff-nav', ['active' => 'pos', 'subtitle' => 'ระบบขายหน้าร้านและตัดสต็อกอัตโนมัติ (POS)'])

    <main class="w-full max-w-[1520px] mx-auto px-3 sm:px-5 py-4 flex-1 grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_390px] gap-4 pb-36 md:pb-8">
        {{-- Left Column: Product Catalog --}}
        <section class="min-w-0 flex flex-col gap-3.5">
            {{-- Search & Category Filter --}}
            <div class="pos-card p-3.5 space-y-3 min-w-0">
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="text"
                           id="productSearchInput"
                           class="pos-input pl-10"
                           placeholder="ค้นหาชื่อชุดพยาบาล หรือรหัสสินค้า..."
                           oninput="filterProducts()">
                </div>

                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                    <button type="button" data-category="ALL" onclick="setCategoryFilter('ALL', this)"
                            class="cat-tab shrink-0 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition bg-brand-700 text-white">
                        ทั้งหมด
                    </button>
                    <button type="button" data-category="TOP" onclick="setCategoryFilter('TOP', this)"
                            class="cat-tab shrink-0 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition bg-slate-100 text-slate-600 hover:bg-slate-200">
                        เสื้อพยาบาล
                    </button>
                    <button type="button" data-category="PANTS" onclick="setCategoryFilter('PANTS', this)"
                            class="cat-tab shrink-0 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition bg-slate-100 text-slate-600 hover:bg-slate-200">
                        กางเกง
                    </button>
                    <button type="button" data-category="SKIRT" onclick="setCategoryFilter('SKIRT', this)"
                            class="cat-tab shrink-0 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition bg-slate-100 text-slate-600 hover:bg-slate-200">
                        กระโปรง
                    </button>
                    <button type="button" data-category="ACC" onclick="setCategoryFilter('ACC', this)"
                            class="cat-tab shrink-0 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition bg-slate-100 text-slate-600 hover:bg-slate-200">
                        หมวกและอุปกรณ์เสริม
                    </button>
                </div>
            </div>

            {{-- Product Cards: Strictly 1 column on narrow mobile, 2 on sm, 3 on xl --}}
            <div id="productGrid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3.5">
                @foreach($products as $product)
                    @php
                        $catGroup = match($product->category?->value ?? (string)$product->category) {
                            'TOP' => 'TOP',
                            'PANTS' => 'PANTS',
                            'SKIRT' => 'SKIRT',
                            default => 'ACC'
                        };
                        $firstVariant = $product->variants->first();
                        $firstStock = $firstVariant ? (int) ($stockMap[$firstVariant->id] ?? 0) : 0;
                    @endphp
                    <article class="product-card pos-card p-4 flex flex-col justify-between gap-3 min-w-0 hover:border-slate-300 transition"
                             data-id="{{ $product->id }}"
                             data-code="{{ $product->code }}"
                             data-name="{{ $product->name }}"
                             data-category="{{ $catGroup }}">
                        <div class="min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-xs font-bold tracking-wide text-brand-600 num">{{ $product->code }}</span>
                                <span class="badge-info">{{ $product->category?->label() ?? ($product->category?->value ?? $product->category) }}</span>
                            </div>
                            <h3 class="text-base font-bold text-slate-900 leading-snug mb-3">{{ $product->name }}</h3>

                            {{-- Variant Selector Box --}}
                            <div class="rounded-lg border border-slate-200/80 bg-slate-50/80 p-3 space-y-2.5">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-medium text-slate-500">เลือกขนาด (Size)</span>
                                    <span id="stockLabel-{{ $product->id }}">
                                        @if($firstStock > 0)
                                            <span class="badge-ok num">คงเหลือ {{ $firstStock }}</span>
                                        @else
                                            <span class="badge-err">หมดสต็อก</span>
                                        @endif
                                    </span>
                                </div>

                                <select id="variantSelect-{{ $product->id }}"
                                        onchange="onVariantChange({{ $product->id }})"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm font-semibold text-slate-900 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                                    @foreach($product->variants as $v)
                                        @php
                                            $vStock = (int) ($stockMap[$v->id] ?? 0);
                                            $vLabel = $v->size?->value ?? ($v->option ?: 'มาตรฐาน');
                                            if ($v->option && $v->size) {
                                                $vLabel = ($v->option === 'plus' ? 'พิเศษ ' : '') . $v->size->value;
                                            }
                                        @endphp
                                        <option value="{{ $v->id }}"
                                                data-price="{{ $v->price }}"
                                                data-stock="{{ $vStock }}"
                                                data-fullname="{{ $v->full_name }}"
                                                data-sizename="{{ $vLabel }}">
                                            ไซส์ {{ $vLabel }} — {{ number_format($v->price, 0) }} บาท (เหลือ {{ $vStock }})
                                        </option>
                                    @endforeach
                                </select>

                                <div class="flex items-center justify-between text-xs pt-0.5">
                                    <span class="text-slate-500">ราคาต่อชิ้น</span>
                                    <span id="priceDisplay-{{ $product->id }}" class="text-base font-bold text-emerald-700 num">
                                        {{ number_format($firstVariant?->price ?? 0, 0) }} บาท
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Quantity & Add Button --}}
                        <div class="flex items-center gap-2 pt-1">
                            <div class="inline-flex items-center rounded-lg border border-slate-300 bg-white overflow-hidden shrink-0">
                                <button type="button" onclick="adjustCardQty({{ $product->id }}, -1)"
                                        class="w-8 h-9 flex items-center justify-center text-slate-600 hover:bg-slate-100 font-bold text-base select-none" aria-label="ลดจำนวน">−</button>
                                <input type="number" id="cardQty-{{ $product->id }}" value="1" min="1" max="99"
                                       class="w-10 h-9 border-x border-slate-200 text-center text-sm font-semibold text-slate-900 num focus:outline-none">
                                <button type="button" onclick="adjustCardQty({{ $product->id }}, 1)"
                                        class="w-8 h-9 flex items-center justify-center text-slate-600 hover:bg-slate-100 font-bold text-base select-none" aria-label="เพิ่มจำนวน">+</button>
                            </div>
                            <button type="button" id="btnAddCart-{{ $product->id }}" onclick="addToCart({{ $product->id }})"
                                    class="btn-primary flex-1 h-9 py-0 text-sm">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                <span>เพิ่มรายการ</span>
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Right Column: Cart Summary --}}
        <aside id="cartPanel" class="pos-card flex flex-col lg:sticky lg:top-20 lg:h-[calc(100vh-6.25rem)] min-w-0 overflow-hidden">
            <div class="px-4 py-3.5 border-b border-slate-200/80 flex items-center justify-between gap-2 bg-white">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-brand-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                    <h2 class="text-sm font-bold text-slate-900">รายการขายปัจจุบัน</h2>
                </div>
                <button type="button" onclick="clearCart()"
                        class="text-xs font-semibold text-rose-600 hover:text-rose-700 hover:bg-rose-50 px-2.5 py-1 rounded-md transition">
                    ล้างทั้งหมด
                </button>
            </div>

            {{-- Cart Items Area: #cartEmptyState and #cartItemsList are SIBLINGS (fixes appendChild bug permanently) --}}
            <div class="flex-1 overflow-y-auto p-3.5 min-h-[160px] bg-slate-50/40">
                <div id="cartEmptyState" class="flex flex-col items-center justify-center h-full text-center py-8 px-4 text-slate-400">
                    <svg class="w-10 h-10 mb-2.5 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    <p class="text-sm font-semibold text-slate-600">ยังไม่มีสินค้าในรายการ</p>
                    <p class="text-xs text-slate-400 mt-0.5">เลือกสินค้าและไซส์ที่ต้องการเพื่อเริ่มคิดเงิน</p>
                </div>

                <div id="cartItemsList" class="hidden space-y-2.5"></div>
            </div>

            {{-- Cart Totals & Checkout Button --}}
            <div class="p-4 border-t border-slate-200 bg-white space-y-2">
                <div class="flex items-center justify-between text-xs text-slate-500">
                    <span>สาขาทำรายการ</span>
                    <span class="font-semibold text-slate-800">สาขา{{ $currentBranch->name }}</span>
                </div>
                <div class="flex items-center justify-between text-xs text-slate-500">
                    <span>จำนวนรวม</span>
                    <span id="cartTotalItemsText" class="font-semibold text-slate-800 num">0 ชิ้น</span>
                </div>

                <div class="flex items-baseline justify-between pt-2.5 mt-1 border-t border-dashed border-slate-200">
                    <span class="text-sm font-bold text-slate-900">ยอดสุทธิที่ต้องชำระ</span>
                    <span id="cartTotalPriceText" class="text-2xl font-bold text-emerald-700 num">0.00 บาท</span>
                </div>

                <button type="button"
                        id="btnOpenCheckoutModal"
                        disabled
                        onclick="openCheckoutModal()"
                        class="btn-success w-full py-3 text-base mt-2">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/><path d="M21 21v.01"/><path d="M12 7v3a2 2 0 0 1-2 2H7"/><path d="M3 12h.01"/><path d="M12 3h.01"/><path d="M12 16v.01"/><path d="M16 12h1"/><path d="M21 12v.01"/><path d="M12 21v-1"/></svg>
                    <span>กดชำระเงิน</span>
                </button>
            </div>
        </aside>
    </main>

    {{-- Mobile Floating Cart Bar (shown above bottom nav when cart has items) --}}
    <div id="mobileCartFab" class="hidden lg:hidden fixed left-3 right-3 bottom-[72px] md:bottom-4 z-30 rounded-xl bg-brand-900 text-white px-4 py-3 shadow-lg flex items-center justify-between gap-3">
        <button type="button" onclick="document.getElementById('cartPanel').scrollIntoView({ behavior: 'smooth' })" class="text-left min-w-0">
            <div id="fabItemsText" class="text-xs text-sky-200 font-medium num">0 ชิ้น ในรายการ</div>
            <div id="fabPriceText" class="text-base font-bold text-white num">0.00 บาท</div>
        </button>
        <button type="button" onclick="openCheckoutModal()"
                class="shrink-0 rounded-lg bg-emerald-500 hover:bg-emerald-600 px-4 py-2 text-sm font-bold text-white transition">
            ชำระเงิน (QR)
        </button>
    </div>

    {{-- Modal: Thai QR PromptPay + Confirm Payment ("ชำระเงินหรือยัง?") --}}
    <div id="checkoutConfirmModal" class="hidden fixed inset-0 z-50 bg-slate-900/65 backdrop-blur-sm p-3 sm:p-4 flex items-center justify-center">
        <div class="w-full max-w-md max-h-[92vh] overflow-y-auto bg-white rounded-2xl shadow-2xl border border-slate-200">
            <div class="bg-brand-900 text-white px-5 py-4 text-center">
                <h3 class="text-base font-bold">สแกน QR พร้อมเพย์เพื่อชำระเงิน</h3>
                <p class="text-xs text-sky-200 mt-0.5">สาขา{{ $currentBranch->name }} | แคชเชียร์: {{ auth()->user()->name }}</p>
            </div>

            <div class="p-4 sm:p-5 space-y-4">
                {{-- PromptPay Card --}}
                <div class="rounded-xl border-2 border-[#113566] overflow-hidden bg-white">
                    <div class="bg-[#113566] text-white px-4 py-2 flex items-center justify-between">
                        <span class="text-xs font-bold tracking-wider">THAI QR PAYMENT</span>
                        <span class="rounded bg-[#00a9e0] px-2 py-0.5 text-[11px] font-bold">PromptPay</span>
                    </div>
                    <div class="p-4 text-center bg-white">
                        <div class="inline-flex items-center justify-center p-2 rounded-xl border border-slate-200 bg-white">
                            <img id="promptPayQrImg" class="hidden w-48 h-48 sm:w-52 sm:h-52 object-contain" src="" alt="PromptPay QR Code">
                            <div id="promptPayQrLoading" class="w-48 h-48 sm:w-52 sm:h-52 flex items-center justify-center text-xs text-slate-500">
                                กำลังสร้าง QR พร้อมเพย์...
                            </div>
                        </div>

                        <div class="mt-3">
                            <div class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 border border-emerald-200 px-3.5 py-1.5 text-sm font-bold text-emerald-800 num">
                                <span>ยอดชำระที่ล็อคใน QR:</span>
                                <span id="modalSummaryTotal">0.00 บาท</span>
                            </div>
                        </div>

                        <div class="mt-2.5 text-xs text-slate-600 space-y-0.5">
                            <div>บัญชี: <strong id="ppAccountName" class="text-slate-900">{{ $promptpayName }}</strong></div>
                            <div>พร้อมเพย์: <strong id="ppDisplayId" class="text-slate-900 num">{{ $promptpayDisplay }}</strong> (<span id="modalSummaryItems" class="num">0</span> ชิ้น)</div>
                        </div>
                    </div>
                </div>

                {{-- Item List --}}
                <div id="modalItemsList" class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 max-h-32 overflow-y-auto divide-y divide-slate-200/70 text-xs"></div>

                {{-- Confirmation Question --}}
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 py-3 px-4 text-center">
                    <div class="text-lg font-bold text-emerald-900">ชำระเงินหรือยัง?</div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button" id="btnConfirmPayYes" onclick="confirmPaymentAndDeductStock()"
                            class="flex flex-col items-center justify-center rounded-xl bg-emerald-600 hover:bg-emerald-700 px-3 py-3 text-white font-bold transition disabled:opacity-60">
                        <span class="text-base">ใช่</span>
                        <span class="text-[11px] font-medium text-emerald-100 mt-0.5">ชำระแล้ว ตัดสต็อก</span>
                    </button>
                    <button type="button" id="btnConfirmPayNo" onclick="cancelPaymentNoDeduction()"
                            class="flex flex-col items-center justify-center rounded-xl border border-slate-300 bg-white hover:bg-rose-50 hover:border-rose-300 hover:text-rose-700 px-3 py-3 text-slate-700 font-bold transition">
                        <span class="text-base">ไม่</span>
                        <span class="text-[11px] font-medium opacity-80 mt-0.5">ยกเลิก ไม่ตัดสต็อก</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal: Checkout Success --}}
    <div id="checkoutSuccessModal" class="hidden fixed inset-0 z-50 bg-slate-900/65 backdrop-blur-sm p-3 sm:p-4 flex items-center justify-center">
        <div class="w-full max-w-sm bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="bg-emerald-600 text-white px-5 py-5 text-center">
                <div class="w-11 h-11 rounded-full bg-white/20 mx-auto mb-2 flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                </div>
                <h3 class="text-lg font-bold">ชำระเงินและตัดสต็อกสำเร็จ</h3>
                <p id="successOrderNo" class="text-xs text-emerald-100 mt-0.5 num">หมายเลขบิล: -</p>
            </div>

            <div class="p-5 space-y-4">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm space-y-1.5">
                    <div class="flex justify-between">
                        <span class="text-slate-500">สาขา</span>
                        <strong class="text-slate-900">{{ $currentBranch->name }}</strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">แคชเชียร์</span>
                        <span class="text-slate-800">{{ auth()->user()->name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">เวลาชำระเงิน</span>
                        <span id="successPaidTime" class="text-slate-800 num">-</span>
                    </div>
                    <div class="flex justify-between items-baseline border-t border-dashed border-slate-300 pt-2 mt-2">
                        <span class="font-bold text-slate-900">ยอดชำระสุทธิ</span>
                        <span id="successTotalPaid" class="text-lg font-bold text-emerald-700 num">0.00 บาท</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button" onclick="closeSuccessAndNewSale()" class="btn-primary w-full">
                        ขายบิลถัดไป
                    </button>
                    <a href="#" id="btnViewReceiptFull" target="_blank" class="btn-secondary w-full">
                        ดูใบเสร็จ
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Toast Notification --}}
    <div id="toastNotify" class="hidden fixed bottom-20 md:bottom-5 right-4 left-4 md:left-auto z-50 rounded-xl px-4 py-3 text-sm font-semibold shadow-lg border max-w-sm"></div>

    <script>
        const CURRENT_BRANCH_ID = {{ $currentBranch->id }};
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        let cart = [];
        let toastTimer = null;

        function onVariantChange(productId) {
            const select = document.getElementById(`variantSelect-${productId}`);
            if (!select) return;
            const selectedOpt = select.options[select.selectedIndex];
            const price = parseFloat(selectedOpt.getAttribute('data-price')) || 0;
            const stock = parseInt(selectedOpt.getAttribute('data-stock')) || 0;

            const priceEl = document.getElementById(`priceDisplay-${productId}`);
            if (priceEl) priceEl.innerText = price.toLocaleString('th-TH') + ' บาท';

            const stockLabel = document.getElementById(`stockLabel-${productId}`);
            if (stockLabel) {
                stockLabel.innerHTML = stock > 0
                    ? `<span class="badge-ok num">คงเหลือ ${stock}</span>`
                    : `<span class="badge-err">หมดสต็อก</span>`;
            }
        }

        function adjustCardQty(productId, delta) {
            const input = document.getElementById(`cardQty-${productId}`);
            if (!input) return;
            let val = parseInt(input.value) || 1;
            input.value = Math.min(99, Math.max(1, val + delta));
        }

        function addToCart(productId) {
            const select = document.getElementById(`variantSelect-${productId}`);
            const selectedOpt = select.options[select.selectedIndex];
            const variantId = parseInt(selectedOpt.value);
            const price = parseFloat(selectedOpt.getAttribute('data-price')) || 0;
            const stock = parseInt(selectedOpt.getAttribute('data-stock')) || 0;
            const fullName = selectedOpt.getAttribute('data-fullname') || 'สินค้า';

            const qtyInput = document.getElementById(`cardQty-${productId}`);
            const qtyToAdd = parseInt(qtyInput.value) || 1;

            if (stock <= 0) {
                showToast(`สินค้า ${fullName} หมดสต็อก ไม่สามารถเพิ่มได้`, 'error');
                return;
            }

            const existingIndex = cart.findIndex(item => item.variantId === variantId);
            if (existingIndex > -1) {
                const newQty = cart[existingIndex].qty + qtyToAdd;
                if (newQty > stock) {
                    showToast(`สต็อกมีเพียง ${stock} ชิ้น ไม่สามารถเพิ่มเกินจำนวนได้`, 'error');
                    return;
                }
                cart[existingIndex].qty = newQty;
            } else {
                if (qtyToAdd > stock) {
                    showToast(`สต็อกมีเพียง ${stock} ชิ้น ไม่สามารถเพิ่มเกินจำนวนได้`, 'error');
                    return;
                }
                cart.push({ variantId, name: fullName, price, qty: qtyToAdd, maxStock: stock });
            }

            qtyInput.value = 1;
            renderCart();
            showToast(`เพิ่ม ${fullName} (${qtyToAdd} ชิ้น) แล้ว`, 'success');
        }

        function renderCart() {
            const emptyState = document.getElementById('cartEmptyState');
            const itemsList = document.getElementById('cartItemsList');
            const btnCheckout = document.getElementById('btnOpenCheckoutModal');
            const mobileFab = document.getElementById('mobileCartFab');

            if (cart.length === 0) {
                if (itemsList) {
                    itemsList.innerHTML = '';
                    itemsList.classList.add('hidden');
                }
                if (emptyState) emptyState.classList.remove('hidden');
                if (btnCheckout) btnCheckout.disabled = true;
                document.getElementById('cartTotalItemsText').innerText = '0 ชิ้น';
                document.getElementById('cartTotalPriceText').innerText = '0.00 บาท';
                if (mobileFab) mobileFab.classList.add('hidden');
                return;
            }

            if (emptyState) emptyState.classList.add('hidden');
            if (itemsList) {
                itemsList.classList.remove('hidden');
                itemsList.innerHTML = '';
            }

            let totalItems = 0;
            let totalPrice = 0.00;

            cart.forEach((item, index) => {
                totalItems += item.qty;
                const subtotal = item.qty * item.price;
                totalPrice += subtotal;

                const row = document.createElement('div');
                row.className = 'rounded-lg border border-slate-200 bg-white p-3 space-y-2';
                row.innerHTML = `
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-sm font-semibold text-slate-900 leading-snug">${item.name}</span>
                        <button type="button" onclick="removeFromCart(${index})" class="text-slate-400 hover:text-rose-600 p-0.5 text-xs font-bold shrink-0" title="ลบรายการ">ลบ</button>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-xs text-slate-500 num">
                            <span>${item.price.toLocaleString('th-TH')} บาท</span>
                            <div class="inline-flex items-center rounded-md border border-slate-300 bg-slate-50 overflow-hidden">
                                <button type="button" onclick="adjustCartItemQty(${index}, -1)" class="w-6 h-6 flex items-center justify-center hover:bg-slate-200 font-bold text-slate-700">−</button>
                                <span class="min-w-[26px] text-center font-bold text-slate-900">${item.qty}</span>
                                <button type="button" onclick="adjustCartItemQty(${index}, 1)" class="w-6 h-6 flex items-center justify-center hover:bg-slate-200 font-bold text-slate-700">+</button>
                            </div>
                        </div>
                        <span class="text-sm font-bold text-brand-700 num">${subtotal.toLocaleString('th-TH', { minimumFractionDigits: 2 })} บาท</span>
                    </div>
                `;
                itemsList.appendChild(row);
            });

            btnCheckout.disabled = false;
            const formattedTotal = totalPrice.toLocaleString('th-TH', { minimumFractionDigits: 2 }) + ' บาท';
            document.getElementById('cartTotalItemsText').innerText = `${totalItems} ชิ้น`;
            document.getElementById('cartTotalPriceText').innerText = formattedTotal;

            document.getElementById('fabItemsText').innerText = `${totalItems} ชิ้น ในรายการ`;
            document.getElementById('fabPriceText').innerText = formattedTotal;
            if (mobileFab) mobileFab.classList.remove('hidden');
        }

        function adjustCartItemQty(index, delta) {
            if (!cart[index]) return;
            const newQty = cart[index].qty + delta;
            if (newQty <= 0) { removeFromCart(index); return; }
            if (newQty > cart[index].maxStock) {
                showToast(`สินค้ามีคงเหลือเพียง ${cart[index].maxStock} ชิ้น`, 'error');
                return;
            }
            cart[index].qty = newQty;
            renderCart();
        }

        function removeFromCart(index) {
            cart.splice(index, 1);
            renderCart();
        }

        function clearCart() {
            if (cart.length === 0) return;
            cart = [];
            renderCart();
            showToast('ล้างรายการสินค้าเรียบร้อยแล้ว', 'info');
        }

        function filterProducts() {
            const query = document.getElementById('productSearchInput').value.toLowerCase().trim();
            const activeTab = document.querySelector('.cat-tab.active-cat')?.getAttribute('data-category') || 'ALL';
            document.querySelectorAll('.product-card').forEach(card => {
                const name = card.getAttribute('data-name').toLowerCase();
                const code = card.getAttribute('data-code').toLowerCase();
                const category = card.getAttribute('data-category');
                const matchesQuery = !query || name.includes(query) || code.includes(query);
                const matchesCat = activeTab === 'ALL' || category === activeTab;
                card.style.display = (matchesQuery && matchesCat) ? '' : 'none';
            });
        }

        function setCategoryFilter(category, button) {
            document.querySelectorAll('.cat-tab').forEach(b => {
                b.classList.remove('active-cat', 'bg-brand-700', 'text-white');
                b.classList.add('bg-slate-100', 'text-slate-600');
            });
            button.classList.add('active-cat', 'bg-brand-700', 'text-white');
            button.classList.remove('bg-slate-100', 'text-slate-600');
            filterProducts();
        }

        async function openCheckoutModal() {
            if (cart.length === 0) {
                showToast('กรุณาเลือกสินค้าอย่างน้อย 1 รายการก่อนชำระเงิน', 'error');
                return;
            }

            let totalItems = 0;
            let totalPrice = 0.00;
            const listContainer = document.getElementById('modalItemsList');
            listContainer.innerHTML = '';

            cart.forEach(item => {
                totalItems += item.qty;
                const subtotal = item.qty * item.price;
                totalPrice += subtotal;

                const itemRow = document.createElement('div');
                itemRow.className = 'flex justify-between gap-2 py-1.5';
                itemRow.innerHTML = `
                    <span class="text-slate-700">${item.name} <strong class="text-slate-900">x ${item.qty}</strong></span>
                    <strong class="text-brand-700 num shrink-0">${subtotal.toLocaleString('th-TH', { minimumFractionDigits: 2 })} บาท</strong>
                `;
                listContainer.appendChild(itemRow);
            });

            document.getElementById('modalSummaryItems').innerText = totalItems;
            document.getElementById('modalSummaryTotal').innerText = totalPrice.toLocaleString('th-TH', { minimumFractionDigits: 2 }) + ' บาท';

            const qrImg = document.getElementById('promptPayQrImg');
            const qrLoad = document.getElementById('promptPayQrLoading');
            qrImg.classList.add('hidden');
            qrLoad.classList.remove('hidden');
            qrLoad.innerText = 'กำลังสร้าง QR พร้อมเพย์...';

            document.getElementById('checkoutConfirmModal').classList.remove('hidden');

            try {
                const res = await fetch('{{ route("pos.promptpay-qr") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify({
                        items: cart.map(item => ({
                            variant_id: item.variantId,
                            qty: item.qty,
                            price: item.price
                        }))
                    })
                });

                const qrData = await res.json();
                if (res.ok && qrData.success && qrData.qr_svg_data_uri) {
                    qrImg.src = qrData.qr_svg_data_uri;
                    qrImg.classList.remove('hidden');
                    qrLoad.classList.add('hidden');
                    document.getElementById('ppAccountName').innerText = qrData.account_name || 'ร้านชุดพยาบาล มินลดา';
                    document.getElementById('ppDisplayId').innerText = qrData.promptpay_display || '065-840-1328';
                    document.getElementById('modalSummaryTotal').innerText = `${qrData.amount_formatted} บาท`;
                } else {
                    qrLoad.innerText = 'ไม่สามารถสร้าง QR ได้ กรุณาลองใหม่';
                }
            } catch (e) {
                qrLoad.innerText = 'เชื่อมต่อเซิร์ฟเวอร์สร้าง QR ไม่สำเร็จ';
            }
        }

        function closeCheckoutModal() {
            document.getElementById('checkoutConfirmModal').classList.add('hidden');
        }

        function cancelPaymentNoDeduction() {
            closeCheckoutModal();
            showToast('ยกเลิกการชำระเงินแล้ว (ไม่มีการตัดสต็อก)', 'info');
        }

        async function confirmPaymentAndDeductStock() {
            const btnYes = document.getElementById('btnConfirmPayYes');
            const originalHtml = btnYes.innerHTML;
            btnYes.disabled = true;
            btnYes.innerHTML = '<span class="text-sm">กำลังตัดสต็อก...</span>';

            let response, data;
            try {
                response = await fetch('{{ route("pos.checkout") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify({
                        branch_id: CURRENT_BRANCH_ID,
                        payment_method: 'qr_scan',
                        items: cart.map(item => ({
                            variant_id: item.variantId,
                            qty: item.qty,
                            price: item.price
                        })),
                        note: 'ลูกค้าสแกน QR พร้อมเพย์หน้าร้าน (POS Web)'
                    })
                });
                data = await response.json();
            } catch (err) {
                showToast('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง', 'error');
                btnYes.disabled = false;
                btnYes.innerHTML = originalHtml;
                return;
            }

            btnYes.disabled = false;
            btnYes.innerHTML = originalHtml;

            if (!response.ok || !data || !data.success) {
                showToast(data?.message || 'ไม่สามารถทำรายการตัดสต็อกได้', 'error');
                return;
            }

            // Checkout succeeded — update UI safely
            closeCheckoutModal();

            const purchasedItems = [...cart];
            purchasedItems.forEach(cartItem => {
                document.querySelectorAll(`option[value="${cartItem.variantId}"]`).forEach(opt => {
                    let currStock = parseInt(opt.getAttribute('data-stock')) || 0;
                    currStock = Math.max(0, currStock - cartItem.qty);
                    opt.setAttribute('data-stock', currStock);
                    const sizename = opt.getAttribute('data-sizename');
                    const price = parseFloat(opt.getAttribute('data-price')) || 0;
                    opt.textContent = `ไซส์ ${sizename} — ${price.toLocaleString('th-TH')} บาท (เหลือ ${currStock})`;
                });
            });

            document.querySelectorAll('select[id^="variantSelect-"]').forEach(sel => {
                onVariantChange(sel.id.replace('variantSelect-', ''));
            });

            const order = data.order || {};
            document.getElementById('successOrderNo').innerText = 'หมายเลขบิล: ' + (order.order_no || '-');
            document.getElementById('successPaidTime').innerText = order.paid_at || '-';
            document.getElementById('successTotalPaid').innerText = Number(order.total_amount || 0).toLocaleString('th-TH', { minimumFractionDigits: 2 }) + ' บาท';
            document.getElementById('btnViewReceiptFull').href = order.id ? `/pos/receipt/${order.id}` : '#';

            document.getElementById('checkoutSuccessModal').classList.remove('hidden');

            cart = [];
            renderCart();
            showToast(data.message || 'ชำระเงินและตัดสต็อกเรียบร้อยแล้ว', 'success');
        }

        function closeSuccessAndNewSale() {
            document.getElementById('checkoutSuccessModal').classList.add('hidden');
        }

        function showToast(message, type = 'info') {
            const toast = document.getElementById('toastNotify');
            if (!toast) return;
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

        window.addEventListener('click', function (event) {
            const confirmModal = document.getElementById('checkoutConfirmModal');
            if (event.target === confirmModal) {
                cancelPaymentNoDeduction();
            }
        });
    </script>
</body>
</html>
