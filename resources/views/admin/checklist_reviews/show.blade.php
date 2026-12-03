<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตรวจสอบเช็คลิสต์ — ร้านชุดพยาบาล มินลดา</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 lg:flex">
    @include('admin.partials.sidebar', ['active' => 'checklist-reviews'])

    <main class="flex-1 min-w-0 w-full p-4 sm:p-6 lg:p-8 space-y-6">
        @php
            $statusStr = $submission->status instanceof \BackedEnum ? $submission->status->value : (string) $submission->status;
        @endphp

        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div class="space-y-1.5">
                <a href="{{ route('admin.checklist-reviews.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                    <span>กลับไปหน้ารีวิวเช็คลิสต์</span>
                </a>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">รายละเอียดเช็คลิสต์ — สาขา {{ $submission->branch?->name }}</h1>
                <p class="text-sm text-slate-500">แม่แบบ: {{ $submission->template?->name }} · วันที่: {{ $submission->check_date ? \Carbon\Carbon::parse($submission->check_date)->format('d/m/Y') : '-' }}</p>
            </div>
            @if($statusStr === 'pending' || $statusStr === 'submitted')
                <form method="POST" action="{{ route('admin.checklist-reviews.approve', $submission->id) }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="btn-success">อนุมัติผ่าน</button>
                </form>
            @endif
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <section class="pos-card p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <div class="text-xs font-medium text-slate-500">สาขา</div>
                <div class="mt-1 text-base font-semibold text-slate-900">{{ $submission->branch?->name }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">ผู้ส่งเช็คลิสต์</div>
                <div class="mt-1 text-base font-semibold text-slate-900">{{ $submission->submitter?->name ?? '-' }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">เวลาส่ง</div>
                <div class="mt-1 text-base font-semibold text-slate-900 num">{{ $submission->submitted_at ? $submission->submitted_at->format('d/m/Y H:i:s น.') : '-' }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">สถานะการตรวจสอบ</div>
                <div class="mt-1">
                    @if($statusStr === 'approved')
                        <span class="badge-ok">อนุมัติแล้ว</span>
                    @elseif($statusStr === 'rejected')
                        <span class="badge-err">ตีกลับ</span>
                    @else
                        <span class="badge-warn">รอการตรวจ</span>
                    @endif
                </div>
            </div>
        </section>

        <section class="pos-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-base font-bold text-slate-900">รายการตรวจ</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-5 py-3 w-14">#</th>
                            <th class="px-5 py-3">หัวข้อตรวจ</th>
                            <th class="px-5 py-3 whitespace-nowrap">ผลการตรวจ</th>
                            <th class="px-5 py-3">รูปถ่ายหลักฐาน</th>
                            <th class="px-5 py-3">หมายเหตุ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($submission->items as $idx => $it)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 text-slate-500 num">{{ $idx + 1 }}</td>
                                <td class="px-5 py-3.5 font-semibold text-slate-900">
                                    {{ $it->templateItem?->title ?? 'หัวข้อตรวจ' }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($it->is_passed)
                                        <span class="badge-ok">ผ่าน</span>
                                    @else
                                        <span class="badge-err">ไม่ผ่าน</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($it->photos && $it->photos->isNotEmpty())
                                        <div class="flex flex-wrap gap-2">
                                            @foreach($it->photos as $photo)
                                                <a href="{{ asset('storage/' . $photo->file_path) }}" target="_blank" class="block">
                                                    <img src="{{ asset('storage/' . $photo->file_path) }}" class="w-16 h-16 rounded-lg object-cover border border-slate-200 hover:opacity-90 transition" alt="หลักฐาน">
                                                </a>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">ไม่มีรูป</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-slate-500">{{ $it->note ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-slate-400">
                                    ไม่มีรายการตรวจในชุดนี้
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
