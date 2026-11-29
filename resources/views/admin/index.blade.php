@extends('layout')

@section('title', 'Quản trị')

@php
    $fmt = fn ($s) => floor($s / 60).' phút'.($s % 60 ? ' '.($s % 60).'s' : '');
    $totalMin = $totalSeconds / 60;
    $timeColor = $totalMin < 15 ? 'text-amber-600' : ($totalMin > 25 ? 'text-red-600' : 'text-green-700');
    $typeIcons = ['choice' => '🔤', 'truefalse' => '✅', 'order' => '🔢', 'essay' => '✍️'];
@endphp

@section('content')
<div class="max-w-6xl mx-auto p-4">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <h1 class="text-2xl font-black">⚙ Quản lý câu hỏi & đội</h1>
        <div class="flex flex-wrap gap-2">
            <a href="/admin/questions/create" class="bg-green-600 text-white rounded-lg px-4 py-2 font-semibold">+ Thêm câu hỏi</a>
            <a href="/admin/backups" class="bg-white border rounded-lg px-4 py-2 font-semibold">💾 Sao lưu / Khôi phục</a>
            <a href="/host" class="bg-blue-600 text-white rounded-lg px-4 py-2 font-semibold">🎤 Về trang MC</a>
        </div>
    </div>

    @if (session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-4">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-4">{{ $errors->first() }}</div>
    @endif

    {{-- Ước tính thời lượng --}}
    <div class="bg-white rounded-2xl shadow p-4 mb-6 flex flex-wrap items-center gap-x-8 gap-y-2">
        <div>
            <div class="text-sm text-slate-500">⏱ Thời lượng dự kiến</div>
            <div class="text-3xl font-black {{ $timeColor }}">~{{ round($totalMin) }} phút</div>
        </div>
        @foreach ($rounds as $round)
            <div class="text-sm">
                <div class="font-semibold">{{ $round->title }}</div>
                <div class="text-slate-500">{{ $estimates[$round->id]['count'] }} câu · ~{{ $fmt($estimates[$round->id]['total']) }}</div>
            </div>
        @endforeach
        <p class="text-xs text-slate-400 w-full">
            Mục tiêu 15–25 phút. Cách tính: thời gian trả lời từng câu + {{ \App\Http\Controllers\AdminController::SECONDS_REVEAL }}s công bố mỗi câu
            + giới thiệu, bảng điểm mỗi vòng + {{ \App\Http\Controllers\AdminController::SECONDS_OPENING / 60 }} phút mở màn, kết thúc.
            Muốn rút ngắn: tắt bớt câu (nút <b>Tắt</b>) hoặc giảm thời gian.
        </p>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- ===== Các vòng & câu hỏi ===== --}}
        <div class="lg:col-span-2 space-y-6">
            @foreach ($rounds as $round)
                <div class="bg-white rounded-2xl shadow">
                    <details class="p-4 border-b">
                        <summary class="cursor-pointer flex items-center justify-between gap-3">
                            <span class="text-xl font-bold">{{ $round->title }}</span>
                            <span class="text-sm text-blue-600 shrink-0">✏ Sửa vòng</span>
                        </summary>
                        <form method="POST" action="/admin/rounds/{{ $round->id }}" class="mt-3 space-y-2">
                            @csrf @method('PUT')
                            <div class="flex gap-2">
                                <input name="position" type="number" value="{{ $round->position }}" class="w-20 border rounded-lg px-3 py-2" title="Thứ tự vòng">
                                <input name="title" value="{{ $round->title }}" class="flex-1 border rounded-lg px-3 py-2">
                            </div>
                            <textarea name="description" rows="3" class="w-full border rounded-lg px-3 py-2" placeholder="Luật chơi (hiện trên màn chiếu khi giới thiệu vòng)">{{ $round->description }}</textarea>
                            <button class="bg-blue-600 text-white rounded-lg px-4 py-2">Lưu vòng</button>
                        </form>
                        <form method="POST" action="/admin/rounds/{{ $round->id }}" class="mt-2 text-right"
                            onsubmit="return confirm('Xóa vòng này và TẤT CẢ câu hỏi trong vòng?\n(Hệ thống sẽ tự sao lưu trước khi xóa)')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 text-sm underline">Xóa vòng</button>
                        </form>
                    </details>

                    <div class="divide-y">
                        @php $n = 0; @endphp
                        @forelse ($round->questions as $q)
                            @php if ($q->enabled) $n++; @endphp
                            <div class="p-3 flex gap-3 items-start {{ $q->enabled ? '' : 'bg-slate-50 opacity-60' }}">
                                {{-- Đổi thứ tự --}}
                                <div class="flex flex-col text-slate-400 text-xs">
                                    <form method="POST" action="/admin/questions/{{ $q->id }}/move">@csrf<input type="hidden" name="direction" value="up"><button title="Lên" class="hover:text-slate-800">▲</button></form>
                                    <form method="POST" action="/admin/questions/{{ $q->id }}/move">@csrf<input type="hidden" name="direction" value="down"><button title="Xuống" class="hover:text-slate-800">▼</button></form>
                                </div>
                                <div class="font-bold w-7 text-slate-500">{{ $q->enabled ? $n.'.' : '–' }}</div>
                                @if ($q->image)
                                    <img src="{{ asset($q->image) }}" class="w-12 h-12 object-contain rounded border bg-white shrink-0">
                                @endif
                                <div class="flex-1 min-w-0">
                                    <a href="/admin/questions/{{ $q->id }}/edit" class="font-semibold hover:text-blue-700">{{ $q->content }}</a>
                                    <div class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-500 mt-1">
                                        <span class="bg-slate-100 rounded px-2 py-0.5">{{ $typeIcons[$q->type] ?? '' }} {{ $q->typeLabel() }}</span>
                                        <span>⏱ {{ $q->time_limit }}s</span>
                                        <span>⭐ {{ $q->points }} điểm</span>
                                        @if (! $q->enabled) <span class="text-amber-700 font-semibold">ĐANG TẮT</span> @endif
                                    </div>
                                    <div class="text-xs mt-1 text-green-800">
                                        @if ($q->type === 'essay' && $q->rubric)
                                            Tiêu chí: {{ collect($q->rubric)->map(fn ($r) => $r['text'].' ('.$r['points'].'đ)')->implode(' · ') }}
                                        @else
                                            Đáp án: <b>{{ \Illuminate\Support\Str::limit($q->answerText(), 90) }}</b>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex flex-wrap justify-end items-center gap-2 text-sm shrink-0">
                                    <form method="POST" action="/admin/questions/{{ $q->id }}/toggle">@csrf
                                        @if ($q->enabled)
                                            <button class="border border-slate-300 bg-white hover:bg-slate-100 rounded-lg px-3 py-1.5" title="Tạm ẩn câu này khi chơi">🚫 Tắt</button>
                                        @else
                                            <button class="border border-green-300 bg-green-50 text-green-700 hover:bg-green-100 rounded-lg px-3 py-1.5 font-semibold" title="Dùng lại câu này khi chơi">✔ Bật</button>
                                        @endif
                                    </form>
                                    <a href="/admin/questions/{{ $q->id }}/edit" class="bg-blue-600 hover:bg-blue-700 text-white rounded-lg px-3 py-1.5 font-semibold">✏ Sửa</a>
                                    <form method="POST" action="/admin/questions/{{ $q->id }}/duplicate">@csrf
                                        <button class="border border-slate-300 bg-white hover:bg-slate-100 rounded-lg px-3 py-1.5" title="Tạo bản sao để soạn câu tương tự">⧉ Nhân bản</button>
                                    </form>
                                    {{-- Nút xóa tách xa ra một chút để tránh bấm nhầm --}}
                                    <form method="POST" action="/admin/questions/{{ $q->id }}" class="ml-2" onsubmit="return confirm('Xóa câu hỏi này?\n(Hệ thống sẽ tự sao lưu trước khi xóa)')">
                                        @csrf @method('DELETE')
                                        <button class="border border-red-300 text-red-600 hover:bg-red-50 rounded-lg px-3 py-1.5" title="Xóa câu hỏi">🗑 Xóa</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="p-4 text-slate-400">Chưa có câu hỏi.</p>
                        @endforelse
                    </div>
                    <div class="p-3 border-t">
                        <a href="/admin/questions/create?round_id={{ $round->id }}" class="inline-block text-green-700 font-semibold">+ Thêm câu hỏi vào vòng này</a>
                    </div>
                </div>
            @endforeach

            {{-- Thêm vòng mới --}}
            <form method="POST" action="/admin/rounds" class="bg-white rounded-2xl shadow p-4 space-y-2">
                @csrf
                <h2 class="font-bold">+ Thêm vòng mới</h2>
                <div class="flex gap-2">
                    <input name="position" type="number" value="{{ $rounds->count() + 1 }}" class="w-20 border rounded-lg px-3 py-2" title="Thứ tự">
                    <input name="title" placeholder="Tên vòng" class="flex-1 border rounded-lg px-3 py-2" required>
                </div>
                <textarea name="description" rows="2" class="w-full border rounded-lg px-3 py-2" placeholder="Luật chơi"></textarea>
                <button class="bg-slate-800 text-white rounded-lg px-4 py-2">Thêm vòng</button>
            </form>
        </div>

        {{-- ===== Các đội ===== --}}
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow p-4">
                <h2 class="text-xl font-bold mb-3">👥 Các đội</h2>
                <div class="space-y-2">
                    @foreach ($teams as $team)
                        <div class="flex gap-2 items-center">
                            <form method="POST" action="/admin/teams/{{ $team->id }}" class="flex gap-2 flex-1">
                                @csrf @method('PUT')
                                <input type="color" name="color" value="{{ $team->color }}" class="w-10 h-10 rounded">
                                <input name="name" value="{{ $team->name }}" class="flex-1 min-w-0 border rounded-lg px-3">
                                <button class="text-blue-600 text-sm">Lưu</button>
                            </form>
                            <form method="POST" action="/admin/teams/{{ $team->id }}" onsubmit="return confirm('Xóa đội {{ $team->name }}?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 text-sm">Xóa</button>
                            </form>
                        </div>
                    @endforeach
                </div>
                <form method="POST" action="/admin/teams" class="flex gap-2 mt-4 pt-4 border-t">
                    @csrf
                    <input type="color" name="color" value="#8b5cf6" class="w-10 h-10 rounded">
                    <input name="name" placeholder="Tên đội mới" class="flex-1 min-w-0 border rounded-lg px-3" required>
                    <button class="bg-green-600 text-white rounded-lg px-3">Thêm</button>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow p-4 text-sm text-slate-600 space-y-1">
                <h2 class="font-bold text-base text-slate-800 mb-2">Chú thích</h2>
                <div>▲▼ đổi thứ tự câu trong vòng</div>
                <div><b>Tắt</b>: tạm ẩn câu khi chơi (câu tắt hiện mờ, bấm <b>Bật</b> để dùng lại)</div>
                <div><b>Nhân bản</b>: tạo bản sao để soạn câu tương tự</div>
                <div>Xóa câu / vòng / đội đều được <b>tự sao lưu</b> trước.</div>
            </div>
        </div>
    </div>
</div>
@endsection
