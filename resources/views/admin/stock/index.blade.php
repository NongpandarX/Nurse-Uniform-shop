<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสต็อกสินค้า — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'stock'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">จัดการสต็อกสินค้าแยกตามสาขา</h1>
                <p class="mt-1 text-sm text-slate-500">ดูตารางสต็อกแบบสินค้า × ไซส์ และตรวจสอบสถานะสินค้าใกล้หมดของแต่ละสาขา</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('staff.stock.index') }}" class="btn-success">อัปเดตสต็อกหน้าร้าน</a>
                <a href="{{ route('admin.stock.movements') }}" class="btn-secondary">ประวัติเคลื่อนไหวสต็อก</a>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            @php
                $ignoreUnstocked = (bool) \App\Models\Setting::get('low_stock_ignore_unstocked', true);
            @endphp
            @foreach($branches as $branch)
                @php
                    $lowQuery = \App\Models\StockLevel::withoutGlobalScopes()
                        ->where('branch_id', $branch->id);
                    $lowCount = $ignoreUnstocked
                        ? $lowQuery->actionableRestock()->count()
                        : $lowQuery->needsRestock()->count();
                @endphp
                <div class="pos-card p-5 flex flex-col justify-between gap-4">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="text-base font-bold text-slate-900">{{ $branch->name }}</h2>
                            <span class="badge-info">{{ $branch->code }}</span>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500 num">
                            เวลาทำการ: {{ substr($branch->open_time, 0, 5) }} - {{ substr($branch->close_time, 0, 5) }} น.
                        </p>
                        <div class="mt-3">
                            @if($lowCount > 0)
                                <span class="badge-err num">ใกล้หมด / หมดสต็อก: {{ $lowCount }} รายการ</span>
                            @else
                                <span class="badge-ok">สต็อกปกติทุกรายการ</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-3 border-t border-slate-100">
                        <a href="{{ route('admin.stock.show', $branch->id) }}" class="btn-primary flex-1 py-2 text-xs">ดูตารางสต็อก</a>
                        <a href="{{ route('staff.stock.index', ['branch_id' => $branch->id]) }}" class="btn-secondary py-2 px-3 text-xs">แก้ไขยอด</a>
                    </div>
                </div>
            @endforeach
        </div>
    </main>
</body>
</html>
