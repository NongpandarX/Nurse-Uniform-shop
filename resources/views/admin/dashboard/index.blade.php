<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แดชบอร์ด — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        :root { color-scheme: light; }
        body { background: #f3f8fd; color: #18324b; display: flex; min-height: 100vh; }
        .main { flex: 1; padding: clamp(1.25rem, 3vw, 2.5rem); max-width: 1600px; overflow-y: auto; }
        .header { margin-bottom: 1.35rem; }
        .header h1 { color: #123b5d; letter-spacing: -.03em; }
        .header p { margin-top: .3rem; }
        .welcome-panel { position: relative; overflow: hidden; display: flex; align-items: center; justify-content: space-between; gap: 1.25rem; margin-bottom: 1.5rem; padding: 1.6rem 1.8rem; border-radius: 1.1rem; color: #fff; background: linear-gradient(110deg, #0879b7 0%, #139bd0 55%, #52c3e5 100%); box-shadow: 0 15px 34px rgba(10, 126, 183, .18); }
        .welcome-panel::after { content: ''; position: absolute; width: 240px; height: 240px; right: 10%; top: -145px; border: 1px solid rgba(255,255,255,.2); border-radius: 50%; box-shadow: 0 0 0 25px rgba(255,255,255,.06), 0 0 0 55px rgba(255,255,255,.04); }
        .welcome-panel h2 { font-size: clamp(1.2rem, 2.4vw, 1.65rem); margin-bottom: .25rem; }
        .welcome-panel p { color: rgba(255,255,255,.85); font-size: .92rem; }
        .welcome-date { position: relative; z-index: 1; padding: .7rem 1rem; border: 1px solid rgba(255,255,255,.25); border-radius: .75rem; background: rgba(255,255,255,.13); white-space: nowrap; font-weight: 600; }
        .grid { grid-template-columns: repeat(auto-fit, minmax(195px, 1fr)); gap: 1rem; margin-bottom: 1.35rem; }
        .card { padding: 1.2rem 1.3rem; border: 1px solid #e2edf6; border-radius: .95rem; box-shadow: 0 5px 18px rgba(30, 75, 112, .045); transition: transform .18s ease, box-shadow .18s ease; }
        .card:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(30, 75, 112, .09); }
        .card-num { color: #087db6; font-size: 2.15rem; line-height: 1.2; }
        .table-container { padding: 1.35rem; border-color: #e2edf6; border-radius: .95rem; box-shadow: 0 5px 18px rgba(30,75,112,.04); }
        .table-title { color: #174467; }
        th { background: #f2f8fc; }
        tr:last-child td { border-bottom: 0; }
        .btn-logout { color: #b9e7ff; }
        .btn-logout:hover { color: #fff; }
        @media (max-width: 768px) {
            body { display: block; }
            .main { padding: 1.1rem; }
            .welcome-panel { align-items: flex-start; flex-direction: column; padding: 1.25rem; }
            .welcome-date { white-space: normal; }
            .table-container { overflow-x: auto; padding: 1rem; }
            table { min-width: 620px; }
        }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'dashboard'])

    <div class="main">
        <div class="header">
            <div>
                <h1 style="font-size: 1.75rem; font-weight: 700;">แดชบอร์ดภาพรวมประจำวัน</h1>
                <p style="color: #64748b; font-size: 0.875rem;">วันที่: {{ $today }}</p>
            </div>
        </div>

        <section class="welcome-panel">
            <div>
                <h2>สวัสดี, {{ auth()->user()->name }} 👋</h2>
                <p>ภาพรวมร้านและสาขาของคุณ พร้อมดูแลทุกวัน</p>
            </div>
            <div class="welcome-date">📅 {{ \Illuminate\Support\Carbon::parse($today)->locale('th')->translatedFormat('วันlที่ j F Y') }}</div>
        </section>

        <div class="grid">
            <div class="card">
                <p style="color: #64748b; font-size: 0.875rem;">สาขาที่เปิดให้บริการ</p>
                <p class="card-num">{{ $stats['total_branches'] }}</p>
            </div>
            <div class="card">
                <p style="color: #64748b; font-size: 0.875rem;">พนักงานเช็คชื่อเข้างาน</p>
                <p class="card-num" style="color: #10b981;">{{ $stats['present_count'] }}</p>
            </div>
            <div class="card">
                <p style="color: #64748b; font-size: 0.875rem;">มาสายวันนี้</p>
                <p class="card-num" style="color: #f59e0b;">{{ $stats['late_count'] }}</p>
            </div>
            <div class="card">
                <p style="color: #64748b; font-size: 0.875rem;">ส่งผลนับสต็อกแล้ว</p>
                <p class="card-num">{{ $stats['stock_counted_branches'] }}</p>
            </div>
            <div class="card">
                <p style="color: #64748b; font-size: 0.875rem;">สินค้าใกล้หมด / หมดสต็อก</p>
                <p class="card-num" style="color: #ef4444;">{{ $stats['low_stock_count'] }}</p>
            </div>
            <div class="card">
                <p style="color: #64748b; font-size: 0.875rem;">เช็คลิสต์รอตรวจสอบ</p>
                <p class="card-num">{{ $stats['pending_checklists'] }}</p>
            </div>
        </div>

        <!-- รายการแจ้งเตือนล่าสุด -->
        <div class="table-container">
            <div class="table-title">
                <span>🔔 การแจ้งเตือนล่าสุด</span>
            </div>
            @if($recentNotifications->isEmpty())
                <p style="color: #94a3b8; font-size: 0.875rem;">ยังไม่มีการแจ้งเตือนใหม่</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>เวลา</th>
                            <th>ประเภท</th>
                            <th>หัวข้อข้อความ</th>
                            <th>รายละเอียด</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentNotifications as $notif)
                            <tr>
                                <td style="white-space: nowrap; color: #64748b;">
                                    {{ $notif->created_at ? $notif->created_at->format('H:i:s d/m/Y') : '-' }}
                                </td>
                                <td>
                                    @if($notif->type === 'out_of_stock')
                                        <span class="badge badge-red">🚨 สินค้าหมด</span>
                                    @elseif($notif->type === 'low_stock')
                                        <span class="badge badge-amber">⚠️ สินค้าใกล้หมด</span>
                                    @elseif($notif->type === 'abnormal_stock_drop')
                                        <span class="badge badge-amber">🔎 ลดผิดปกติ</span>
                                    @else
                                        <span class="badge badge-blue">{{ $notif->type }}</span>
                                    @endif
                                </td>
                                <td style="font-weight: 600;">{{ $notif->title }}</td>
                                <td style="color: #64748b;">{{ $notif->body }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <!-- รายการสินค้าใกล้หมดหรือหมดสต็อกที่ต้องเติม -->
        <div class="table-container">
            <div class="table-title">
                <span>⚠️ สินค้าใกล้หมดหรือหมดสต็อกที่ต้องเติมของ</span>
                <a href="{{ route('admin.stock.index') }}" style="color: #0284c7; font-size: 0.875rem; text-decoration: none;">ดูสต็อกทั้งหมด →</a>
            </div>
            @if($lowStockItems->isEmpty())
                <p style="color: #10b981; font-size: 0.875rem;">✅ สินค้าทุกรายการอยู่ในระดับปลอดภัย (ไม่มีสินค้าใกล้หมด)</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>สาขา</th>
                            <th>สินค้า / ไซส์</th>
                            <th>คงเหลือ</th>
                            <th>ขั้นต่ำ</th>
                            <th>สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lowStockItems as $item)
                            <tr>
                                <td>{{ $item->branch?->name }}</td>
                                <td style="font-weight: 500;">{{ $item->item_name }}</td>
                                <td style="font-weight: 700; color: {{ $item->qty == 0 ? '#dc2626' : '#d97706' }};">
                                    {{ $item->qty }}
                                </td>
                                <td>{{ $item->min_qty }}</td>
                                <td>
                                    @if($item->qty <= 0)
                                        <span class="badge badge-red">หมดสต็อก</span>
                                    @else
                                        <span class="badge badge-amber">ใกล้หมด</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</body>
</html>
