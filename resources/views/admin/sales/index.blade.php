<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สรุปยอดขาย 4 สาขา — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'sales'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">สรุปยอดขายรวม 4 สาขา</h1>
                <p class="mt-1 text-sm text-slate-500">ติดตามยอดจำหน่ายชุดพยาบาลแยกรายเดือน และเปรียบเทียบสัดส่วนแต่ละสาขา</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('pos.index') }}" class="btn-success">เปิดหน้า POS</a>
                <a href="{{ route('admin.sales.orders') }}" class="btn-secondary">ประวัติบิลขายทั้งหมด</a>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('admin.sales.index') }}" class="pos-card p-4 flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="w-full sm:w-48">
                <label for="month" class="block text-xs font-semibold text-slate-600 mb-1">เลือกเดือน</label>
                <input type="month" name="month" id="month" value="{{ $selectedMonth }}" class="pos-input">
            </div>
            <div class="w-full sm:w-64">
                <label for="branch_id" class="block text-xs font-semibold text-slate-600 mb-1">เลือกสาขา</label>
                <select name="branch_id" id="branch_id" class="pos-input">
                    <option value="">ทุกสาขา (รวมทั้งหมด)</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string) $selectedBranchId === (string) $b->id ? 'selected' : '' }}>
                            {{ $b->name }} ({{ $b->code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary">ดูรายงาน</button>
                <a href="{{ route('admin.sales.index') }}" class="btn-secondary">เดือนปัจจุบัน</a>
            </div>
        </form>

        {{-- Summary KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="pos-card p-5">
                <p class="text-xs font-semibold text-slate-500">ยอดขายรวมประจำเดือน</p>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-emerald-600 num">฿{{ number_format($summary['total_sales'] ?? 0, 2) }}</p>
                <p class="mt-1 text-xs text-slate-400">เดือน {{ $selectedMonth }}</p>
            </div>
            <div class="pos-card p-5">
                <p class="text-xs font-semibold text-slate-500">จำนวนบิลสำเร็จ</p>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-slate-900 num">{{ number_format($summary['total_orders'] ?? 0) }}</p>
                <p class="mt-1 text-xs text-slate-400">ออเดอร์ที่ชำระเงินแล้ว</p>
            </div>
            <div class="pos-card p-5">
                <p class="text-xs font-semibold text-slate-500">จำนวนชิ้นสินค้าที่ขายได้</p>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-brand-700 num">{{ number_format($summary['total_items'] ?? 0) }}</p>
                <p class="mt-1 text-xs text-slate-400">ชุด / ตัว / ชิ้น</p>
            </div>
            <div class="pos-card p-5">
                <p class="text-xs font-semibold text-slate-500">ยอดขายเฉลี่ยต่อบิล</p>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-slate-900 num">฿{{ number_format($summary['average_order_value'] ?? 0, 2) }}</p>
                <p class="mt-1 text-xs text-slate-400">ค่าเฉลี่ยต่อใบเสร็จ</p>
            </div>
        </div>

        {{-- Branch Comparison --}}
        <section class="pos-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">เปรียบเทียบยอดขายแยกตามสาขา (เดือน {{ $selectedMonth }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3">สาขา</th>
                            <th class="px-5 py-3 whitespace-nowrap">รหัส</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">จำนวนบิล</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">จำนวนชิ้น</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">ยอดขายรวม (บาท)</th>
                            <th class="px-5 py-3 min-w-[180px]">สัดส่วนยอดขาย</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($branchComparison as $bData)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $bData['branch_name'] }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-info">{{ $bData['branch_code'] }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right num text-slate-700">{{ number_format($bData['total_orders'] ?? 0) }}</td>
                                <td class="px-5 py-3.5 text-right num text-slate-700">{{ number_format($bData['total_items'] ?? 0) }}</td>
                                <td class="px-5 py-3.5 text-right font-bold text-emerald-700 num">
                                    ฿{{ number_format($bData['total_sales'] ?? 0, 2) }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-between text-xs font-semibold text-slate-700 mb-1 num">
                                        <span>{{ $bData['share_percentage'] ?? 0 }}%</span>
                                    </div>
                                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-brand-600 rounded-full" style="width: {{ min(100, (float) ($bData['share_percentage'] ?? 0)) }}%;"></div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                                    ยังไม่มียอดขายในเดือนนี้
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Top Selling Products --}}
        <section class="pos-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-base font-bold text-slate-900">อันดับสินค้าขายดีประจำเดือน</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3 w-20">อันดับ</th>
                            <th class="px-5 py-3">สินค้า / ไซส์</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">จำนวนที่ขายได้</th>
                            <th class="px-5 py-3 text-right whitespace-nowrap">ยอดขายรวม (บาท)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($topProducts as $idx => $tp)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 font-bold num">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-md text-xs font-bold {{ $idx < 3 ? 'bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-600/20' : 'bg-slate-100 text-slate-600' }}">
                                        #{{ $idx + 1 }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-900">
                                    {{ $tp['variant_name'] ?? $tp['product_name'] }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-semibold text-brand-700 num">
                                    {{ number_format($tp['total_qty_sold'] ?? 0) }} ชิ้น
                                </td>
                                <td class="px-5 py-3.5 text-right font-bold text-emerald-700 num">
                                    ฿{{ number_format($tp['total_revenue'] ?? 0, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-slate-400">
                                    ยังไม่มีข้อมูลสินค้าขายดีในเดือนนี้
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
