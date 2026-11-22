<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สรุปยอดขาย 4 สาขา — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.35rem; background: #0284c7; color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.875rem; font-weight: 500; border: none; cursor: pointer; }
        .btn:hover { background: #0369a1; }
        .btn-gray { background: #e2e8f0; color: #334155; }
        .btn-gray:hover { background: #cbd5e1; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem; }
        .card { background: white; padding: 1.35rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; }
        .card-num { font-size: 1.85rem; font-weight: 700; color: #0284c7; margin-top: 0.35rem; }
        .filter-bar { background: white; padding: 1rem 1.25rem; border-radius: 0.75rem; border: 1px solid #e2e8f0; margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; gap: 0.35rem; }
        .filter-group label { font-size: 0.8125rem; font-weight: 600; color: #475569; }
        .filter-group select, .filter-group input { padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.375rem; font-size: 0.875rem; background: white; }
        .table-container { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 1.5rem; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        th, td { padding: 0.75rem; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; }
        .badge { display: inline-block; padding: 0.2rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-blue { background: #e0f2fe; color: #0284c7; }
        .progress-bar-bg { background: #e2e8f0; border-radius: 9999px; height: 8px; width: 100%; overflow: hidden; margin-top: 4px; }
        .progress-bar-fill { background: #0284c7; height: 100%; border-radius: 9999px; }
        @media (max-width: 768px) {
            body { display: block; }
            .main { padding: 1.1rem; }
            .header { flex-direction: column; align-items: flex-start; gap: 0.75rem; }
        }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'sales'])

    <div class="main">
        <div class="header">
            <div>
                <h1 style="font-size: 1.75rem; font-weight: 700;">💰 สรุปยอดขายรวม 4 สาขา (POS Monthly Analytics)</h1>
                <p style="color: #64748b; font-size: 0.875rem;">ติดตามยอดจำหน่ายชุดพยาบาลแยกรายเดือน (เริ่มนับ 0 ทุกต้นเดือน) และประวัติยอดขายย้อนหลัง (§5.9)</p>
            </div>
            <div>
                <a href="{{ route('admin.sales.orders') }}" class="btn btn-gray">🧾 ดูประวัติบิลขายทั้งหมด</a>
            </div>
        </div>

        <!-- แถบเลือกเดือนและสาขา -->
        <form method="GET" action="{{ route('admin.sales.index') }}" class="filter-bar">
            <div class="filter-group">
                <label for="month">เลือกเดือน:</label>
                <input type="month" name="month" id="month" value="{{ $selectedMonth }}">
            </div>
            <div class="filter-group">
                <label for="branch_id">เลือกสาขา:</label>
                <select name="branch_id" id="branch_id">
                    <option value="">ทุกสาขา (รวมทั้ง 4 สาขา)</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $selectedBranchId == $b->id ? 'selected' : '' }}>
                            {{ $b->name }} ({{ $b->code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn">🔍 ดูรายงาน</button>
            <a href="{{ route('admin.sales.index') }}" class="btn btn-gray">เดือนปัจจุบัน</a>
        </form>

        <!-- การ์ดตัวเลขสรุปประจำเดือน -->
        <div class="grid">
            <div class="card">
                <p style="color: #64748b; font-size: 0.875rem;">ยอดขายรวมประจำเดือน</p>
                <p class="card-num" style="color: #059669;">฿{{ number_format($summary['total_sales'] ?? 0, 2) }}</p>
                <p style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.25rem;">เดือน {{ $selectedMonth }}</p>
            </div>
            <div class="card">
                <p style="color: #64748b; font-size: 0.875rem;">จำนวนบิลสำเร็จ</p>
                <p class="card-num">{{ number_format($summary['order_count'] ?? 0) }}</p>
                <p style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.25rem;">ออเดอร์ชำระเงินแล้ว</p>
            </div>
            <div class="card">
                <p style="color: #64748b; font-size: 0.875rem;">จำนวนชิ้นสินค้าที่ขายได้</p>
                <p class="card-num" style="color: #0284c7;">{{ number_format($summary['items_sold_count'] ?? 0) }}</p>
                <p style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.25rem;">ชุด / ตัว</p>
            </div>
            <div class="card">
                <p style="color: #64748b; font-size: 0.875rem;">ยอดขายเฉลี่ยต่อบิล</p>
                <p class="card-num">฿{{ number_format($summary['avg_order_value'] ?? 0, 2) }}</p>
                <p style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.25rem;">Average Ticket</p>
            </div>
        </div>

        <!-- ตารางเปรียบเทียบยอดขายรวม 4 สาขา -->
        <div class="table-container">
            <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1rem;">🏢 เปรียบเทียบยอดขายรวมแยกตามสาขา (เดือน {{ $selectedMonth }})</h3>
            <table>
                <thead>
                    <tr>
                        <th>สาขา</th>
                        <th>รหัส</th>
                        <th style="text-align: right;">จำนวนบิล</th>
                        <th style="text-align: right;">จำนวนชิ้น</th>
                        <th style="text-align: right;">ยอดขายรวม (บาท)</th>
                        <th style="width: 220px;">สัดส่วนยอดขาย (% Share)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($branchComparison['branches'] ?? [] as $bData)
                        <tr>
                            <td style="font-weight: 600; color: #0f172a;">{{ $bData['branch_name'] }}</td>
                            <td><span class="badge badge-blue">{{ $bData['branch_code'] }}</span></td>
                            <td style="text-align: right;">{{ number_format($bData['order_count']) }}</td>
                            <td style="text-align: right;">{{ number_format($bData['items_sold_count']) }}</td>
                            <td style="text-align: right; font-weight: 700; color: #059669;">
                                ฿{{ number_format($bData['total_sales'], 2) }}
                            </td>
                            <td>
                                <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 2px;">
                                    <span>{{ $bData['percent_of_total'] }}%</span>
                                </div>
                                <div class="progress-bar-bg">
                                    <div class="progress-bar-fill" style="width: {{ min(100, $bData['percent_of_total']) }}%;"></div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                ยังไม่มียอดขายในเดือนนี้
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- สินค้าขายดีประจำเดือน -->
        <div class="table-container">
            <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1rem;">🏆 อันดับสินค้าขายดีประจำเดือน (Top Selling Products)</h3>
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;">อันดับ</th>
                        <th>สินค้า / ไซส์</th>
                        <th style="text-align: right;">จำนวนที่ขายได้ (ชิ้น)</th>
                        <th style="text-align: right;">ยอดขายรวม (บาท)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topProducts as $idx => $tp)
                        <tr>
                            <td>
                                @if($idx === 0) 🥇
                                @elseif($idx === 1) 🥈
                                @elseif($idx === 2) 🥉
                                @else #{{ $idx + 1 }}
                                @endif
                            </td>
                            <td style="font-weight: 600; color: #0f172a;">{{ $tp['product_name'] }}</td>
                            <td style="text-align: right; font-weight: 700; color: #0284c7;">
                                {{ number_format($tp['total_qty']) }} ชิ้น
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #059669;">
                                ฿{{ number_format($tp['total_revenue'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                ยังไม่มีข้อมูลสินค้าขายดีในเดือนนี้
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
