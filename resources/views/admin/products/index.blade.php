<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สินค้าและไซส์ — ร้านชุดพยาบาล มินลดา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Sarabun', sans-serif; }
        body { background: #f8fafc; color: #1e293b; display: flex; min-height: 100vh; }
        .main { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.35rem; background: #0284c7; color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; text-decoration: none; font-size: 0.875rem; font-weight: 500; border: none; cursor: pointer; }
        .btn:hover { background: #0369a1; }
        .btn-sm { padding: 0.3rem 0.6rem; font-size: 0.8rem; border-radius: 0.25rem; }
        .btn-gray { background: #e2e8f0; color: #334155; }
        .btn-gray:hover { background: #cbd5e1; }
        .table-container { background: white; border-radius: 0.75rem; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 2rem; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        th, td { padding: 0.75rem; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; }
        .badge { display: inline-block; padding: 0.2rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-blue { background: #e0f2fe; color: #0284c7; }
        .badge-amber { background: #fef3c7; color: #b45309; }
        .variant-tag { display: inline-block; background: #f1f5f9; color: #334155; padding: 0.15rem 0.45rem; border-radius: 0.25rem; font-size: 0.75rem; margin: 0.15rem; }
        .alert-success { background: #dcfce7; color: #166534; padding: 0.875rem 1rem; border-radius: 0.5rem; border: 1px solid #86efac; margin-bottom: 1.5rem; font-size: 0.875rem; }
        @media (max-width: 768px) {
            body { display: block; }
            .main { padding: 1.1rem; }
            .header { flex-direction: column; align-items: flex-start; gap: 0.75rem; }
        }
    </style>
</head>
<body>
    @include('admin.partials.sidebar', ['active' => 'products'])

    <div class="main">
        <div class="header">
            <div>
                <h1 style="font-size: 1.75rem; font-weight: 700;">👗 สินค้าและไซส์ (Products & Sizes)</h1>
                <p style="color: #64748b; font-size: 0.875rem;">จัดการแคตตาล็อกสินค้า ชุดพยาบาล และตัวเลือกไซส์ทั้งหมดของร้าน (§5.2)</p>
            </div>
            <div>
                <a href="{{ route('admin.stock.index') }}" class="btn btn-gray">📦 ไปที่สต็อกสินค้า</a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert-success">
                ✅ {{ session('success') }}
            </div>
        @endif

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 80px;">รหัส</th>
                        <th>ชื่อสินค้า</th>
                        <th>หมวดหมู่</th>
                        <th>มีไซส์</th>
                        <th>ไซส์ / ตัวเลือกที่มีจำหน่าย</th>
                        <th>สถานะ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $prod)
                        <tr>
                            <td><strong>{{ $prod->code }}</strong></td>
                            <td style="font-weight: 600; color: #0f172a;">{{ $prod->name }}</td>
                            <td>
                                <span class="badge badge-blue">
                                    {{ $prod->category?->label() ?? ($prod->category->value ?? $prod->category) }}
                                </span>
                            </td>
                            <td>
                                @if($prod->has_sizes)
                                    <span class="badge badge-green">มีไซส์</span>
                                @else
                                    <span class="badge" style="background: #f1f5f9; color: #64748b;">ไม่มีไซส์</span>
                                @endif
                            </td>
                            <td>
                                @if($prod->variants->isEmpty())
                                    <span style="color: #94a3b8;">ไม่มีรายการไซส์</span>
                                @else
                                    @foreach($prod->variants as $variant)
                                        <span class="variant-tag">
                                            <strong>{{ $variant->size?->value ?? (string)($variant->size ?? '-') }}</strong>
                                            @if($variant->price > 0)
                                                ({{ number_format($variant->price, 0) }}฿)
                                            @endif
                                        </span>
                                    @endforeach
                                @endif
                            </td>
                            <td>
                                @if($prod->is_active)
                                    <span class="badge badge-green">วางจำหน่าย</span>
                                @else
                                    <span class="badge badge-amber">หยุดจำหน่าย</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                ยังไม่มีข้อมูลสินค้าในระบบ
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if($products->hasPages())
                <div style="margin-top: 1.5rem;">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </div>
</body>
</html>
