<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ชำระเงิน / ขายหน้าร้าน (POS) — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; min-height: 100vh; display: flex; flex-direction: column; }
        
        /* Top Navigation Bar */
        .top-navbar {
            background: linear-gradient(90deg, #075985 0%, #0369a1 100%);
            color: white;
            padding: 0.85rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 50;
        }
        .brand-section {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .brand-logo {
            width: 36px;
            height: 36px;
            object-fit: contain;
            border-radius: 8px;
            background: white;
            padding: 2px;
        }
        .brand-title {
            font-size: 1.15rem;
            font-weight: 700;
            line-height: 1.2;
        }
        .brand-subtitle {
            font-size: 0.775rem;
            color: #bae6fd;
        }
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            flex-wrap: wrap;
        }
        .user-pill {
            background: rgba(255, 255, 255, 0.15);
            padding: 0.35rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.825rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .btn-nav {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 0.375rem;
            padding: 0.35rem 0.75rem;
            font-size: 0.825rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .btn-nav:hover { background: rgba(255, 255, 255, 0.3); }

        /* Main Container */
        .pos-container {
            display: grid;
            grid-template-columns: 1fr 420px;
            gap: 1.25rem;
            padding: 1.25rem;
            max-width: 1600px;
            width: 100%;
            margin: 0 auto;
            flex: 1;
        }

        /* Left Column: Products */
        .product-area {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .filter-panel {
            background: white;
            padding: 1rem;
            border-radius: 0.75rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .search-bar-wrap {
            position: relative;
        }
        .search-bar-wrap input {
            width: 100%;
            padding: 0.65rem 1rem 0.65rem 2.5rem;
            border: 1.5px solid #cbd5e1;
            border-radius: 0.5rem;
            font-size: 0.95rem;
            outline: none;
            transition: border-color 0.2s;
        }
        .search-bar-wrap input:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }
        .search-icon {
            position: absolute;
            left: 0.85rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 1rem;
        }
        .category-tabs {
            display: flex;
            gap: 0.5rem;
            overflow-x: auto;
            padding-bottom: 0.25rem;
        }
        .cat-tab {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            border-radius: 9999px;
            padding: 0.4rem 0.9rem;
            font-size: 0.825rem;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.15s;
        }
        .cat-tab:hover { background: #e2e8f0; }
        .cat-tab.active {
            background: #0284c7;
            color: white;
            border-color: #0284c7;
            box-shadow: 0 2px 6px rgba(2, 132, 199, 0.3);
        }

        /* Product Cards Grid */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1rem;
            overflow-y: auto;
            max-height: calc(100vh - 210px);
            padding-right: 0.25rem;
        }
        .product-card {
            background: white;
            border-radius: 0.75rem;
            border: 1px solid #e2e8f0;
            padding: 1rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.15s, box-shadow 0.15s;
        }
        .product-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px -2px rgba(0,0,0,0.08);
            border-color: #cbd5e1;
        }
        .prod-code {
            font-size: 0.75rem;
            font-weight: 700;
            color: #0284c7;
            text-transform: uppercase;
        }
        .prod-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #0f172a;
            margin: 0.25rem 0 0.5rem;
            line-height: 1.3;
        }
        .prod-cat-badge {
            display: inline-block;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.15rem 0.5rem;
            border-radius: 9999px;
            background: #e0f2fe;
            color: #0369a1;
            margin-bottom: 0.75rem;
        }

        /* Variant selector inside card */
        .variant-selector-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.65rem;
            margin-bottom: 0.75rem;
        }
        .variant-label {
            font-size: 0.775rem;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 0.35rem;
            display: flex;
            justify-content: space-between;
        }
        .variant-select {
            width: 100%;
            padding: 0.45rem 0.65rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.375rem;
            font-size: 0.85rem;
            font-weight: 600;
            color: #1e293b;
            background: white;
            cursor: pointer;
            outline: none;
        }
        .variant-select:focus { border-color: #0284c7; }
        .variant-info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 0.4rem;
            font-size: 0.8rem;
        }
        .price-tag {
            font-weight: 700;
            color: #16a34a;
            font-size: 0.95rem;
        }
        .stock-badge {
            font-size: 0.725rem;
            font-weight: 600;
            padding: 0.15rem 0.45rem;
            border-radius: 9999px;
        }
        .stock-in { background: #dcfce7; color: #15803d; }
        .stock-low { background: #fef3c7; color: #b45309; }
        .stock-out { background: #fee2e2; color: #b91c1c; }

        /* Card actions */
        .card-actions {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        .qty-stepper {
            display: flex;
            align-items: center;
            border: 1px solid #cbd5e1;
            border-radius: 0.375rem;
            background: white;
            overflow: hidden;
        }
        .btn-step {
            background: #f1f5f9;
            border: none;
            width: 28px;
            height: 32px;
            cursor: pointer;
            font-weight: bold;
            color: #334155;
            transition: background 0.1s;
        }
        .btn-step:hover { background: #e2e8f0; }
        .qty-input {
            width: 36px;
            height: 32px;
            border: none;
            text-align: center;
            font-size: 0.85rem;
            font-weight: 600;
            outline: none;
        }
        .btn-add-cart {
            flex: 1;
            background: #0284c7;
            color: white;
            border: none;
            border-radius: 0.375rem;
            padding: 0.5rem 0.75rem;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
        }
        .btn-add-cart:hover:not(:disabled) { background: #0369a1; }
        .btn-add-cart:disabled {
            background: #cbd5e1;
            cursor: not-allowed;
            color: #64748b;
        }

        /* Right Column: Cart */
        .cart-panel {
            background: white;
            border-radius: 0.75rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 74px;
            height: calc(100vh - 98px);
        }
        .cart-header {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .cart-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .btn-clear-cart {
            background: none;
            border: none;
            color: #ef4444;
            font-size: 0.775rem;
            font-weight: 600;
            cursor: pointer;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
        }
        .btn-clear-cart:hover { background: #fef2f2; }

        /* Cart Items List */
        .cart-items-container {
            flex: 1;
            overflow-y: auto;
            padding: 0.75rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .cart-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #94a3b8;
            text-align: center;
            padding: 2rem;
        }
        .cart-empty-icon {
            font-size: 3rem;
            margin-bottom: 0.75rem;
            opacity: 0.7;
        }
        .cart-item-row {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.65rem 0.85rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .cart-item-header {
            display: flex;
            justify-content: space-between;
            font-size: 0.875rem;
            font-weight: 600;
            color: #0f172a;
        }
        .cart-item-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 0.2rem;
        }
        .cart-item-subtotal {
            font-weight: 700;
            color: #0284c7;
            font-size: 0.95rem;
        }
        .btn-remove-item {
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            font-size: 0.85rem;
            padding: 0.2rem;
            transition: color 0.15s;
        }
        .btn-remove-item:hover { color: #dc2626; }

        /* Cart Footer & Checkout */
        .cart-footer {
            padding: 1.25rem;
            border-top: 1px solid #e2e8f0;
            background: #fafafa;
            border-bottom-left-radius: 0.75rem;
            border-bottom-right-radius: 0.75rem;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.875rem;
            color: #64748b;
            margin-bottom: 0.35rem;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px dashed #cbd5e1;
        }
        .total-label {
            font-size: 1.1rem;
            font-weight: 700;
            color: #0f172a;
        }
        .total-price {
            font-size: 1.5rem;
            font-weight: 800;
            color: #16a34a;
        }

        /* ปุ่มกดชำระเงินหลัก */
        .btn-checkout-main {
            width: 100%;
            margin-top: 1rem;
            background: linear-gradient(180deg, #16a34a 0%, #15803d 100%);
            color: white;
            border: none;
            border-radius: 0.625rem;
            padding: 1rem;
            font-size: 1.15rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 6px -1px rgba(22, 163, 74, 0.3);
            transition: all 0.15s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .btn-checkout-main:hover:not(:disabled) {
            background: linear-gradient(180deg, #15803d 0%, #166534 100%);
            transform: translateY(-1px);
            box-shadow: 0 6px 10px -1px rgba(22, 163, 74, 0.4);
        }
        .btn-checkout-main:disabled {
            background: #cbd5e1;
            box-shadow: none;
            cursor: not-allowed;
            color: #64748b;
        }

        /* ========== Modal Popup ยืนยันชำระเงิน ========== */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 100;
            padding: 1rem;
            animation: fadeIn 0.15s ease-out;
        }
        .modal-card {
            background: white;
            width: 100%;
            max-width: 480px;
            border-radius: 1rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25);
            overflow: hidden;
            border: 1px solid #cbd5e1;
            animation: slideUp 0.2s ease-out;
        }
        .modal-header {
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: white;
            padding: 1.25rem;
            text-align: center;
        }
        .modal-body {
            padding: 1.5rem;
        }
        
        /* ไฮไลต์คำถามหลัก: ชำระเงินหรือยัง? */
        .question-highlight-box {
            background: #f0fdf4;
            border: 2px dashed #86efac;
            border-radius: 0.75rem;
            padding: 1.25rem 1rem;
            text-align: center;
            margin-bottom: 1.25rem;
        }
        .question-title {
            font-size: 1.65rem;
            font-weight: 800;
            color: #166534;
            margin-bottom: 0.35rem;
        }
        .question-subtext {
            font-size: 0.9rem;
            color: #475569;
        }

        .modal-summary-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.85rem 1rem;
            margin-bottom: 1.5rem;
            max-height: 180px;
            overflow-y: auto;
            font-size: 0.85rem;
        }
        .modal-summary-item {
            display: flex;
            justify-content: space-between;
            padding: 0.35rem 0;
            border-bottom: 1px solid #f1f5f9;
        }

        /* กลุ่ม 2 ปุ่มหลักตามคำสั่ง: ใช่ vs ไม่ */
        .modal-actions-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
        }
        .btn-confirm-yes {
            background: linear-gradient(180deg, #16a34a 0%, #15803d 100%);
            color: white;
            border: none;
            border-radius: 0.625rem;
            padding: 0.95rem 1rem;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 8px rgba(22, 163, 74, 0.3);
            transition: all 0.15s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.2rem;
        }
        .btn-confirm-yes:hover {
            background: #15803d;
            transform: translateY(-1px);
        }
        .btn-confirm-no {
            background: #f1f5f9;
            color: #475569;
            border: 1.5px solid #cbd5e1;
            border-radius: 0.625rem;
            padding: 0.95rem 1rem;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.2rem;
        }
        .btn-confirm-no:hover {
            background: #fee2e2;
            color: #991b1b;
            border-color: #fca5a5;
        }
        .btn-sub-label {
            font-size: 0.7rem;
            font-weight: normal;
            opacity: 0.85;
        }

        /* Toast Alert Notification */
        .toast-notify {
            position: fixed;
            bottom: 1.5rem;
            right: 1.5rem;
            padding: 0.85rem 1.25rem;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            z-index: 200;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
            display: none;
            align-items: center;
            gap: 0.5rem;
            animation: slideInRight 0.2s ease-out;
        }
        .toast-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .toast-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .toast-info { background: #e0f2fe; color: #0369a1; border: 1px solid #7dd3fc; }

        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        @keyframes slideInRight { from { transform: translateX(50px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

        /* Responsive Layout for Mobile */
        @media (max-width: 900px) {
            .pos-container {
                grid-template-columns: 1fr;
            }
            .cart-panel {
                position: static;
                height: auto;
                max-height: 520px;
            }
            .product-grid {
                max-height: 550px;
            }
            .top-navbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
            }
            .nav-actions {
                width: 100%;
                justify-content: space-between;
            }
        }
    </style>
</head>
<body>

    <!-- 1. Top Navbar -->
    <header class="top-navbar">
        <div class="brand-section">
            <img src="{{ asset('images/logo.png') }}" alt="Logo" class="brand-logo">
            <div>
                <div class="brand-title">ร้านชุดพยาบาล มินลดา</div>
                <div class="brand-subtitle">ระบบขายหน้าร้านและตัดสต็อกอัตโนมัติ (POS)</div>
            </div>
        </div>

        <div class="nav-actions">
            <!-- สาขาปัจจุบัน -->
            <div class="user-pill" style="background: rgba(255, 255, 255, 0.22); font-weight: 600;">
                <span>🏢</span>
                @if(auth()->user()->isAdmin())
                    <form method="GET" action="{{ route('pos.index') }}" style="display: inline;">
                        <select name="branch_id" onchange="this.form.submit()" style="background: transparent; border: none; color: white; font-weight: 600; font-size: 0.85rem; cursor: pointer; outline: none;">
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ $currentBranch->id === $b->id ? 'selected' : '' }} style="color: #1e293b;">
                                    สาขา{{ $b->name }} ({{ $b->code }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                @else
                    <span>สาขา{{ $currentBranch->name }} ({{ $currentBranch->code }})</span>
                @endif
            </div>

            <!-- แคชเชียร์ -->
            <div class="user-pill">
                <span>👤</span>
                <span>{{ auth()->user()->name }} ({{ auth()->user()->employee_code }})</span>
            </div>

            <!-- ลิงก์ลัด -->
            <a href="{{ route('test.checkin') }}" class="btn-nav">
                <span>⏰</span> เช็คชื่อเข้างาน
            </a>

            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.sales.index') }}" class="btn-nav">
                    <span>💰</span> สรุปยอดขาย
                </a>
                <a href="{{ route('admin.dashboard') }}" class="btn-nav">
                    <span>📊</span> แดชบอร์ด
                </a>
            @endif

            <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                @csrf
                <button type="submit" class="btn-nav" style="border-color: rgba(239, 68, 68, 0.4); background: rgba(239, 68, 68, 0.25);">
                    🚪 ออก
                </button>
            </form>
        </div>
    </header>

    <!-- 2. Main POS Workspace -->
    <main class="pos-container">
        
        <!-- ฝั่งซ้าย: แคตตาล็อกสินค้า & ตัวเลือกไซส์ -->
        <section class="product-area">
            <div class="filter-panel">
                <div class="search-bar-wrap">
                    <span class="search-icon">🔍</span>
                    <input type="text" id="productSearchInput" placeholder="ค้นหาชื่อชุดพยาบาล, รหัสสินค้า, ไซส์..." oninput="filterProducts()">
                </div>

                <div class="category-tabs">
                    <button type="button" class="cat-tab active" data-category="ALL" onclick="setCategoryFilter('ALL', this)">
                        ✨ ทั้งหมด
                    </button>
                    <button type="button" class="cat-tab" data-category="TOP" onclick="setCategoryFilter('TOP', this)">
                        👗 เสื้อพยาบาล
                    </button>
                    <button type="button" class="cat-tab" data-category="PANTS" onclick="setCategoryFilter('PANTS', this)">
                        👖 กางเกง
                    </button>
                    <button type="button" class="cat-tab" data-category="SKIRT" onclick="setCategoryFilter('SKIRT', this)">
                        🥻 กระโปรง
                    </button>
                    <button type="button" class="cat-tab" data-category="ACC" onclick="setCategoryFilter('ACC', this)">
                        🎀 หมวก & อุปกรณ์เสริม
                    </button>
                </div>
            </div>

            <!-- Grid รายการสินค้า -->
            <div class="product-grid" id="productGrid">
                @foreach($products as $product)
                    @php
                        $catGroup = match($product->category?->value ?? (string)$product->category) {
                            'TOP' => 'TOP',
                            'PANTS' => 'PANTS',
                            'SKIRT' => 'SKIRT',
                            default => 'ACC'
                        };
                        $firstVariant = $product->variants->first();
                        $firstStock = $firstVariant ? ($stockMap[$firstVariant->id] ?? 0) : 0;
                    @endphp
                    <div class="product-card" 
                         data-id="{{ $product->id }}" 
                         data-code="{{ $product->code }}" 
                         data-name="{{ $product->name }}" 
                         data-category="{{ $catGroup }}">
                        
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="prod-code">{{ $product->code }}</span>
                                <span class="prod-cat-badge">
                                    {{ $product->category?->label() ?? ($product->category?->value ?? $product->category) }}
                                </span>
                            </div>
                            <h3 class="prod-title">{{ $product->name }}</h3>

                            <!-- เลือกไซส์ / ตัวเลือก -->
                            <div class="variant-selector-box">
                                <div class="variant-label">
                                    <span>เลือกขนาด (Size):</span>
                                    <span id="stockLabel-{{ $product->id }}">
                                        @if($firstStock > 0)
                                            <span class="stock-badge stock-in">สต็อก: {{ $firstStock }}</span>
                                        @else
                                            <span class="stock-badge stock-out">หมดสต็อก</span>
                                        @endif
                                    </span>
                                </div>

                                <select class="variant-select" id="variantSelect-{{ $product->id }}" onchange="onVariantChange({{ $product->id }})">
                                    @foreach($product->variants as $v)
                                        @php
                                            $vStock = (int)($stockMap[$v->id] ?? 0);
                                            $vLabel = $v->size?->value ?? ($v->option ? $v->option : 'มาตรฐาน');
                                            if ($v->option && $v->size) {
                                                $vLabel = $v->option . ' ' . $v->size->value;
                                            }
                                        @endphp
                                        <option value="{{ $v->id }}" 
                                                data-price="{{ $v->price }}" 
                                                data-stock="{{ $vStock }}"
                                                data-fullname="{{ $v->full_name }}"
                                                data-sizename="{{ $vLabel }}">
                                            ไซส์ {{ $vLabel }} — {{ number_format($v->price, 0) }}฿ (เหลือ {{ $vStock }})
                                        </option>
                                    @endforeach
                                </select>

                                <div class="variant-info-row">
                                    <span style="color: #64748b;">ราคาจำหน่าย:</span>
                                    <span class="price-tag" id="priceDisplay-{{ $product->id }}">
                                        {{ number_format($firstVariant?->price ?? 0, 0) }} ฿
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- จำนวน & ปุ่มเพิ่มลงตะกร้า -->
                        <div class="card-actions">
                            <div class="qty-stepper">
                                <button type="button" class="btn-step" onclick="adjustCardQty({{ $product->id }}, -1)">−</button>
                                <input type="number" id="cardQty-{{ $product->id }}" class="qty-input" value="1" min="1" max="99">
                                <button type="button" class="btn-step" onclick="adjustCardQty({{ $product->id }}, 1)">+</button>
                            </div>
                            <button type="button" class="btn-add-cart" id="btnAddCart-{{ $product->id }}" onclick="addToCart({{ $product->id }})">
                                <span>+ เพิ่มรายการ</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- ฝั่งขวา: ตะกร้าสินค้าและการคิดเงิน (Order Cart) -->
        <aside class="cart-panel">
            <div class="cart-header">
                <div class="cart-title">
                    <span>🛒</span>
                    <span>รายการขายปัจจุบัน</span>
                </div>
                <button type="button" class="btn-clear-cart" onclick="clearCart()">
                    ล้างทั้งหมด
                </button>
            </div>

            <!-- รายการที่เลือก -->
            <div class="cart-items-container" id="cartItemsContainer">
                <div class="cart-empty" id="cartEmptyState">
                    <div class="cart-empty-icon">🛍️</div>
                    <p style="font-weight: 600; color: #64748b; margin-bottom: 0.25rem;">ยังไม่มีสินค้าในรายการ</p>
                    <p style="font-size: 0.8rem;">เลือกสินค้าและระบุไซส์จากด้านซ้าย เพื่อเพิ่มเข้ารายการชำระเงิน</p>
                </div>
            </div>

            <!-- ยอดรวมและการกดชำระเงิน -->
            <div class="cart-footer">
                <div class="summary-row">
                    <span>สาขาทำรายการ:</span>
                    <strong style="color: #0f172a;">{{ $currentBranch->name }}</strong>
                </div>
                <div class="summary-row">
                    <span>จำนวนชิ้นทั้งหมด:</span>
                    <strong id="cartTotalItemsText">0 ชิ้น</strong>
                </div>

                <div class="total-row">
                    <span class="total-label">ยอดสุทธิที่ต้องชำระ:</span>
                    <span class="total-price" id="cartTotalPriceText">0.00 ฿</span>
                </div>

                <!-- ปุ่มกดชำระเงินหลัก -->
                <button type="button" 
                        class="btn-checkout-main" 
                        id="btnOpenCheckoutModal" 
                        disabled 
                        onclick="openCheckoutModal()">
                    <span>💳</span>
                    <span>กดชำระเงิน</span>
                </button>
            </div>
        </aside>

    </main>

    <!-- 3. Modal Popup: "ชำระเงินหรือยัง?" (ตามคำสั่งเป๊ะ) -->
    <div class="modal-overlay" id="checkoutConfirmModal">
        <div class="modal-card">
            <div class="modal-header">
                <h3 style="font-size: 1.25rem; font-weight: 700;">💳 ยืนยันการรับชำระเงินหน้าร้าน</h3>
                <p style="font-size: 0.8rem; color: #e0f2fe; margin-top: 0.25rem;">
                    สาขา: {{ $currentBranch->name }} | แคชเชียร์: {{ auth()->user()->name }}
                </p>
            </div>

            <div class="modal-body">
                <!-- ไฮไลต์คำถามสำคัญตามคำสั่ง: "ชำระเงินหรือยัง?" -->
                <div class="question-highlight-box">
                    <div class="question-title">ชำระเงินหรือยัง?</div>
                    <div class="question-subtext">
                        ยอดรวม: <strong id="modalSummaryTotal" style="color: #16a34a; font-size: 1.15rem;">0.00 บาท</strong> (<span id="modalSummaryItems">0</span> ชิ้น)
                    </div>
                </div>

                <!-- สรุปรายการสินค้าที่จะตัดสต็อก -->
                <div style="font-size: 0.8rem; font-weight: 700; color: #475569; margin-bottom: 0.4rem;">
                    📦 รายการสินค้าที่จะตัดสต็อกทันที:
                </div>
                <div class="modal-summary-box" id="modalItemsList">
                    <!-- รายการจะถูก render ผ่าน JS -->
                </div>

                <!-- 2 ปุ่มกดตามคำสั่ง: ใช่ (ตัดสต็อก) vs ไม่ (ยกเลิก ไม่ตัดสต็อก) -->
                <div class="modal-actions-grid">
                    <!-- ปุ่ม ใช่ -->
                    <button type="button" class="btn-confirm-yes" id="btnConfirmPayYes" onclick="confirmPaymentAndDeductStock()">
                        <span>✅ ใช่</span>
                        <span class="btn-sub-label">(ชำระเงินแล้ว ตัดสต็อกในระบบ)</span>
                    </button>

                    <!-- ปุ่ม ไม่ -->
                    <button type="button" class="btn-confirm-no" id="btnConfirmPayNo" onclick="cancelPaymentNoDeduction()">
                        <span>❌ ไม่</span>
                        <span class="btn-sub-label">(ยกเลิกรายการนี้ ไม่ตัดสต็อก)</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Modal Popup: ใบเสร็จ / ชำระเงินสำเร็จ -->
    <div class="modal-overlay" id="checkoutSuccessModal">
        <div class="modal-card" style="max-width: 440px;">
            <div class="modal-header" style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);">
                <div style="font-size: 2.2rem; margin-bottom: 0.25rem;">🎉</div>
                <h3 style="font-size: 1.35rem; font-weight: 700;">ชำระเงินและตัดสต็อกสำเร็จ!</h3>
                <p style="font-size: 0.85rem; color: #dcfce7;" id="successOrderNo">หมายเลขบิล: ORD-XXXX</p>
            </div>

            <div class="modal-body" style="text-align: center;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 0.5rem; padding: 1rem; margin-bottom: 1.25rem; font-size: 0.9rem; text-align: left;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.4rem;">
                        <span style="color: #64748b;">สาขา:</span>
                        <strong>{{ $currentBranch->name }}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.4rem;">
                        <span style="color: #64748b;">แคชเชียร์:</span>
                        <span>{{ auth()->user()->name }}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.4rem;">
                        <span style="color: #64748b;">เวลาชำระเงิน:</span>
                        <span id="successPaidTime">-</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-top: 1px dashed #cbd5e1; padding-top: 0.5rem; margin-top: 0.5rem;">
                        <span style="font-weight: 700; color: #0f172a;">ยอดชำระสุทธิ:</span>
                        <span id="successTotalPaid" style="font-weight: 800; color: #16a34a; font-size: 1.2rem;">0.00 ฿</span>
                    </div>
                </div>

                <div style="display: flex; gap: 0.75rem;">
                    <button type="button" class="btn-confirm-yes" style="flex: 1; padding: 0.75rem;" onclick="closeSuccessAndNewSale()">
                        <span>✨ ขายบิลถัดไป</span>
                    </button>
                    <a href="#" id="btnViewReceiptFull" target="_blank" class="btn-confirm-no" style="flex: 1; padding: 0.75rem; text-decoration: none;">
                        <span>🖨️ ดูใบเสร็จ</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toastNotify" class="toast-notify"></div>

    <!-- 5. Client Script: ตะกร้าสินค้า, การยืนยัน, และการตัดสต็อก -->
    <script>
        // State
        const CURRENT_BRANCH_ID = {{ $currentBranch->id }};
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        let cart = []; // [{ variantId, name, price, qty, maxStock }]

        // อัปเดตราคาและสต็อกเมื่อสลับไซส์ใน Dropdown
        function onVariantChange(productId) {
            const select = document.getElementById(`variantSelect-${productId}`);
            const selectedOpt = select.options[select.selectedIndex];
            const price = parseFloat(selectedOpt.getAttribute('data-price')) || 0;
            const stock = parseInt(selectedOpt.getAttribute('data-stock')) || 0;

            document.getElementById(`priceDisplay-${productId}`).innerText = price.toLocaleString('th-TH') + ' ฿';
            
            const stockLabel = document.getElementById(`stockLabel-${productId}`);
            if (stock > 0) {
                stockLabel.innerHTML = `<span class="stock-badge stock-in">สต็อก: ${stock}</span>`;
            } else {
                stockLabel.innerHTML = `<span class="stock-badge stock-out">หมดสต็อก</span>`;
            }
        }

        // ปรับจำนวนใน Card (+ / -)
        function adjustCardQty(productId, delta) {
            const input = document.getElementById(`cardQty-${productId}`);
            let val = parseInt(input.value) || 1;
            val += delta;
            if (val < 1) val = 1;
            if (val > 99) val = 99;
            input.value = val;
        }

        // เพิ่มสินค้าลงในตะกร้า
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

            // ตรวจสอบว่าในตะกร้ามีสินค้านี้อยู่แล้วหรือไม่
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
                cart.push({
                    variantId: variantId,
                    name: fullName,
                    price: price,
                    qty: qtyToAdd,
                    maxStock: stock
                });
            }

            // Reset input ใน card
            qtyInput.value = 1;

            renderCart();
            showToast(`เพิ่ม ${fullName} (${qtyToAdd} ชิ้น) ลงตะกร้าแล้ว`, 'success');
        }

        // แสดงผลรายการในตะกร้า
        function renderCart() {
            const container = document.getElementById('cartItemsContainer');
            const emptyState = document.getElementById('cartEmptyState');
            const btnCheckout = document.getElementById('btnOpenCheckoutModal');

            if (cart.length === 0) {
                container.innerHTML = '';
                container.appendChild(emptyState);
                emptyState.style.display = 'flex';
                btnCheckout.disabled = true;
                document.getElementById('cartTotalItemsText').innerText = '0 ชิ้น';
                document.getElementById('cartTotalPriceText').innerText = '0.00 ฿';
                return;
            }

            emptyState.style.display = 'none';
            container.innerHTML = '';

            let totalItems = 0;
            let totalPrice = 0.00;

            cart.forEach((item, index) => {
                totalItems += item.qty;
                const subtotal = item.qty * item.price;
                totalPrice += subtotal;

                const row = document.createElement('div');
                row.className = 'cart-item-row';
                row.innerHTML = `
                    <div class="cart-item-header">
                        <span>${item.name}</span>
                        <button type="button" class="btn-remove-item" onclick="removeFromCart(${index})" title="ลบรายการ">✕</button>
                    </div>
                    <div class="cart-item-bottom">
                        <div style="font-size: 0.8rem; color: #64748b;">
                            ${item.price.toLocaleString('th-TH')} ฿ × 
                            <span class="qty-stepper" style="display: inline-flex; vertical-align: middle; margin: 0 4px;">
                                <button type="button" class="btn-step" style="width: 22px; height: 24px;" onclick="adjustCartItemQty(${index}, -1)">−</button>
                                <span style="min-width: 24px; text-align: center; font-weight: 700; line-height: 24px; font-size: 0.8rem;">${item.qty}</span>
                                <button type="button" class="btn-step" style="width: 22px; height: 24px;" onclick="adjustCartItemQty(${index}, 1)">+</button>
                            </span>
                        </div>
                        <div class="cart-item-subtotal">${subtotal.toLocaleString('th-TH', {minimumFractionDigits: 2})} ฿</div>
                    </div>
                `;
                container.appendChild(row);
            });

            btnCheckout.disabled = false;
            document.getElementById('cartTotalItemsText').innerText = `${totalItems} ชิ้น`;
            document.getElementById('cartTotalPriceText').innerText = totalPrice.toLocaleString('th-TH', {minimumFractionDigits: 2}) + ' ฿';
        }

        // ปรับจำนวนในตะกร้า
        function adjustCartItemQty(index, delta) {
            if (!cart[index]) return;
            const newQty = cart[index].qty + delta;
            if (newQty <= 0) {
                removeFromCart(index);
                return;
            }
            if (newQty > cart[index].maxStock) {
                showToast(`สินค้ามีคงเหลือเพียง ${cart[index].maxStock} ชิ้น`, 'error');
                return;
            }
            cart[index].qty = newQty;
            renderCart();
        }

        // ลบสินค้าออกจากตะกร้า
        function removeFromCart(index) {
            cart.splice(index, 1);
            renderCart();
        }

        // ล้างตะกร้าทั้งหมด
        function clearCart() {
            if (cart.length === 0) return;
            cart = [];
            renderCart();
            showToast('ล้างรายการสินค้าในตะกร้าเรียบร้อยแล้ว', 'info');
        }

        // กรองสินค้าตามชื่อ/รหัส
        function filterProducts() {
            const query = document.getElementById('productSearchInput').value.toLowerCase().trim();
            const activeTab = document.querySelector('.cat-tab.active')?.getAttribute('data-category') || 'ALL';
            const cards = document.querySelectorAll('.product-card');

            cards.forEach(card => {
                const name = card.getAttribute('data-name').toLowerCase();
                const code = card.getAttribute('data-code').toLowerCase();
                const category = card.getAttribute('data-category');

                const matchesQuery = !query || name.includes(query) || code.includes(query);
                const matchesCat = activeTab === 'ALL' || category === activeTab;

                card.style.display = (matchesQuery && matchesCat) ? 'flex' : 'none';
            });
        }

        // สลับแท็บหมวดหมู่
        function setCategoryFilter(category, button) {
            document.querySelectorAll('.cat-tab').forEach(b => b.classList.remove('active'));
            button.classList.add('active');
            filterProducts();
        }

        // ==========================================
        // 4. Modal Flow: "ชำระเงินหรือยัง?" (Yes / No)
        // ==========================================

        function openCheckoutModal() {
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
                itemRow.className = 'modal-summary-item';
                itemRow.innerHTML = `
                    <span>• ${item.name} <strong>× ${item.qty}</strong></span>
                    <strong style="color: #0284c7;">${subtotal.toLocaleString('th-TH', {minimumFractionDigits: 2})} ฿</strong>
                `;
                listContainer.appendChild(itemRow);
            });

            document.getElementById('modalSummaryItems').innerText = totalItems;
            document.getElementById('modalSummaryTotal').innerText = totalPrice.toLocaleString('th-TH', {minimumFractionDigits: 2}) + ' บาท';

            // แสดง Modal
            document.getElementById('checkoutConfirmModal').style.display = 'flex';
        }

        function closeCheckoutModal() {
            document.getElementById('checkoutConfirmModal').style.display = 'none';
        }

        // กรณีเลือก "ไม่" (ยกเลิกรายการนี้ ไม่ตัดสต็อกอะไร)
        function cancelPaymentNoDeduction() {
            closeCheckoutModal();
            // แจ้งเตือนชัดเจนว่าไม่มีการตัดสต็อก
            showToast('❌ ยกเลิกการชำระเงินแล้ว (ไม่มีการตัดสต็อกสินค้าใดๆ)', 'info');
        }

        // กรณีเลือก "ใช่" (ยืนยันชำระเงินแล้ว ตัดสต็อกใน database ทันที)
        async function confirmPaymentAndDeductStock() {
            const btnYes = document.getElementById('btnConfirmPayYes');
            const originalText = btnYes.innerHTML;
            btnYes.disabled = true;
            btnYes.innerHTML = '<span>⏳ กำลังตัดสต็อก...</span>';

            const payload = {
                branch_id: CURRENT_BRANCH_ID,
                items: cart.map(item => ({
                    variant_id: item.variantId,
                    qty: item.qty,
                    price: item.price
                })),
                note: 'ลูกค้าชำระเงินหน้าร้าน (ยืนยันผ่านหน้า POS Web)'
            };

            try {
                const response = await fetch('{{ route("pos.checkout") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify(payload)
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    // ปิด Modal ยืนยัน
                    closeCheckoutModal();

                    // อัปเดตสต็อกที่แสดงบนหน้าจอทันที
                    cart.forEach(cartItem => {
                        document.querySelectorAll(`option[value="${cartItem.variantId}"]`).forEach(opt => {
                            let currStock = parseInt(opt.getAttribute('data-stock')) || 0;
                            currStock = Math.max(0, currStock - cartItem.qty);
                            opt.setAttribute('data-stock', currStock);
                            const sizename = opt.getAttribute('data-sizename');
                            const price = parseFloat(opt.getAttribute('data-price')) || 0;
                            opt.textContent = `ไซส์ ${sizename} — ${price.toLocaleString('th-TH')}฿ (เหลือ ${currStock})`;
                        });
                    });

                    // Trigger variant change เพื่อรีเฟรช badge
                    document.querySelectorAll('.variant-select').forEach(sel => {
                        const pid = sel.id.replace('variantSelect-', '');
                        onVariantChange(pid);
                    });

                    // แสดง Modal ใบเสร็จสำเร็จ
                    document.getElementById('successOrderNo').innerText = 'หมายเลขบิล: ' + data.order.order_no;
                    document.getElementById('successPaidTime').innerText = data.order.paid_at;
                    document.getElementById('successTotalPaid').innerText = data.order.total_amount.toLocaleString('th-TH', {minimumFractionDigits: 2}) + ' ฿';
                    document.getElementById('btnViewReceiptFull').href = `/pos/receipt/${data.order.id}`;

                    document.getElementById('checkoutSuccessModal').style.display = 'flex';

                    // เคลียร์ตะกร้า
                    cart = [];
                    renderCart();

                    showToast('✅ ' + data.message, 'success');
                } else {
                    alert('⚠️ ไม่สามารถทำรายการได้: ' + (data.message || 'เกิดข้อผิดพลาดในการตัดสต็อก'));
                }
            } catch (err) {
                alert('⚠️ เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์: ' + err.message);
            } finally {
                btnYes.disabled = false;
                btnYes.innerHTML = originalText;
            }
        }

        // ปิด Modal สำเร็จและเริ่มบิลใหม่
        function closeSuccessAndNewSale() {
            document.getElementById('checkoutSuccessModal').style.display = 'none';
        }

        // Toast Helper
        function showToast(message, type = 'info') {
            const toast = document.getElementById('toastNotify');
            toast.className = `toast-notify toast-${type}`;
            toast.innerText = message;
            toast.style.display = 'flex';

            setTimeout(() => {
                toast.style.display = 'none';
            }, 3500);
        }

        // ปิด Modal เมื่อคลิกที่พื้นหลังสีดำ
        window.onclick = function(event) {
            const confirmModal = document.getElementById('checkoutConfirmModal');
            if (event.target === confirmModal) {
                cancelPaymentNoDeduction();
            }
        };
    </script>
</body>
</html>
