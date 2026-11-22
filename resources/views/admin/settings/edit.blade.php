<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งค่าระบบ — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.35rem; background: #0284c7; color: white; padding: 0.65rem 1.25rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.9375rem; font-weight: 600; border: none; cursor: pointer; }
        .btn:hover { background: #0369a1; }
        .btn-gray { background: #e2e8f0; color: #334155; }
        .btn-gray:hover { background: #cbd5e1; }
        .card { background: white; padding: 1.5rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; margin-bottom: 1.5rem; }
        .form-section-title { font-size: 1.125rem; font-weight: 700; color: #0f172a; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem; }
        .form-section-desc { font-size: 0.8125rem; color: #64748b; margin-bottom: 1.25rem; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem; }
        .form-group { display: flex; flex-direction: column; gap: 0.35rem; }
        .form-group label { font-size: 0.875rem; font-weight: 600; color: #334155; }
        .form-group .hint { font-size: 0.75rem; color: #64748b; }
        .form-control { padding: 0.625rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; font-size: 0.9375rem; background: white; }
        .form-control:focus { outline: none; border-color: #0284c7; }
        .alert-success { background: #dcfce7; color: #166534; padding: 0.875rem 1rem; border-radius: 0.5rem; border: 1px solid #86efac; margin-bottom: 1.5rem; font-size: 0.875rem; }
        @media (max-width: 768px) {
            body { display: block; }
            .main { padding: 1.1rem; }
            .header { flex-direction: column; align-items: flex-start; gap: 0.75rem; }
        }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'settings'])

    <div class="main">
        <div class="header">
            <div>
                <h1 style="font-size: 1.75rem; font-weight: 700;">⚙️ ตั้งค่าระบบ (System Settings)</h1>
                <p style="color: #64748b; font-size: 0.875rem;">กำหนดค่าเกณฑ์ความแม่นยำ GPS, การแจ้งเตือนสต็อก, และระยะเวลากักเก็บข้อมูล (§7.1)</p>
            </div>
        </div>

        @if(session('success'))
            <div class="alert-success">
                ✅ {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')

            <!-- พิกัดและ GPS Geofence -->
            <div class="card">
                <div class="form-section-title">📡 เกณฑ์ความแม่นยำ GPS และ Geofence</div>
                <div class="form-section-desc">ควบคุมความแม่นยำของตำแหน่งที่ยอมรับได้สำหรับการเช็คชื่อและนับสต็อก</div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="max_accuracy_m">ความแม่นยำ GPS สูงสุดที่ยอมรับได้ (เมตร)</label>
                        <input type="number" step="any" class="form-control" id="max_accuracy_m" name="max_accuracy_m" 
                               value="{{ $settings['max_accuracy_m']->value ?? 40 }}">
                        <span class="hint">ค่ามาตรฐาน 40 เมตร (หากเกินนี้ระบบจะแจ้งเตือนว่าสัญญาณไม่ชัดเจน)</span>
                    </div>

                    <div class="form-group">
                        <label for="geofence_required_for_count">บังคับ Geofence ในการนับสต็อก</label>
                        <select class="form-control" id="geofence_required_for_count" name="geofence_required_for_count">
                            <option value="1" {{ ($settings['geofence_required_for_count']->value ?? '1') == '1' ? 'selected' : '' }}>เปิดใช้งาน (ต้องอยู่หน้าร้าน)</option>
                            <option value="0" {{ ($settings['geofence_required_for_count']->value ?? '1') == '0' ? 'selected' : '' }}>ปิดใช้งาน (นับจากที่ใดก็ได้)</option>
                        </select>
                        <span class="hint">พนักงานต้องอยู่ภายใน 50 เมตรของสาขาเพื่อส่งผลนับสต็อก</span>
                    </div>

                    <div class="form-group">
                        <label for="geofence_required_for_closing">บังคับ Geofence ในการปิดร้าน</label>
                        <select class="form-control" id="geofence_required_for_closing" name="geofence_required_for_closing">
                            <option value="1" {{ ($settings['geofence_required_for_closing']->value ?? '1') == '1' ? 'selected' : '' }}>เปิดใช้งาน (ต้องอยู่หน้าร้าน)</option>
                            <option value="0" {{ ($settings['geofence_required_for_closing']->value ?? '1') == '0' ? 'selected' : '' }}>ปิดใช้งาน</option>
                        </select>
                        <span class="hint">พนักงานต้องอยู่หน้าร้านเมื่อกดยืนยันปิดร้านประจำวัน</span>
                    </div>
                </div>
            </div>

            <!-- เกณฑ์สต็อกสินค้า -->
            <div class="card">
                <div class="form-section-title">📦 เกณฑ์สต็อกสินค้าและการแจ้งเตือนผิดปกติ</div>
                <div class="form-section-desc">เกณฑ์จำนวนสินค้าขั้นต่ำและการตรวจจับยอดสต็อกลดผิดปกติ</div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="default_min_qty">สต็อกขั้นต่ำเริ่มต้นสำหรับชุดพยาบาล (ชิ้น)</label>
                        <input type="number" class="form-control" id="default_min_qty" name="default_min_qty" 
                               value="{{ $settings['default_min_qty']->value ?? 3 }}">
                        <span class="hint">หากสินค้าเหลือต่ำกว่าจำนวนนี้ ระบบจะส่งแจ้งเตือน Low Stock ทันที</span>
                    </div>

                    <div class="form-group">
                        <label for="abnormal_drop_qty">ยอดสต็อกลดลงผิดปกติ (ชิ้น)</label>
                        <input type="number" class="form-control" id="abnormal_drop_qty" name="abnormal_drop_qty" 
                               value="{{ $settings['abnormal_drop_qty']->value ?? 10 }}">
                        <span class="hint">แจ้งเตือนแอดมินหากสต็อกลดลงฮวบฮาบเกินค่านี้ในครั้งเดียว</span>
                    </div>

                    <div class="form-group">
                        <label for="media_retention_days">ระยะเวลาจัดเก็บรูปถ่ายเช็คลิสต์ (วัน)</label>
                        <input type="number" class="form-control" id="media_retention_days" name="media_retention_days" 
                               value="{{ $settings['media_retention_days']->value ?? 30 }}">
                        <span class="hint">ระบบจะเคลียร์รูปถ่ายเช็คลิสต์เก่าหลังพ้นกำหนด (ยกเว้นรูปที่ปักหมุด)</span>
                    </div>
                </div>
            </div>

            <div style="margin-top: 1.5rem;">
                <button type="submit" class="btn">💾 บันทึกการตั้งค่าทั้งหมด</button>
            </div>
        </form>
    </div>
</body>
</html>
