<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สินค้าและไซส์ — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'products'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">สินค้าและราคาตามไซส์</h1>
                <p class="mt-1 text-sm text-slate-500">แคตตาล็อกชุดพยาบาล กางเกง กระโปรง และราคาจำหน่ายอย่างเป็นทางการแยกตามขนาด</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('staff.stock.index') }}" class="btn-primary">อัปเดตสต็อกหน้าร้าน</a>
                <a href="{{ route('admin.stock.index') }}" class="btn-secondary">ดูตารางสต็อก</a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <section class="pos-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3 whitespace-nowrap">รหัส</th>
                            <th class="px-5 py-3 whitespace-nowrap">ชื่อสินค้า</th>
                            <th class="px-5 py-3 whitespace-nowrap">หมวดหมู่</th>
                            <th class="px-5 py-3 whitespace-nowrap">ประเภทไซส์</th>
                            <th class="px-5 py-3">ไซส์และราคาจำหน่าย</th>
                            <th class="px-5 py-3 whitespace-nowrap">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($products as $prod)
                            <tr class="hover:bg-slate-50/80 align-top">
                                <td class="px-5 py-3.5 font-bold text-slate-900 whitespace-nowrap num">{{ $prod->code }}</td>
                                <td class="px-5 py-3.5 font-semibold text-slate-900 whitespace-nowrap">{{ $prod->name }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-info">
                                        {{ $prod->category?->label() ?? ($prod->category->value ?? $prod->category) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($prod->has_sizes)
                                        <span class="badge-ok">มีไซส์</span>
                                    @else
                                        <span class="badge-neutral">ไม่มีไซส์</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($prod->variants->isEmpty())
                                        <span class="text-slate-400">ไม่มีรายการไซส์</span>
                                    @else
                                        <div class="flex flex-wrap gap-1.5 max-w-xl">
                                            @foreach($prod->variants as $variant)
                                                <span class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs num">
                                                    @if($variant->option)
                                                        <span class="font-semibold text-brand-700">{{ $variant->option }}</span>
                                                    @endif
                                                    <strong class="text-slate-900">{{ $variant->size?->value ?? (string) ($variant->size ?? 'มาตรฐาน') }}</strong>
                                                    @if($variant->price > 0)
                                                        <span class="font-semibold text-emerald-700">{{ number_format($variant->price, 0) }}฿</span>
                                                    @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($prod->is_active)
                                        <span class="badge-ok">วางจำหน่าย</span>
                                    @else
                                        <span class="badge-warn">หยุดจำหน่าย</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                                    ยังไม่มีข้อมูลสินค้าในระบบ
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($products->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/60">
                    {{ $products->links() }}
                </div>
            @endif
        </section>
    </main>
</body>
</html>
