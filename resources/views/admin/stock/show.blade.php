<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สต็อกสาขา {{ $branch->name }} — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: #0f172a; color: #f8fafc; padding: 1.5rem; display: flex; flex-direction: column; }
        .sidebar h2 { font-size: 1.125rem; font-weight: 700; color: #38bdf8; margin-bottom: 2rem; }
        .sidebar a { color: #94a3b8; text-decoration: none; padding: 0.625rem 0.75rem; border-radius: 0.375rem; display: block; margin-bottom: 0.375rem; font-size: 0.9375rem; }
        .sidebar a.active, .sidebar a:hover { background: #1e293b; color: white; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .table-container { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 1.5rem; overflow-x: auto; margin-bottom: 2rem; }
        table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
        th, td { border: 1px solid #cbd5e1; padding: 0.5rem; text-align: center; }
        th { background: #f1f5f9; font-weight: 600; }
        .product-name-col { text-align: left; font-weight: 600; white-space: nowrap; padding-left: 0.75rem; }
        /* ไฮไลต์ช่องที่ <= min_qty เป็นสีแดง (§9) */
        .cell-low-stock { background-color: #fee2e2 !important; color: #b91c1c !important; font-weight: 700; }
        .cell-out-of-stock { background-color: #fca5a5 !important; color: #7f1d1d !important; font-weight: 800; }
        .btn-logout { background: none; border: none; color: #ef4444; cursor: pointer; padding: 0.5rem 0; font-size: 0.875rem; }
        .btn { display: inline-block; background: #0284c7; color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.875rem; font-weight: 500; }
        .legend { display: flex; gap: 1rem; align-items: center; margin-bottom: 1rem; font-size: 0.875rem; }
        .legend-box { width: 16px; height: 16px; border-radius: 3px; display: inline-block; vertical-align: middle; margin-right: 0.25rem; }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'stock'])

    <div class="main">
        <div class="header">
            <div>
                <a href="{{ route('admin.stock.index') }}" style="color: #64748b; text-decoration: none; font-size: 0.875rem;">← ย้อนกลับไปเลือกสาขา</a>
                <h1 style="font-size: 1.75rem; font-weight: 700; margin-top: 0.25rem;">ตารางสต็อก: สาขา{{ $branch->name }}</h1>
            </div>
            <div>
                <a href="{{ route('admin.stock.movements', ['branch_id' => $branch->id]) }}" class="btn" style="background: #475569;">📜 ดู Ledger สาขานี้</a>
            </div>
        </div>

        <div class="legend">
            <div><span class="legend-box" style="background: #fee2e2; border: 1px solid #f87171;"></span> สีแดงอ่อน: สินค้าใกล้หมด (≤ min_qty)</div>
            <div><span class="legend-box" style="background: #fca5a5; border: 1px solid #ef4444;"></span> สีแดงเข้ม: สินค้าหมดสต็อก (0 ชิ้น)</div>
            <div><span class="legend-box" style="background: white; border: 1px solid #cbd5e1;"></span> สีขาว: สต็อกปกติ</div>
        </div>

        @php
            $standardSizes = \App\Enums\Size::cases();
        @endphp

        <!-- ตารางสินค้าที่มีไซส์ (เสื้อ, กระโปรง, กางเกง) -->
        <div class="table-container">
            <h3 style="margin-bottom: 1rem; font-size: 1.125rem;">👗 ชุดพยาบาล กระโปรง และกางเกง (ตารางแบบ × ไซส์)</h3>
            <table>
                <thead>
                    <tr>
                        <th class="product-name-col">แบบสินค้า</th>
                        <th style="width: 70px;">ตัวเลือก</th>
                        @foreach($standardSizes as $size)
                            <th style="width: 55px;">{{ $size->value }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($products->where('has_sizes', true) as $product)
                        @php
                            $variantsGrouped = $product->variants->groupBy(fn($v) => $v->option ?? '-');
                        @endphp
                        @foreach($variantsGrouped as $opt => $variants)
                            <tr>
                                <td class="product-name-col">{{ $product->name }}</td>
                                <td style="color: #64748b; font-size: 0.8125rem;">{{ $opt !== '-' ? $opt : '-' }}</td>
                                @foreach($standardSizes as $size)
                                    @php
                                        $variant = $variants->first(fn($v) => $v->size === $size);
                                        $stockLevel = $variant?->stockLevels->first();
                                        $qty = $stockLevel?->qty ?? 0;
                                        $minQty = $stockLevel?->min_qty ?? 7;
                                        
                                        $cellClass = '';
                                        if ($stockLevel) {
                                            if ($qty <= 0) {
                                                $cellClass = 'cell-out-of-stock';
                                            } elseif ($qty <= $minQty) {
                                                $cellClass = 'cell-low-stock';
                                            }
                                        }
                                    @endphp
                                    <td class="{{ $cellClass }}" title="{{ $variant?->full_name }}: {{ $qty }} ชิ้น (ขั้นต่ำ {{ $minQty }})">
                                        {{ $stockLevel ? $qty : '-' }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- ตารางอุปกรณ์เสริม (ไม่มีไซส์) -->
        <div class="table-container">
            <h3 style="margin-bottom: 1rem; font-size: 1.125rem;">🎖️ อุปกรณ์เสริมและหมวก (ไม่มีไซส์)</h3>
            <table>
                <thead>
                    <tr>
                        <th class="product-name-col">รายการอุปกรณ์</th>
                        <th style="width: 120px;">รหัสสินค้า</th>
                        <th style="width: 120px;">จำนวนคงเหลือ</th>
                        <th style="width: 120px;">เกณฑ์ขั้นต่ำ</th>
                        <th style="width: 140px;">สถานะ</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products->where('has_sizes', false) as $product)
                        @php
                            $variant = $product->variants->first();
                            $stockLevel = $variant?->stockLevels->first();
                            $qty = $stockLevel?->qty ?? 0;
                            $minQty = $stockLevel?->min_qty ?? 5;
                            $isOut = $stockLevel && $qty <= 0;
                            $isLow = $stockLevel && $qty > 0 && $qty <= $minQty;
                        @endphp
                        <tr>
                            <td class="product-name-col">{{ $product->name }}</td>
                            <td><code>{{ $product->code }}</code></td>
                            <td class="{{ $isOut ? 'cell-out-of-stock' : ($isLow ? 'cell-low-stock' : '') }}" style="font-weight: 700;">
                                {{ $stockLevel ? $qty : '-' }}
                            </td>
                            <td>{{ $minQty }}</td>
                            <td>
                                @if($isOut)
                                    <span style="background: #fee2e2; color: #dc2626; padding: 0.2rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">🚨 หมดสต็อก</span>
                                @elseif($isLow)
                                    <span style="background: #fef3c7; color: #d97706; padding: 0.2rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">⚠️ ใกล้หมด</span>
                                @else
                                    <span style="background: #dcfce7; color: #16a34a; padding: 0.2rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">✅ ปกติ</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

