<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>เช็คชื่อพนักงาน — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f1f5f9; color: #1e293b; padding: 1rem; display: flex; justify-content: center; min-height: 100vh; }
        .container { max-width: 680px; width: 100%; background: #ffffff; padding: 1.5rem; border-radius: 0.75rem; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); border: 1px solid #e2e8f0; }
        
        h1 { font-size: 1.35rem; font-weight: 700; color: #0f172a; margin-bottom: 0.25rem; display: flex; align-items: center; gap: 0.5rem; }
        p.subtitle { color: #64748b; font-size: 0.875rem; margin-bottom: 1.25rem; }
        
        .section { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 0.5rem; padding: 1rem; margin-bottom: 1rem; }
        .section-title { font-weight: 700; font-size: 0.9375rem; color: #334155; margin-bottom: 0.625rem; display: flex; align-items: center; justify-content: space-between; }
        
        label { display: block; font-size: 0.8125rem; font-weight: 600; color: #475569; margin-bottom: 0.25rem; }
        input[type="text"] {
            width: 100%; padding: 0.625rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; font-size: 0.9375rem; background: white; margin-bottom: 0.5rem;
        }
        input:focus { outline: none; border-color: #0284c7; ring: 2px #0284c7; }
        
        .btn-group { display: flex; flex-wrap: wrap; gap: 0.375rem; margin-bottom: 0.75rem; }
        .btn-employee {
            background: #ffffff; color: #334155; border: 1.5px solid #cbd5e1; border-radius: 0.375rem; padding: 0.45rem 0.65rem; font-size: 0.8125rem; cursor: pointer; font-weight: 500; transition: all 0.15s;
        }
        .btn-employee:hover { background: #f1f5f9; border-color: #94a3b8; }
        .btn-employee.active { background: #0284c7; color: #ffffff; border-color: #0284c7; font-weight: 600; box-shadow: 0 1px 3px rgba(2, 132, 199, 0.3); }
        
        .btn-action {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            padding: 0.85rem 1.25rem; font-size: 1rem; font-weight: 600; border-radius: 0.5rem; border: none; cursor: pointer; transition: all 0.15s ease-in-out;
        }
        .btn-action:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn-checkin { background: #16a34a; color: white; flex: 1; }
        .btn-checkin:hover:not(:disabled) { background: #15803d; }
        .btn-checkout { background: #dc2626; color: white; flex: 1; }
        .btn-checkout:hover:not(:disabled) { background: #b91c1c; }
        
        .btn-util {
            background: #e2e8f0; color: #334155; border: 1px solid #cbd5e1; border-radius: 0.375rem; padding: 0.35rem 0.65rem; font-size: 0.775rem; cursor: pointer; font-weight: 500; transition: all 0.15s;
        }
        .btn-util:hover { background: #cbd5e1; }
        .btn-util-blue { background: #e0f2fe; color: #0369a1; border-color: #bae6fd; }
        .btn-util-blue:hover { background: #bae6fd; }
        
        /* สถานะ GPS */
        .gps-status-card {
            padding: 0.75rem 1rem; border-radius: 0.5rem; margin-bottom: 0.75rem; font-size: 0.875rem; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;
        }
        .gps-loading { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .gps-success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
        .gps-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        
        .gps-details-grid {
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem; background: #ffffff; padding: 0.75rem; border-radius: 0.375rem; border: 1px solid #e2e8f0; font-size: 0.8125rem; margin-top: 0.5rem;
        }
        .gps-data-label { color: #64748b; font-size: 0.75rem; }
        .gps-data-val { font-weight: 700; color: #0f172a; word-break: break-all; }
        
        .distance-card {
            padding: 0.875rem; border-radius: 0.5rem; font-weight: 600; font-size: 0.9375rem; text-align: center; margin-top: 0.75rem;
        }
        .distance-ok { background: #dcfce7; color: #15803d; border: 1.5px solid #86efac; }
        .distance-fail { background: #fee2e2; color: #b91c1c; border: 1.5px solid #fca5a5; }
        .distance-warn { background: #fef3c7; color: #b45309; border: 1.5px solid #fde68a; }
        
        .alert-box {
            display: none; padding: 0.875rem 1rem; border-radius: 0.5rem; font-size: 0.875rem; margin-bottom: 1rem; line-height: 1.5;
        }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        
        table { width: 100%; border-collapse: collapse; font-size: 0.775rem; margin-top: 0.5rem; }
        th, td { border: 1px solid #e2e8f0; padding: 0.45rem 0.5rem; text-align: left; }
        th { background: #f8fafc; font-weight: 600; color: #475569; }
        .badge { display: inline-block; padding: 0.15rem 0.45rem; border-radius: 9999px; font-size: 0.7rem; font-weight: 600; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-amber { background: #fef3c7; color: #b45309; }
        .badge-red { background: #fee2e2; color: #b91c1c; }
        
        .pulse {
            display: inline-block; width: 8px; height: 8px; border-radius: 50%; background-color: #22c55e;
            box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); animation: pulse 1.6s infinite; margin-right: 4px;
        }
        @keyframes pulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(34, 197, 94, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
        }
        :root { color-scheme: light; }
        body { position: relative; overflow-x: hidden; padding: clamp(1rem, 3vw, 2.5rem); background: radial-gradient(ellipse at 10% 0%, #e0f2fe 0, transparent 34%), #f3f8fd; color: #17334c; }
        .container { max-width: 1000px; padding: clamp(1.1rem, 3vw, 2rem); border: 1px solid #e1edf6; border-radius: 1.25rem; box-shadow: 0 18px 55px rgba(24, 78, 119, .09); }
        h1 { color: #11456d; font-size: clamp(1.25rem, 3vw, 1.8rem); letter-spacing: -.025em; }
        p.subtitle { margin-bottom: 1.5rem; line-height: 1.65; }
        .section { padding: clamp(.9rem, 2vw, 1.25rem); margin-bottom: 1rem; border-color: #e1edf6; border-radius: .9rem; background: #f8fbfe; }
        .section-title { color: #17496e; }
        label { color: #33536e; }
        input[type="text"] { padding: .72rem .8rem; border-color: #d3e3ef; border-radius: .65rem; }
        input:focus { outline: 3px solid #c5e8fb; border-color: #188dc4; }
        .btn-employee { padding: .55rem .8rem; border-color: #d4e4ef; border-radius: .65rem; }
        .btn-employee.active { background: #087eb8; border-color: #087eb8; }
        .btn-action { min-height: 50px; border-radius: .75rem; }
        .btn-checkin { background: #087eb8; }
        .btn-checkin:hover:not(:disabled) { background: #066b9e; }
        .btn-checkout { background: #e8f4fb; border: 1px solid #c6e3f3; color: #12628d; }
        .btn-checkout:hover:not(:disabled) { background: #d8edf9; }
        .btn-util { border-radius: .55rem; }
        .gps-status-card { border-radius: .7rem; }
        .gps-success { background: #effaf7; border-color: #b9e8d8; color: #17634e; }
        .gps-loading { background: #f0f8fd; color: #236488; border-color: #cde8f7; }
        .gps-details-grid { border-color: #e1edf6; border-radius: .7rem; padding: .9rem; }
        .gps-data-val { color: #17496e; }
        .distance-card { border-radius: .75rem; }
        .distance-ok { background: #effaf7; color: #17634e; border-color: #b9e8d8; }
        .distance-warn { background: #f0f8fd; color: #236488; border-color: #cde8f7; }
        .alert-success { background: #effaf7; color: #17634e; border-color: #b9e8d8; }
        #branchInfoBox { border-color: #e1edf6 !important; border-radius: .7rem !important; padding: .85rem !important; }
        table { min-width: 680px; }
        th { background: #f0f7fc; color: #42627c; }
        td, th { border-color: #e7eff5; padding: .6rem; }
        @media (max-width: 640px) {
            body { padding: .7rem; }
            .container { padding: 1rem; border-radius: 1rem; }
            .gps-status-card { align-items: flex-start; flex-direction: column; }
            .gps-details-grid { grid-template-columns: 1fr; gap: .7rem; }
            .btn-action { width: 100%; }
            .section > div[style*="display: flex"] { flex-direction: column; }
            table { min-width: 650px; }
        }
    </style>
</head>
<body>
    <div class="container">
        @auth
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid #e1edf6; flex-wrap: wrap; gap: 0.5rem;">
            <div style="font-size: 0.875rem;">
                <span style="color: #64748b;">เข้าใช้งานโดย:</span>
                <strong style="color: #0369a1;">{{ auth()->user()->name }} ({{ auth()->user()->employee_code }})</strong>
                <a href="{{ route('pos.index') }}" style="margin-left: 0.5rem; color: #166534; text-decoration: none; font-weight: 600; font-size: 0.825rem; background: #dcfce7; padding: 0.25rem 0.65rem; border-radius: 0.375rem; border: 1px solid #86efac; display: inline-flex; align-items: center; gap: 0.3rem;">💳 หน้าชำระเงิน (POS)</a>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" style="margin-left: 0.75rem; color: #0284c7; text-decoration: none; font-weight: 600; font-size: 0.825rem; background: #e0f2fe; padding: 0.25rem 0.6rem; border-radius: 0.375rem;">📊 แดชบอร์ดแอดมิน</a>
                @endif
            </div>
            <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                @csrf
                <button type="submit" style="background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 0.3rem 0.75rem; border-radius: 0.375rem; cursor: pointer; font-size: 0.8rem; font-weight: 600;">🚪 ออกจากระบบ</button>
            </form>
        </div>
        @endauth

        @if(session('error'))
        <div style="background: #fee2e2; border: 1.5px solid #fca5a5; color: #991b1b; padding: 0.75rem 1rem; border-radius: 0.5rem; margin-bottom: 1rem; font-size: 0.875rem; font-weight: 500;">
            ⚠️ {{ session('error') }}
        </div>
        @endif

        <h1 style="display: flex; align-items: center; gap: 0.6rem;">
            <img src="{{ asset('images/logo.png') }}" alt="Logo" style="width: 38px; height: 38px; object-fit: contain; border-radius: 8px;">
            <span>⏰ ทดสอบระบบเช็คชื่อเข้า-ออกงาน</span>
        </h1>
        <p class="subtitle">ยืนยันตำแหน่งจากอุปกรณ์ของคุณ เพื่อบันทึกเวลาเข้าทำงานภายในรัศมีสาขา 50 เมตร</p>

        <!-- กล่องแจ้งเตือนผลลัพธ์ -->
        <div id="alertBox" class="alert-box"></div>

        <!-- กล่องสถานะ GPS จริงจากเครื่อง -->
        <div class="section" style="border: 1.5px solid #0284c7; background: #f0f9ff;">
            <div class="section-title" style="color: #0369a1;">
                <span>📡 พิกัด GPS จริงจากเครื่องนี้ (Real Device Location)</span>
                <button type="button" class="btn-util btn-util-blue" onclick="requestRealGps(true)">
                    🔄 รีเฟรชพิกัด GPS
                </button>
            </div>

            <!-- กล่องแจ้งสถานะสิทธิ์ GPS -->
            <div id="gpsStatusCard" class="gps-status-card gps-loading">
                <span id="gpsStatusText">⏳ กำลังขอสิทธิ์และค้นหาพิกัด GPS จริงจากอุปกรณ์ของคุณ...</span>
                <button id="btnGrantPermission" type="button" class="btn-util" style="display: none;" onclick="requestRealGps(true)">
                    🔑 ลองขอสิทธิ์อีกครั้ง
                </button>
            </div>

            <!-- แสดงค่าพิกัดจริงที่อ่านได้จาก Browser Geolocation API (อ่านอย่างเดียว ไม่สามารถแก้ไขได้) -->
            <div class="gps-details-grid">
                <div>
                    <div class="gps-data-label">ละติจูด (Lat จริง):</div>
                    <div id="dispRealLat" class="gps-data-val">-</div>
                </div>
                <div>
                    <div class="gps-data-label">ลองจิจูด (Lng จริง):</div>
                    <div id="dispRealLng" class="gps-data-val">-</div>
                </div>
                <div>
                    <div class="gps-data-label">ความแม่นยำ (GPS Accuracy):</div>
                    <div id="dispRealAccuracy" class="gps-data-val">-</div>
                </div>
            </div>

            <!-- กล่องคำแนะนำกรณีทดสอบบนคอมพิวเตอร์และ Accuracy เกินเกณฑ์ -->
            <div id="pcAccuracyNotice" style="display: none; background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 0.5rem; padding: 0.75rem; margin-top: 0.75rem; font-size: 0.8125rem; color: #92400e; line-height: 1.5;">
                <div style="font-weight: 700; margin-bottom: 0.25rem;">💻 คำแนะนำ: สำหรับการทดสอบบนคอมพิวเตอร์ / โน้ตบุ๊ก</div>
                <div>ระยะทางของคุณผ่านเกณฑ์รัศมี 50 เมตรแล้ว แต่เบราว์เซอร์บนคอมพิวเตอร์ไม่มีชิปดาวเทียม GPS จึงส่งค่าความแม่นยำจาก Wi-Fi มาที่ <span id="lblAccNotice" style="font-weight: 700;">±64 ม.</span> (เกินเกณฑ์ความปลอดภัยมือถือที่ ≤ {{ (int)$maxAccuracy }} ม.)</div>
                <div style="margin-top: 0.5rem; padding-top: 0.4rem; border-top: 1px dashed #fcd34d; display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center;">
                    <label style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 700; color: #166534; cursor: pointer;">
                        <input type="checkbox" id="chkAllowPcAccuracy" checked>
                        <span>✔ เปิดโหมดทดสอบบนคอมพิวเตอร์ (ยอมรับพิกัด Wi-Fi เพื่อให้เช็คอินได้)</span>
                    </label>
                    <button type="button" class="btn-util btn-util-blue" onclick="setMaxAccuracyGlobal(100)">
                        ⚙️ ปรับเกณฑ์ระบบเป็น 100 ม.
                    </button>
                    @if($maxAccuracy > 40)
                    <button type="button" class="btn-util" onclick="setMaxAccuracyGlobal(40)">
                        🔄 คืนค่าเกณฑ์มาตรฐาน 40 ม.
                    </button>
                    @endif
                </div>
            </div>
        </div>

        <!-- 1. เลือกรหัสพนักงานและสาขา -->
        <div class="section">
            <div class="section-title">
                <span>👤 1. เลือกรหัสพนักงานสำหรับทดสอบ</span>
            </div>

            <div class="btn-group">
                @foreach($employees as $index => $emp)
                    <button type="button" 
                        class="btn-employee {{ $index === 0 ? 'active' : '' }}" 
                        data-code="{{ $emp->employee_code }}"
                        data-name="{{ $emp->name }}"
                        data-branch-id="{{ $emp->branch_id }}"
                        data-branch-name="{{ $emp->branch?->name }}"
                        data-branch-code="{{ $emp->branch?->code }}"
                        data-branch-lat="{{ $emp->branch?->lat }}"
                        data-branch-lng="{{ $emp->branch?->lng }}"
                        data-open="{{ $emp->branch?->open_time }}"
                        data-close="{{ $emp->branch?->close_time }}"
                        onclick="selectEmployee(this)">
                        {{ $emp->employee_code }} ({{ $emp->branch?->name }})
                    </button>
                @endforeach
                @foreach($admins as $adm)
                    <button type="button" 
                        class="btn-employee" 
                        style="border-color: #a5b4fc; color: #4338ca;"
                        data-code="{{ $adm->employee_code }}"
                        data-name="{{ $adm->name }}"
                        data-branch-id=""
                        data-branch-name="ผู้ดูแลระบบกลาง (Admin)"
                        data-branch-code="ADMIN"
                        data-branch-lat=""
                        data-branch-lng=""
                        data-open="08:30:00"
                        data-close="18:30:00"
                        onclick="selectEmployee(this)">
                        {{ $adm->employee_code }} (Admin)
                    </button>
                @endforeach
            </div>

            <input type="hidden" id="selectedEmployeeCode" value="{{ $employees->first()?->employee_code ?? 'KKC-001' }}">
            <input type="hidden" id="selectedBranchId" value="{{ $employees->first()?->branch_id ?? '' }}">

            <div id="branchInfoBox" style="font-size: 0.8125rem; color: #334155; background: white; padding: 0.625rem; border-radius: 0.375rem; border: 1px solid #cbd5e1; line-height: 1.6;">
                กำลังเลือก: <strong id="lblEmpName">{{ $employees->first()?->name }} ({{ $employees->first()?->employee_code }})</strong><br>
                สาขา: <strong id="lblBranchName">{{ $employees->first()?->branch?->name }}</strong> | 
                เวลาเปิด-ปิด: <span id="lblBranchHours">{{ $employees->first()?->branch?->open_time }} - {{ $employees->first()?->branch?->close_time }}</span><br>
                พิกัดเป้าหมายสาขา: <span id="lblBranchCoords">{{ $employees->first()?->branch?->lat }}, {{ $employees->first()?->branch?->lng }}</span>
            </div>

            <!-- เครื่องมือช่วยทดสอบ: ปรับพิกัดสาขาให้ตรงกับจุดที่ยืนอยู่จริง -->
            <div id="alignLocationTools" style="margin-top: 0.625rem; padding-top: 0.5rem; border-top: 1px dashed #cbd5e1; display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center;">
                <span style="font-size: 0.75rem; color: #64748b;">กรณีทดสอบนอกสถานที่:</span>
                <button type="button" class="btn-util btn-util-blue" onclick="setBranchToMyCurrentLocation()">
                    📍 ย้ายพิกัดสาขานี้มาที่จุดฉันยืนอยู่ตอนนี้ (เพื่อทดสอบเช็คเข้าสำเร็จ)
                </button>
                <button type="button" class="btn-util" onclick="resetBranchLocation()">
                    🔄 รีเซ็ตพิกัดสาขากลับค่าเริ่มต้นหน้าร้าน
                </button>
            </div>
        </div>

        <!-- 2. ตรวจสอบระยะห่างจากพิกัดจริง (Geofence Distance) -->
        <div id="distanceCard" class="distance-card distance-warn">
            ⏳ กำลังคำนวณระยะห่างระหว่างอุปกรณ์กับสาขา...
        </div>

        <!-- 3. ปุ่มกดเช็คชื่อ เข้างาน / ออกงาน -->
        <div class="section" style="margin-top: 1rem;">
            <div style="margin-bottom: 0.75rem;">
                <label for="checkoutNote">หมายเหตุ / เหตุผล (ระบุเมื่อออกงานก่อนเวลาปิดร้าน):</label>
                <input type="text" id="checkoutNote" placeholder="เช่น ขออนุญาตไปพบแพทย์, ธุระด่วน">
            </div>

            <div style="display: flex; gap: 0.75rem;">
                <button type="button" id="btnCheckIn" class="btn-action btn-checkin" onclick="submitAttendance('check-in')" disabled>
                    🟢 เช็คชื่อเข้างาน (Check In)
                </button>
                <button type="button" id="btnCheckOut" class="btn-action btn-checkout" onclick="submitAttendance('check-out')" disabled>
                    🔴 เช็คชื่อออกงาน (Check Out)
                </button>
            </div>
        </div>

        <!-- 4. ประวัติการเช็คชื่อวันนี้ -->
        <div style="margin-top: 1.5rem; border-top: 1px solid #e2e8f0; padding-top: 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <strong style="color: #334155; font-size: 0.875rem;">📋 ประวัติการเช็คชื่อวันนี้ ({{ $today }})</strong>
                <button type="button" class="btn-util" onclick="location.reload()">🔄 รีเฟรช</button>
            </div>

            @if($recentAttendances->isEmpty())
                <p style="color: #94a3b8; font-size: 0.8125rem; text-align: center; padding: 1rem;">ยังไม่มีรายการเช็คชื่อวันนี้</p>
            @else
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>รหัส / ชื่อ</th>
                                <th>สาขา</th>
                                <th>เข้างาน</th>
                                <th>ออกงาน</th>
                                <th>สถานะ</th>
                                <th>ระยะห่าง</th>
                                <th>หมายเหตุ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentAttendances as $att)
                                <tr>
                                    <td><strong>{{ $att->user?->employee_code }}</strong><br><span style="color: #64748b; font-size: 0.7rem;">{{ $att->user?->name }}</span></td>
                                    <td>{{ $att->branch?->name }}</td>
                                    <td style="color: #166534; font-weight: 600;">
                                        {{ $att->check_in_at ? $att->check_in_at->format('H:i:s') : '-' }}
                                    </td>
                                    <td style="color: #991b1b; font-weight: 600;">
                                        {{ $att->check_out_at ? $att->check_out_at->format('H:i:s') : '-' }}
                                    </td>
                                    <td>
                                        @if($att->status->value === 'on_time')
                                            <span class="badge badge-green">ตรงเวลา</span>
                                        @elseif($att->status->value === 'late')
                                            <span class="badge badge-amber">สาย {{ $att->late_minutes }} น.</span>
                                        @elseif($att->status->value === 'early_leave')
                                            <span class="badge badge-amber">ออกก่อนเวลา</span>
                                        @elseif($att->status->value === 'absent')
                                            <span class="badge badge-red">ขาดงาน</span>
                                        @else
                                            <span class="badge badge-amber">{{ $att->status->value }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $att->check_in_distance_m !== null ? number_format($att->check_in_distance_m, 1) . ' ม.' : '-' }}</td>
                                    <td style="color: #64748b; font-size: 0.75rem;">{{ $att->note ?? $att->manual_reason ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <script>
        // สถานะพิกัด GPS จริงจากอุปกรณ์
        let realLat = null;
        let realLng = null;
        let realAccuracy = null;
        let isGpsReady = false;

        // ข้อมูลพนักงานและสาขาที่เลือกปัจจุบัน
        let currentTargetLat = {{ $employees->first()?->branch?->lat ?? 'null' }};
        let currentTargetLng = {{ $employees->first()?->branch?->lng ?? 'null' }};
        let currentBranchId = {{ $employees->first()?->branch_id ?? 'null' }};
        let currentEmpCode = '{{ $employees->first()?->employee_code ?? "KKC-001" }}';

        // ขอสิทธิ์พิกัดจริงจากเบราว์เซอร์ทันทีที่เปิดหน้า
        window.addEventListener('DOMContentLoaded', () => {
            requestRealGps(false);
        });

        /**
         * ขอสิทธิ์ Geolocation จากอุปกรณ์
         */
        function requestRealGps(showFeedback = false) {
            const statusCard = document.getElementById('gpsStatusCard');
            const statusText = document.getElementById('gpsStatusText');
            const btnGrant = document.getElementById('btnGrantPermission');
            const btnCheckIn = document.getElementById('btnCheckIn');
            const btnCheckOut = document.getElementById('btnCheckOut');

            statusCard.className = 'gps-status-card gps-loading';
            statusText.innerText = '⏳ กำลังขอสิทธิ์และค้นหาพิกัด GPS จริงจากอุปกรณ์ของคุณ...';
            btnGrant.style.display = 'none';

            if (!('geolocation' in navigator)) {
                statusCard.className = 'gps-status-card gps-error';
                statusText.innerText = '❌ อุปกรณ์หรือเบราว์เซอร์นี้ไม่รองรับระบบระบุตำแหน่งพิกัด (Geolocation)';
                return;
            }

            navigator.geolocation.getCurrentPosition(
                // 1. สำเร็จ: ได้รับพิกัดจริง
                (position) => {
                    realLat = position.coords.latitude;
                    realLng = position.coords.longitude;
                    realAccuracy = position.coords.accuracy;
                    isGpsReady = true;

                    document.getElementById('dispRealLat').innerText = realLat.toFixed(7);
                    document.getElementById('dispRealLng').innerText = realLng.toFixed(7);
                    document.getElementById('dispRealAccuracy').innerText = `±${realAccuracy.toFixed(1)} ม.`;

                    let maxAcc = {{ (int) $maxAccuracy }};
                    let accBadge = realAccuracy <= maxAcc ? '🟢 ปกติ' : '⚠️ เกิน ' + maxAcc + ' ม.';
                    statusCard.className = 'gps-status-card gps-success';
                    statusText.innerHTML = `<span class="pulse"></span> <strong>ได้รับพิกัด GPS จริงเรียบร้อยแล้ว</strong> (ความแม่นยำ: ${accBadge})`;

                    const notice = document.getElementById('pcAccuracyNotice');
                    if (notice) {
                        if (realAccuracy > maxAcc) {
                            notice.style.display = 'block';
                            document.getElementById('lblAccNotice').innerText = `±${realAccuracy.toFixed(1)} ม. (เกณฑ์ปกติ ≤ ${maxAcc} ม.)`;
                        } else {
                            notice.style.display = 'none';
                        }
                    }

                    btnCheckIn.disabled = false;
                    btnCheckOut.disabled = false;

                    updateDistanceCard();

                    if (showFeedback) {
                        showAlert('success', '📡 อัปเดตพิกัด GPS จริงจากอุปกรณ์เรียบร้อยแล้ว');
                    }
                },
                // 2. ล้มเหลว: ผู้ใช้ปฏิเสธหรืออุปกรณ์ปิด GPS
                (error) => {
                    isGpsReady = false;
                    realLat = null;
                    realLng = null;
                    realAccuracy = null;

                    btnCheckIn.disabled = true;
                    btnCheckOut.disabled = true;

                    document.getElementById('dispRealLat').innerText = '-';
                    document.getElementById('dispRealLng').innerText = '-';
                    document.getElementById('dispRealAccuracy').innerText = '-';

                    statusCard.className = 'gps-status-card gps-error';
                    btnGrant.style.display = 'inline-block';

                    let errorMsg = '';
                    switch (error.code) {
                        case error.PERMISSION_DENIED:
                            errorMsg = '❌ คุณปฏิเสธการให้สิทธิ์เข้าถึงตำแหน่ง (กรุณากดเปิดสิทธิ์ Location ในเบราว์เซอร์)';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMsg = '❌ ไม่สามารถค้นหาตำแหน่งได้ (กรุณาเปิด GPS/Location บนเครื่อง)';
                            break;
                        case error.TIMEOUT:
                            errorMsg = '❌ หมดเวลาในการค้นหาพิกัด GPS กรุณากดลองใหม่อีกครั้ง';
                            break;
                        default:
                            errorMsg = '❌ เกิดข้อผิดพลาดในการดึงพิกัด: ' + error.message;
                    }

                    statusText.innerText = errorMsg;
                    updateDistanceCard();
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        }

        /**
         * เลือกรหัสพนักงาน
         */
        function selectEmployee(button) {
            document.querySelectorAll('.btn-employee').forEach(btn => btn.classList.remove('active'));
            button.classList.add('active');

            const code = button.getAttribute('data-code');
            const name = button.getAttribute('data-name');
            const branchId = button.getAttribute('data-branch-id');
            const branchName = button.getAttribute('data-branch-name');
            const branchLat = button.getAttribute('data-branch-lat');
            const branchLng = button.getAttribute('data-branch-lng');
            const openTime = button.getAttribute('data-open');
            const closeTime = button.getAttribute('data-close');

            currentEmpCode = code;
            currentBranchId = branchId || null;
            currentTargetLat = (branchLat && branchLat !== '') ? parseFloat(branchLat) : null;
            currentTargetLng = (branchLng && branchLng !== '') ? parseFloat(branchLng) : null;

            document.getElementById('selectedEmployeeCode').value = code;
            document.getElementById('selectedBranchId').value = branchId;

            document.getElementById('lblEmpName').innerText = `${name} (${code})`;
            document.getElementById('lblBranchName').innerText = branchName;
            document.getElementById('lblBranchHours').innerText = `${openTime} - ${closeTime}`;
            document.getElementById('lblBranchCoords').innerText = (currentTargetLat && currentTargetLng) 
                ? `${currentTargetLat.toFixed(7)}, ${currentTargetLng.toFixed(7)}` 
                : 'ยังไม่มีพิกัด';

            // ถ้าเป็น Admin ให้ซ่อนเครื่องมือย้ายพิกัดสาขา
            const toolsBox = document.getElementById('alignLocationTools');
            if (code.startsWith('ADMIN')) {
                toolsBox.style.display = 'none';
            } else {
                toolsBox.style.display = 'flex';
            }

            updateDistanceCard();
        }

        /**
         * คำนวณระยะห่างด้วย Haversine Formula (เมตร)
         */
        function calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371000;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                      Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                      Math.sin(dLon / 2) * Math.sin(dLon / 2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            return R * c;
        }

        /**
         * อัปเดตการแสดงผลระยะห่าง (Distance Card)
         */
        function updateDistanceCard() {
            const card = document.getElementById('distanceCard');

            if (!isGpsReady || realLat === null || realLng === null) {
                card.className = 'distance-card distance-warn';
                card.innerHTML = '⚠️ ยังไม่ได้รับพิกัด GPS จากอุปกรณ์ กรุณากดอนุญาตให้สิทธิ์ตำแหน่งเพื่อคำนวณระยะห่าง';
                return;
            }

            // หากเป็น Admin ไม่จำกัด Geofence
            if (currentEmpCode.startsWith('ADMIN')) {
                card.className = 'distance-card distance-ok';
                card.innerHTML = '🛡️ ผู้ดูแลระบบ (Admin) — ไม่จำกัดระยะทาง สามารถลงเวลาได้ทุกที่';
                return;
            }

            if (currentTargetLat === null || currentTargetLng === null) {
                card.className = 'distance-card distance-warn';
                card.innerHTML = '⚠️ สาขานี้ยังไม่ได้ระบุพิกัดในระบบ ไม่สามารถตรวจสอบ Geofence ได้';
                return;
            }

            const dist = calculateDistance(realLat, realLng, currentTargetLat, currentTargetLng);
            let distDisplay = '';
            if (dist >= 1000) {
                distDisplay = (dist / 1000).toFixed(2) + ' กิโลเมตร';
            } else {
                distDisplay = dist.toFixed(1) + ' เมตร';
            }

            if (dist <= 50) {
                card.className = 'distance-card distance-ok';
                card.innerHTML = `🟢 <strong>อยู่ในรัศมีสาขา</strong> (ระยะห่าง: ${distDisplay} ≤ 50 ม.) — พร้อมลงเวลาเข้า/ออกงาน`;
            } else {
                card.className = 'distance-card distance-fail';
                card.innerHTML = `🔴 <strong>อยู่นอกรัศมีสาขา</strong> (ระยะห่าง: ${distDisplay} > 50 ม.) — ไม่สามารถลงเวลาได้ตามกฎรัศมี 50 เมตร`;
            }
        }

        /**
         * เครื่องมือทดสอบ: ปรับพิกัดสาขาให้ตรงกับจุดที่ยืนอยู่ตอนนี้
         */
        async function setBranchToMyCurrentLocation() {
            if (!isGpsReady || realLat === null || realLng === null) {
                alert('ยังไม่ได้รับพิกัด GPS จริงจากเครื่องของคุณ กรุณารอหรือกดรีเฟรชพิกัดก่อน');
                return;
            }

            if (!currentBranchId) {
                alert('กรุณาเลือกพนักงานประจำสาขา');
                return;
            }

            if (!confirm(`ต้องการปรับพิกัดของสาขานี้ให้ตรงกับจุดที่คุณยืนอยู่ตอนนี้ (${realLat.toFixed(5)}, ${realLng.toFixed(5)}) เพื่อทดสอบเช็คเข้าสำเร็จหรือไม่?`)) {
                return;
            }

            try {
                const res = await fetch('{{ route("test.checkin.set-branch-location") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        branch_id: currentBranchId,
                        lat: realLat,
                        lng: realLng
                    })
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    currentTargetLat = realLat;
                    currentTargetLng = realLng;
                    document.getElementById('lblBranchCoords').innerText = `${realLat.toFixed(7)}, ${realLng.toFixed(7)} (อัปเดตเป็นจุดที่คุณอยู่)`;
                    
                    // อัปเดต attribute ของปุ่มที่เลือกอยู่
                    const activeBtn = document.querySelector('.btn-employee.active');
                    if (activeBtn) {
                        activeBtn.setAttribute('data-branch-lat', realLat);
                        activeBtn.setAttribute('data-branch-lng', realLng);
                    }

                    updateDistanceCard();
                    showAlert('success', `✅ ${data.message} ตอนนี้ระยะห่างกลายเป็น 0 เมตร พร้อมทดสอบเช็คอินได้เลยครับ!`);
                } else {
                    showAlert('error', data.message || 'ไม่สามารถปรับพิกัดสาขาได้');
                }
            } catch (err) {
                showAlert('error', 'เกิดข้อผิดพลาดในการเชื่อมต่อ: ' + err.message);
            }
        }

        /**
         * รีเซ็ตพิกัดสาขากลับค่าเดิม
         */
        async function resetBranchLocation() {
            if (!currentBranchId) return;

            try {
                const res = await fetch('{{ route("test.checkin.reset-branch-location") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        branch_id: currentBranchId
                    })
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    if (data.branch) {
                        currentTargetLat = parseFloat(data.branch.lat);
                        currentTargetLng = parseFloat(data.branch.lng);
                        document.getElementById('lblBranchCoords').innerText = `${currentTargetLat.toFixed(7)}, ${currentTargetLng.toFixed(7)}`;
                        
                        const activeBtn = document.querySelector('.btn-employee.active');
                        if (activeBtn) {
                            activeBtn.setAttribute('data-branch-lat', currentTargetLat);
                            activeBtn.setAttribute('data-branch-lng', currentTargetLng);
                        }
                    }
                    updateDistanceCard();
                    showAlert('success', data.message);
                } else {
                    showAlert('error', data.message || 'ไม่สามารถรีเซ็ตพิกัดได้');
                }
            } catch (err) {
                showAlert('error', 'เกิดข้อผิดพลาด: ' + err.message);
            }
        }

        /**
         * ส่งข้อมูลลงเวลาเข้างาน / ออกงาน ด้วยพิกัดจริงของอุปกรณ์
         */
        async function submitAttendance(action) {
            if (!isGpsReady || realLat === null || realLng === null) {
                alert('ไม่สามารถลงเวลาได้เนื่องจากยังไม่ได้รับพิกัด GPS จริงจากอุปกรณ์ กรุณาอนุญาต Location ก่อนครับ');
                return;
            }

            const code = currentEmpCode;
            const note = document.getElementById('checkoutNote').value.trim();
            const btnCheckIn = document.getElementById('btnCheckIn');
            const btnCheckOut = document.getElementById('btnCheckOut');

            btnCheckIn.disabled = true;
            btnCheckOut.disabled = true;

            const url = action === 'check-in' 
                ? '{{ route("test.checkin.do") }}' 
                : '{{ route("test.checkout.do") }}';

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        employee_code: code,
                        lat: realLat,
                        lng: realLng,
                        accuracy: realAccuracy,
                        allow_pc_accuracy: document.getElementById('chkAllowPcAccuracy')?.checked ?? true,
                        is_mock: false,
                        note: note
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    showAlert('success', `<strong>✅ ${data.message}</strong><br>` +
                        `• ระยะห่างที่ระบบบันทึก: ${data.distance_m !== null ? data.distance_m + ' เมตร' : '-'}<br>` +
                        `• พิกัดจริงที่ใช้: ${realLat.toFixed(6)}, ${realLng.toFixed(6)} (ความแม่นยำ: ±${realAccuracy.toFixed(1)} ม.)`);
                    
                    // หน่วงเวลา 2.5 วินาทีแล้วโหลดตารางใหม่
                    setTimeout(() => location.reload(), 2500);
                } else {
                    let errMsg = `<strong>❌ ${data.message || 'เกิดข้อผิดพลาด'}</strong>`;
                    if (data.message && data.message.includes('ไม่แม่นยำเพียงพอ')) {
                        errMsg += `<br><span style="font-size: 0.8rem; color: #92400e;">💡 คำแนะนำ: หากทดสอบบนคอมพิวเตอร์/โน้ตบุ๊ก ให้ติ๊กเลือก <strong>"โหมดทดสอบบนคอมพิวเตอร์"</strong> แล้วกดใหม่อีกครั้งครับ</span>`;
                    }
                    showAlert('error', errMsg + 
                        (data.distance_m ? `<br>• ระยะห่างจากสาขา: ${(data.distance_m >= 1000 ? (data.distance_m/1000).toFixed(2) + ' กม.' : data.distance_m + ' ม.')}` : ''));
                    btnCheckIn.disabled = false;
                    btnCheckOut.disabled = false;
                }
            } catch (err) {
                showAlert('error', '❌ ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้: ' + err.message);
                btnCheckIn.disabled = false;
                btnCheckOut.disabled = false;
            }
        }

        async function setMaxAccuracyGlobal(val) {
            try {
                const res = await fetch('{{ route("test.checkin.set-max-accuracy") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ max_accuracy: val })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    showAlert('success', `✅ ${data.message}`);
                    setTimeout(() => location.reload(), 1200);
                } else {
                    showAlert('error', data.message || 'เกิดข้อผิดพลาด');
                }
            } catch (e) {
                showAlert('error', 'เชื่อมต่อเซิร์ฟเวอร์ล้มเหลว: ' + e.message);
            }
        }

        function showAlert(type, html) {
            const box = document.getElementById('alertBox');
            box.style.display = 'block';
            box.className = type === 'success' ? 'alert-box alert-success' : 'alert-box alert-error';
            box.innerHTML = html;
            box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    </script>
</body>
</html>
