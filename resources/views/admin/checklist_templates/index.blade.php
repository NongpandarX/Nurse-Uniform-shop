<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แม่แบบเช็คลิสต์ — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'checklist-templates'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">แม่แบบเช็คลิสต์</h1>
                <p class="mt-1 text-sm text-slate-500">รายการตรวจเช็คประจำวันสำหรับเปิด-ปิดร้าน และหัวข้อที่ต้องถ่ายภาพหลักฐาน</p>
            </div>
            <a href="{{ route('admin.checklist-reviews.index') }}" class="btn-secondary shrink-0">ไปหน้ารีวิวเช็คลิสต์</a>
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
                            <th class="px-5 py-3 whitespace-nowrap">ประเภท</th>
                            <th class="px-5 py-3">ชื่อแม่แบบ</th>
                            <th class="px-5 py-3 whitespace-nowrap">จำนวนข้อตรวจ</th>
                            <th class="px-5 py-3 whitespace-nowrap">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($templates as $tpl)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-info">
                                        {{ $tpl->type instanceof \App\Enums\ChecklistType ? $tpl->type->label() : ($tpl->type instanceof \BackedEnum ? $tpl->type->value : (string) $tpl->type) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $tpl->name }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="badge-neutral num">{{ $tpl->items->count() }} หัวข้อย่อย</span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($tpl->is_active)
                                        <span class="badge-ok">เปิดใช้งาน</span>
                                    @else
                                        <span class="badge-warn">ปิดใช้งาน</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-slate-400">
                                    ยังไม่มีแม่แบบเช็คลิสต์ในระบบ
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
