{{-- resources/views/admin/partials/sidebar.blade.php --}}
@php
    $active = $active ?? '';
@endphp

<style>
    /* ========== Admin Sidebar & Responsive Mobile Navigation ========== */
    .admin-sidebar {
        width: 264px;
        background: linear-gradient(180deg, #075985 0%, #0b3b65 100%);
        padding: 1.35rem 1rem;
        box-shadow: 8px 0 30px rgba(19, 74, 118, .08);
        display: flex;
        flex-direction: column;
        flex-shrink: 0;
        min-height: 100vh;
        position: relative;
    }

    .sidebar-header-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.35rem 0.65rem 1.15rem;
        margin-bottom: 0.9rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.14);
    }

    .sidebar-header-bar h2 {
        color: #ffffff;
        font-size: 1.05rem;
        font-weight: 700;
        line-height: 1.4;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    /* ปุ่ม 3 ขีด (Hamburger Menu) - ซ่อนบน Desktop */
    .mobile-hamburger-btn {
        display: none;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        gap: 5px;
        width: 42px;
        height: 42px;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.25);
        border-radius: 8px;
        cursor: pointer;
        padding: 8px;
        transition: all 0.2s ease;
    }

    .mobile-hamburger-btn:hover,
    .mobile-hamburger-btn:active {
        background: rgba(255, 255, 255, 0.25);
    }

    /* 3 ขีดเส้น */
    .hamburger-bar {
        display: block;
        width: 22px;
        height: 2.5px;
        background-color: #ffffff;
        border-radius: 2px;
        transition: transform 0.25s ease-in-out, opacity 0.2s ease-in-out;
    }

    /* หมุน 3 ขีดเป็นกากบาท ✕ เมื่อเมนูถูกเปิด */
    .mobile-hamburger-btn.is-active .hamburger-bar:nth-child(1) {
        transform: translateY(7.5px) rotate(45deg);
    }
    .mobile-hamburger-btn.is-active .hamburger-bar:nth-child(2) {
        opacity: 0;
        transform: scale(0.2);
    }
    .mobile-hamburger-btn.is-active .hamburger-bar:nth-child(3) {
        transform: translateY(-7.5px) rotate(-45deg);
    }

    /* เมนูลิงก์ */
    .sidebar-nav-container {
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .sidebar-nav-container a.nav-link-item {
        color: #d3e8f7;
        text-decoration: none;
        padding: 0.65rem 0.75rem;
        border-radius: 0.7rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.25rem;
        font-size: 0.92rem;
        font-weight: 500;
        transition: background 0.18s ease, color 0.18s ease;
    }

    .sidebar-nav-container a.nav-link-item:hover,
    .sidebar-nav-container a.nav-link-item.active {
        background: rgba(255, 255, 255, 0.16);
        color: #ffffff;
        font-weight: 600;
    }

    .sidebar-nav-container a.nav-link-item.link-checkin {
        color: #d6f3ff;
        font-weight: 600;
        background: rgba(255, 255, 255, 0.12);
        margin-top: 0.5rem;
        border: 1px dashed rgba(255, 255, 255, 0.22);
    }
    .sidebar-nav-container a.nav-link-item.link-checkin:hover {
        background: rgba(255, 255, 255, 0.22);
    }

    .sidebar-footer-user {
        margin-top: auto;
        padding-top: 1rem;
        border-top: 1px solid rgba(255, 255, 255, 0.14);
    }

    .sidebar-footer-user p {
        font-size: 0.85rem;
        color: #94a3b8;
        margin-bottom: 0.4rem;
    }

    .sidebar-footer-user p strong {
        color: #ffffff;
    }

    .btn-sidebar-logout {
        background: none;
        border: none;
        color: #fca5a5;
        cursor: pointer;
        padding: 0.35rem 0;
        font-size: 0.875rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        transition: color 0.15s;
    }

    .btn-sidebar-logout:hover {
        color: #ffffff;
    }

    /* ========== Mobile Screen Styles (จอโทรศัพท์ <= 768px) ========== */
    @media (max-width: 768px) {
        body {
            display: block !important;
            min-height: auto !important;
        }

        .admin-sidebar {
            width: 100% !important;
            min-height: auto !important;
            padding: 0 !important;
            position: sticky !important;
            top: 0 !important;
            z-index: 1000 !important;
            box-shadow: 0 4px 18px rgba(7, 89, 133, 0.3) !important;
        }

        .sidebar-header-bar {
            padding: 0.85rem 1.15rem !important;
            margin-bottom: 0 !important;
            border-bottom: none !important;
        }

        .sidebar-header-bar h2 {
            font-size: 1.05rem !important;
        }

        /* แสดงปุ่ม 3 ขีดที่มุมขวาบน */
        .mobile-hamburger-btn {
            display: flex !important;
        }

        /* ค่าเริ่มต้นบนมือถือ: ซ่อนเมนูไว้ */
        .sidebar-nav-container {
            display: none;
            flex-direction: column;
            padding: 0.75rem 1.15rem 1.25rem !important;
            background: #093c66 !important;
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            max-height: calc(85vh - 58px);
            overflow-y: auto;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35);
            animation: mobileMenuSlideDown 0.22s ease-out forwards;
        }

        /* เมื่อกดปุ่ม 3 ขีด: แสดงเมนูให้เลือก */
        .sidebar-nav-container.is-open {
            display: flex !important;
        }

        @keyframes mobileMenuSlideDown {
            from {
                opacity: 0;
                transform: translateY(-8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .sidebar-nav-container a.nav-link-item {
            padding: 0.75rem 0.9rem !important;
            font-size: 0.95rem !important;
            margin-bottom: 0.35rem !important;
            border-radius: 0.6rem !important;
        }

        .sidebar-footer-user {
            margin-top: 0.75rem !important;
            padding-top: 0.85rem !important;
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            flex-wrap: wrap !important;
            gap: 0.5rem !important;
        }

        .sidebar-footer-user p {
            margin-bottom: 0 !important;
        }
    }
</style>

<aside class="admin-sidebar" id="adminSidebarComponent">
    <div class="sidebar-header-bar">
        <h2>
            <img src="{{ asset('images/logo.png') }}" alt="Logo" style="width: 32px; height: 32px; object-fit: contain; border-radius: 6px; background: rgba(255,255,255,0.95); padding: 2px; box-shadow: 0 2px 6px rgba(0,0,0,0.15);">
            <span>ร้านชุดพยาบาล มินลดา</span>
        </h2>
        <button type="button" 
                class="mobile-hamburger-btn" 
                id="mobileMenuToggleBtn" 
                aria-label="เปิดเมนูนำทาง" 
                aria-expanded="false">
            <span class="hamburger-bar"></span>
            <span class="hamburger-bar"></span>
            <span class="hamburger-bar"></span>
        </button>
    </div>

    <nav class="sidebar-nav-container" id="sidebarNavContainer">
        <a href="{{ route('admin.dashboard') }}" class="nav-link-item {{ $active === 'dashboard' ? 'active' : '' }}">
            <span>📊</span> แดชบอร์ด
        </a>
        <a href="{{ route('pos.index') }}" class="nav-link-item {{ $active === 'pos' ? 'active' : '' }}">
            <span>💳</span> ขายหน้าร้าน (POS)
        </a>
        <a href="{{ route('admin.sales.index') }}" class="nav-link-item {{ $active === 'sales' ? 'active' : '' }}">
            <span>💰</span> สรุปยอดขาย 4 สาขา (POS)
        </a>
        <a href="{{ route('admin.branches.index') }}" class="nav-link-item {{ $active === 'branches' ? 'active' : '' }}">
            <span>🏢</span> จัดการสาขา
        </a>
        <a href="{{ route('admin.employees.index') }}" class="nav-link-item {{ $active === 'employees' ? 'active' : '' }}">
            <span>👥</span> พนักงาน
        </a>
        <a href="{{ route('admin.devices.index') }}" class="nav-link-item {{ $active === 'devices' ? 'active' : '' }}">
            <span>📱</span> เครื่องพนักงาน
        </a>
        <a href="{{ route('admin.products.index') }}" class="nav-link-item {{ $active === 'products' ? 'active' : '' }}">
            <span>👗</span> สินค้าและไซส์
        </a>
        <a href="{{ route('admin.stock.index') }}" class="nav-link-item {{ $active === 'stock' ? 'active' : '' }}">
            <span>📦</span> สต็อกสินค้า
        </a>
        <a href="{{ route('admin.stock-counts.index') }}" class="nav-link-item {{ $active === 'stock-counts' ? 'active' : '' }}">
            <span>📋</span> รายงานนับสต็อก
        </a>
        <a href="{{ route('admin.attendances.index') }}" class="nav-link-item {{ $active === 'attendances' ? 'active' : '' }}">
            <span>⏰</span> บันทึกเข้า-ออกงาน
        </a>
        <a href="{{ route('admin.checklist-templates.index') }}" class="nav-link-item {{ $active === 'checklist-templates' ? 'active' : '' }}">
            <span>📝</span> แม่แบบเช็คลิสต์
        </a>
        <a href="{{ route('admin.checklist-reviews.index') }}" class="nav-link-item {{ $active === 'checklist-reviews' ? 'active' : '' }}">
            <span>🔍</span> รีวิวเช็คลิสต์
        </a>
        <a href="{{ route('admin.closings.index') }}" class="nav-link-item {{ $active === 'closings' ? 'active' : '' }}">
            <span>🚪</span> รายการปิดร้าน
        </a>
        <a href="{{ route('admin.settings.edit') }}" class="nav-link-item {{ $active === 'settings' ? 'active' : '' }}">
            <span>⚙️</span> ตั้งค่าระบบ
        </a>
        <a href="{{ route('test.checkin') }}" class="nav-link-item link-checkin">
            <span>⏰</span> เช็คชื่อพนักงาน
        </a>

        <div class="sidebar-footer-user">
            <p>เข้าใช้งานโดย: <strong>{{ auth()->user()->name }}</strong></p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-sidebar-logout">🚪 ออกจากระบบ</button>
            </form>
        </div>
    </nav>
</aside>

<script>
    (function () {
        const toggleBtn = document.getElementById('mobileMenuToggleBtn');
        const navContainer = document.getElementById('sidebarNavContainer');

        if (toggleBtn && navContainer) {
            toggleBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                const isOpen = navContainer.classList.toggle('is-open');
                toggleBtn.classList.toggle('is-active', isOpen);
                toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });

            // ปิดเมนูเมื่อคลิกพื้นที่ด้านนอก
            document.addEventListener('click', function (e) {
                if (!toggleBtn.contains(e.target) && !navContainer.contains(e.target)) {
                    navContainer.classList.remove('is-open');
                    toggleBtn.classList.remove('is-active');
                    toggleBtn.setAttribute('aria-expanded', 'false');
                }
            });
        }
    })();
</script>
