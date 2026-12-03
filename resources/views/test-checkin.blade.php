<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>เช็คชื่อเข้า-ออกงาน (GPS) — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900">

    @include('partials.staff-nav', ['active' => 'checkin', 'subtitle' => 'เช็คชื่อเข้า-ออกงานด้วยพิกัด GPS'])

    <main class="w-full max-w-2xl mx-auto px-3.5 sm:px-5 py-5 flex-1 space-y-4 pb-24 md:pb-10">
        {{-- Page Header --}}
        <section class="pos-card p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-lg sm:text-xl font-bold text-slate-900">เช็คชื่อเข้า-ออกงาน (GPS)</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">กรอกรหัสพนักงานหรือเบอร์โทรศัพท์ ระบบจะตรวจสอบตำแหน่งหน้าร้านอัตโนมัติ (รัศมี 50 เมตร)</p>
            </div>
            <div class="shrink-0 rounded-lg bg-slate-100 border border-slate-200 px-3.5 py-2 text-left sm:text-right">
                <div id="liveTime" class="text-base font-bold text-brand-800 num">--:--:--</div>
                <div class="text-xs text-slate-500 num">วันที่ {{ \Carbon\Carbon::parse($today)->format('d/m/Y') }}</div>
            </div>
        </section>

        @if(session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        <div id="alertBox" class="hidden rounded-xl border px-4 py-3 text-sm leading-relaxed"></div>

        {{-- 1. Employee Lookup --}}
        <section class="pos-card p-4 sm:p-5 space-y-3">
            <label for="identifierInput" class="block text-sm font-semibold text-slate-800">
                รหัสพนักงาน หรือ เบอร์โทรศัพท์
            </label>
            <div class="flex flex-col sm:flex-row gap-2">
                <input type="text"
                       id="identifierInput"
                       class="pos-input flex-1 text-base font-medium"
                       value="{{ $loggedInUser?->employee_code ?? '' }}"
                       placeholder="เช่น KKC-001 หรือ 0810000001"
                       autocomplete="off">
                <button type="button" onclick="lookupEmployee()" class="btn-primary sm:px-5 shrink-0">
                    ตรวจสอบข้อมูล
                </button>
            </div>

            <div id="lookupErrorBox" class="hidden text-xs font-semibold text-rose-600"></div>

            {{-- Found Employee Profile --}}
            <div id="empProfileCard" class="hidden rounded-xl border border-brand-200 bg-brand-50/50 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-3 min-w-0">
                        <div id="empAvatar" class="w-10 h-10 rounded-lg bg-brand-700 text-white font-bold flex items-center justify-center shrink-0">พ</div>
                        <div class="min-w-0">
                            <div id="empNameText" class="text-sm sm:text-base font-bold text-slate-900 truncate">-</div>
                            <div class="text-xs text-slate-600 num">
                                รหัส <strong id="empCodeText" class="text-slate-800">-</strong> | โทร <span id="empPhoneText">-</span>
                            </div>
                        </div>
                    </div>
                    <div id="empTodayBadge"></div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-3 border-t border-brand-200/70 text-xs">
                    <div>
                        <span class="text-slate-500">สาขาประจำ</span>
                        <div id="empBranchText" class="font-semibold text-slate-900 mt-0.5">-</div>
                    </div>
                    <div>
                        <span class="text-slate-500">เวลาเปิด-ปิดร้าน</span>
                        <div id="empHoursText" class="font-semibold text-slate-900 mt-0.5 num">-</div>
                    </div>
                    <div>
                        <span class="text-slate-500">รัศมีที่อนุญาต</span>
                        <div id="empRadiusText" class="font-semibold text-brand-700 mt-0.5 num">50 เมตร</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. Geofence Position Status --}}
        <section class="pos-card p-4 sm:p-5">
            <div id="geoBanner" class="rounded-xl border-2 border-slate-200 bg-slate-50 p-4 transition-colors">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span id="geoStatusDot" class="w-2.5 h-2.5 rounded-full bg-sky-500 shrink-0"></span>
                            <h2 id="geoStatusTitle" class="text-base sm:text-lg font-bold text-slate-900">กำลังตรวจสอบตำแหน่ง GPS...</h2>
                        </div>
                        <p id="geoStatusDesc" class="text-xs sm:text-sm text-slate-600 mt-1">กรุณาอนุญาตการเข้าถึงตำแหน่งบนอุปกรณ์ของคุณ</p>
                    </div>
                    <button type="button" onclick="requestRealGps(true)" class="btn-secondary text-xs py-1.5 px-3 shrink-0">
                        รีเฟรชตำแหน่ง
                    </button>
                </div>

                <div class="flex flex-wrap gap-2 mt-3.5 text-xs">
                    <span class="inline-flex items-center gap-1 rounded-md bg-white border border-slate-200 px-2.5 py-1 text-slate-600">
                        ระยะห่างร้าน: <strong id="chipDistance" class="text-slate-900 num">-</strong>
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-md bg-white border border-slate-200 px-2.5 py-1 text-slate-600">
                        ความแม่นยำ: <strong id="chipAccuracy" class="text-slate-900 num">-</strong>
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-md bg-white border border-slate-200 px-2.5 py-1 text-slate-600">
                        พิกัด: <span id="chipCoords" class="text-slate-800 num">-</span>
                    </span>
                </div>
            </div>
        </section>

        {{-- 3. Check-in / Check-out Buttons --}}
        <section class="pos-card p-4 sm:p-5 space-y-3.5">
            <div>
                <label for="checkoutNote" class="block text-xs font-semibold text-slate-600 mb-1.5">
                    หมายเหตุ (ระบุกรณีออกงานก่อนเวลาปิดร้าน หรือเหตุจำเป็น)
                </label>
                <input type="text" id="checkoutNote" class="pos-input" placeholder="เช่น ขออนุญาตไปพบแพทย์, ธุระด่วน">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <button type="button" id="btnCheckIn" onclick="submitAttendance('check-in')" disabled
                        class="btn-success w-full py-3.5 text-base">
                    เช็คชื่อเข้างาน (Check In)
                </button>
                <button type="button" id="btnCheckOut" onclick="submitAttendance('check-out')" disabled
                        class="btn-danger w-full py-3.5 text-base">
                    เช็คชื่อออกงาน (Check Out)
                </button>
            </div>
        </section>

        {{-- 4. Today Attendance History --}}
        <section class="pos-card p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2 mb-3">
                <h2 class="text-sm font-bold text-slate-900">ประวัติการเช็คชื่อวันนี้ ({{ \Carbon\Carbon::parse($today)->format('d/m/Y') }})</h2>
                <button type="button" onclick="location.reload()" class="btn-secondary text-xs py-1 px-2.5">รีเฟรช</button>
            </div>

            @if($recentAttendances->isEmpty())
                <p class="text-sm text-slate-400 text-center py-6">ยังไม่มีรายการเช็คชื่อวันนี้</p>
            @else
                <div class="overflow-x-auto -mx-4 sm:mx-0">
                    <table class="w-full text-xs sm:text-sm text-left border-collapse min-w-[520px]">
                        <thead>
                            <tr class="border-y border-slate-200 bg-slate-50 text-slate-500">
                                <th class="py-2.5 px-3 font-semibold">พนักงาน</th>
                                <th class="py-2.5 px-3 font-semibold">สาขา</th>
                                <th class="py-2.5 px-3 font-semibold">เข้างาน</th>
                                <th class="py-2.5 px-3 font-semibold">ออกงาน</th>
                                <th class="py-2.5 px-3 font-semibold">สถานะ</th>
                                <th class="py-2.5 px-3 font-semibold text-right">ระยะห่าง</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($recentAttendances as $att)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-2.5 px-3">
                                        <div class="font-semibold text-slate-900">{{ $att->user?->employee_code }}</div>
                                        <div class="text-xs text-slate-500">{{ $att->user?->name }}</div>
                                    </td>
                                    <td class="py-2.5 px-3"><span class="badge-info">{{ $att->branch?->name }}</span></td>
                                    <td class="py-2.5 px-3 font-semibold text-emerald-700 num">{{ $att->check_in_at ? $att->check_in_at->format('H:i:s') : '-' }}</td>
                                    <td class="py-2.5 px-3 font-semibold text-rose-700 num">{{ $att->check_out_at ? $att->check_out_at->format('H:i:s') : '-' }}</td>
                                    <td class="py-2.5 px-3">
                                        @php $stVal = $att->status?->value ?? (string) $att->status; @endphp
                                        @if($stVal === 'on_time')
                                            <span class="badge-ok">ตรงเวลา</span>
                                        @elseif($stVal === 'late')
                                            <span class="badge-warn num">สาย {{ $att->late_minutes }} นาที</span>
                                        @elseif($stVal === 'early_leave')
                                            <span class="badge-warn">ออกก่อนเวลา</span>
                                        @elseif($stVal === 'absent')
                                            <span class="badge-err">ขาดงาน</span>
                                        @else
                                            <span class="badge-neutral">{{ $stVal }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-right text-slate-600 num">{{ $att->check_in_distance_m !== null ? number_format($att->check_in_distance_m, 1) . ' ม.' : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>

    <script>
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;

        let realLat = null;
        let realLng = null;
        let realAccuracy = null;
        let isGpsReady = false;
        let gpsErrorMsg = null;
        let selectedEmployee = null;

        function updateLiveClock() {
            document.getElementById('liveTime').innerText = new Date().toLocaleTimeString('th-TH', { hour12: false });
        }
        setInterval(updateLiveClock, 1000);
        updateLiveClock();

        document.getElementById('identifierInput').addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                lookupEmployee();
            }
        });

        window.addEventListener('DOMContentLoaded', () => {
            requestRealGps(false);
            if (document.getElementById('identifierInput').value.trim()) {
                lookupEmployee();
            }
        });

        async function lookupEmployee() {
            const identifier = document.getElementById('identifierInput').value.trim();
            const errBox = document.getElementById('lookupErrorBox');
            const profileCard = document.getElementById('empProfileCard');

            errBox.classList.add('hidden');

            if (!identifier) {
                selectedEmployee = null;
                profileCard.classList.add('hidden');
                evaluateGeofenceUI();
                return;
            }

            try {
                const res = await fetch('{{ route("test.checkin.lookup") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify({ identifier })
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    selectedEmployee = null;
                    profileCard.classList.add('hidden');
                    errBox.innerText = data.message || 'ไม่พบข้อมูลพนักงาน';
                    errBox.classList.remove('hidden');
                    evaluateGeofenceUI();
                    return;
                }

                selectedEmployee = data.employee;
                renderEmployeeCard(selectedEmployee);
                evaluateGeofenceUI();
            } catch (e) {
                errBox.innerText = 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์เพื่อตรวจสอบพนักงานได้';
                errBox.classList.remove('hidden');
            }
        }

        function renderEmployeeCard(emp) {
            document.getElementById('empProfileCard').classList.remove('hidden');
            document.getElementById('empAvatar').innerText = (emp.name || 'พ').trim().charAt(0);
            document.getElementById('empNameText').innerText = emp.name;
            document.getElementById('empCodeText').innerText = emp.employee_code;
            document.getElementById('empPhoneText').innerText = emp.phone || '-';

            if (emp.branch) {
                document.getElementById('empBranchText').innerText = `สาขา${emp.branch.name} (${emp.branch.code})`;
                document.getElementById('empHoursText').innerText = `${String(emp.branch.open_time).slice(0, 5)} - ${String(emp.branch.close_time).slice(0, 5)} น.`;
                document.getElementById('empRadiusText').innerText = `${emp.branch.geofence_radius_m || 50} เมตร`;
            } else if (emp.is_admin) {
                document.getElementById('empBranchText').innerText = 'ผู้ดูแลระบบกลาง (Admin)';
                document.getElementById('empHoursText').innerText = 'ไม่จำกัดเวลา';
                document.getElementById('empRadiusText').innerText = 'Bypass Geofence';
            }

            const badgeWrap = document.getElementById('empTodayBadge');
            const att = emp.today_attendance;
            if (!att || !att.checked_in) {
                badgeWrap.innerHTML = '<span class="badge-warn">ยังไม่เช็คชื่อเข้างาน</span>';
            } else if (att.checked_in && !att.checked_out) {
                badgeWrap.innerHTML = `<span class="badge-ok num">เข้างานแล้ว (${att.check_in_at})</span>`;
            } else {
                badgeWrap.innerHTML = `<span class="badge-info num">ออกงานแล้ว (${att.check_out_at})</span>`;
            }
        }

        function requestRealGps(manualTrigger) {
            gpsErrorMsg = null;
            if (!('geolocation' in navigator)) {
                isGpsReady = false;
                gpsErrorMsg = 'เบราว์เซอร์หรืออุปกรณ์นี้ไม่รองรับการอ่านพิกัด GPS';
                evaluateGeofenceUI();
                return;
            }
            if (manualTrigger) {
                isGpsReady = false;
                evaluateGeofenceUI();
            }

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    realLat = pos.coords.latitude;
                    realLng = pos.coords.longitude;
                    realAccuracy = pos.coords.accuracy;
                    isGpsReady = true;
                    gpsErrorMsg = null;

                    document.getElementById('chipCoords').innerText = `${realLat.toFixed(6)}, ${realLng.toFixed(6)}`;
                    document.getElementById('chipAccuracy').innerText = `±${realAccuracy.toFixed(1)} ม.`;
                    evaluateGeofenceUI();
                },
                (err) => {
                    isGpsReady = false;
                    if (err.code === 1) gpsErrorMsg = 'คุณปฏิเสธสิทธิ์เข้าถึงตำแหน่ง กรุณาอนุญาต Location แล้วกดรีเฟรช';
                    else if (err.code === 2) gpsErrorMsg = 'ไม่สามารถรับสัญญาณ GPS ได้ กรุณาเปิดบริการตำแหน่งบนอุปกรณ์';
                    else gpsErrorMsg = 'หมดเวลาค้นหาสัญญาณ GPS กรุณากดรีเฟรชตำแหน่งอีกครั้ง';
                    evaluateGeofenceUI();
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        }

        function haversineMeters(lat1, lng1, lat2, lng2) {
            const R = 6371000;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLng = (lng2 - lng1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
            return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
        }

        function setBannerStyle(type) {
            const banner = document.getElementById('geoBanner');
            const dot = document.getElementById('geoStatusDot');
            const title = document.getElementById('geoStatusTitle');
            const styles = {
                waiting: { b: 'border-sky-200 bg-sky-50/70', d: 'bg-sky-500', t: 'text-sky-900' },
                inside:  { b: 'border-emerald-300 bg-emerald-50/80', d: 'bg-emerald-600', t: 'text-emerald-900' },
                outside: { b: 'border-rose-300 bg-rose-50/80', d: 'bg-rose-600', t: 'text-rose-900' },
                warning: { b: 'border-amber-200 bg-amber-50/80', d: 'bg-amber-500', t: 'text-amber-900' }
            };
            const s = styles[type] || styles.waiting;
            banner.className = `rounded-xl border-2 p-4 transition-colors ${s.b}`;
            dot.className = `w-2.5 h-2.5 rounded-full shrink-0 ${s.d}`;
            title.className = `text-base sm:text-lg font-bold ${s.t}`;
        }

        function evaluateGeofenceUI() {
            const titleEl = document.getElementById('geoStatusTitle');
            const descEl = document.getElementById('geoStatusDesc');
            const distChip = document.getElementById('chipDistance');
            const btnIn = document.getElementById('btnCheckIn');
            const btnOut = document.getElementById('btnCheckOut');

            btnIn.disabled = true;
            btnOut.disabled = true;

            if (gpsErrorMsg) {
                setBannerStyle('outside');
                titleEl.innerText = 'ไม่สามารถระบุตำแหน่ง GPS ได้';
                descEl.innerText = gpsErrorMsg;
                distChip.innerText = '-';
                return;
            }
            if (!isGpsReady) {
                setBannerStyle('waiting');
                titleEl.innerText = 'กำลังค้นหาตำแหน่ง GPS ปัจจุบัน...';
                descEl.innerText = 'กรุณารอสักครู่และอนุญาตการเข้าถึงตำแหน่ง';
                distChip.innerText = 'กำลังคำนวณ...';
                return;
            }
            if (!selectedEmployee) {
                setBannerStyle('warning');
                titleEl.innerText = 'กรุณากรอกรหัสพนักงาน หรือ เบอร์โทรศัพท์ด้านบน';
                descEl.innerText = 'ได้รับพิกัด GPS แล้ว กรุณาระบุตัวตนพนักงานเพื่อตรวจระยะห่างจากสาขา';
                distChip.innerText = 'รอข้อมูลสาขา';
                return;
            }
            if (selectedEmployee.is_admin) {
                setBannerStyle('inside');
                titleEl.innerText = 'สิทธิ์ผู้ดูแลระบบ (Bypass Geofence) — พร้อมลงเวลา';
                descEl.innerText = 'ผู้ดูแลระบบสามารถเช็คชื่อได้โดยไม่ต้องอยู่หน้าร้าน';
                distChip.innerText = 'ไม่จำกัดระยะ';
                btnIn.disabled = false;
                btnOut.disabled = false;
                return;
            }

            const branch = selectedEmployee.branch;
            if (!branch || !branch.lat || !branch.lng) {
                setBannerStyle('outside');
                titleEl.innerText = 'สาขายังไม่ได้ตั้งค่าพิกัดหน้าร้าน';
                descEl.innerText = 'ไม่สามารถคำนวณระยะห่างได้ กรุณาติดต่อผู้ดูแลระบบ';
                distChip.innerText = '-';
                return;
            }

            const dist = haversineMeters(realLat, realLng, branch.lat, branch.lng);
            const radius = branch.geofence_radius_m || 50;
            const distText = dist >= 1000 ? `${(dist / 1000).toFixed(2)} กม.` : `${dist.toFixed(1)} เมตร`;
            distChip.innerText = distText;

            if (dist <= radius) {
                setBannerStyle('inside');
                titleEl.innerText = 'อยู่ในตำแหน่งร้าน (พร้อมเช็คชื่อ)';
                descEl.innerText = `คุณอยู่ห่างจากสาขา${branch.name} ${distText} (อยู่ในรัศมี ${radius} เมตร)`;
                btnIn.disabled = false;
                btnOut.disabled = false;
            } else {
                setBannerStyle('outside');
                titleEl.innerText = 'อยู่นอกตำแหน่งร้าน (ไม่สามารถเช็คชื่อได้)';
                descEl.innerText = `คุณอยู่ห่างจากสาขา${branch.name} ${distText} ซึ่งเกินรัศมีที่กำหนด (${radius} เมตร)`;
                btnIn.disabled = true;
                btnOut.disabled = true;
            }
        }

        async function submitAttendance(action) {
            const identifier = document.getElementById('identifierInput').value.trim();
            if (!identifier) {
                showAlert('error', 'กรุณากรอกรหัสพนักงานหรือเบอร์โทรศัพท์ก่อนลงเวลา');
                return;
            }
            if (!isGpsReady || realLat === null || realLng === null) {
                showAlert('error', 'ยังไม่ได้รับพิกัด GPS จากอุปกรณ์');
                return;
            }

            const btnIn = document.getElementById('btnCheckIn');
            const btnOut = document.getElementById('btnCheckOut');
            btnIn.disabled = true;
            btnOut.disabled = true;

            const isDesktopDevice = !/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
            const url = action === 'check-in' ? '{{ route("test.checkin.do") }}' : '{{ route("test.checkout.do") }}';

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify({
                        identifier,
                        lat: realLat,
                        lng: realLng,
                        accuracy: realAccuracy,
                        allow_pc_accuracy: isDesktopDevice,
                        is_mock: false,
                        note: document.getElementById('checkoutNote').value.trim()
                    })
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    const distInfo = data.distance_m !== null && data.distance_m !== undefined
                        ? ` (ระยะห่างที่บันทึก: ${data.distance_m} เมตร)` : '';
                    showAlert('success', `${data.message}${distInfo}`);
                    setTimeout(() => location.reload(), 1800);
                } else {
                    showAlert('error', data.message || 'ไม่สามารถลงเวลาได้');
                    evaluateGeofenceUI();
                }
            } catch (err) {
                showAlert('error', 'เชื่อมต่อเซิร์ฟเวอร์ล้มเหลว กรุณาลองใหม่อีกครั้ง');
                evaluateGeofenceUI();
            }
        }

        function showAlert(type, text) {
            const box = document.getElementById('alertBox');
            const cls = type === 'success'
                ? 'border-emerald-200 bg-emerald-50 text-emerald-900 font-semibold'
                : 'border-rose-200 bg-rose-50 text-rose-900 font-semibold';
            box.className = `rounded-xl border px-4 py-3 text-sm leading-relaxed ${cls}`;
            box.innerText = text;
            box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    </script>
</body>
</html>
