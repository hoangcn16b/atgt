@extends('layout')

@section('title', 'Quản trị')

@section('content')
<div class="max-w-6xl mx-auto p-4">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-black">⚙ Quản lý câu hỏi & đội</h1>
        <a href="/host" class="bg-blue-600 text-white rounded-lg px-4 py-2 font-semibold">🎤 Về trang MC</a>
    </div>

    @if (session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-4">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-4">{{ $errors->first() }}</div>
    @endif

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- ===== Các vòng & câu hỏi ===== --}}
        <div class="lg:col-span-2 space-y-6">
            @foreach ($rounds as $round)
                <div class="bg-white rounded-2xl shadow">
                    <details class="p-4 border-b">
                        <summary class="cursor-pointer flex items-center justify-between">
                            <span class="text-xl font-bold">{{ $round->title }}</span>
                            <span class="text-sm text-blue-600">✏ Sửa vòng</span>
                        </summary>
                        <form method="POST" action="/admin/rounds/{{ $round->id }}" class="mt-3 space-y-2">
                            @csrf @method('PUT')
                            <div class="flex gap-2">
                                <input name="position" type="number" value="{{ $round->position }}" class="w-20 border rounded-lg px-3 py-2" title="Thứ tự">
                                <input name="title" value="{{ $round->title }}" class="flex-1 border rounded-lg px-3 py-2">
                            </div>
                            <textarea name="description" rows="3" class="w-full border rounded-lg px-3 py-2" placeholder="Luật chơi (hiện trên màn chiếu khi giới thiệu vòng)">{{ $round->description }}</textarea>
                            <div class="flex justify-between">
                                <button class="bg-blue-600 text-white rounded-lg px-4 py-2">Lưu vòng</button>
                            </div>
                        </form>
                        <form method="POST" action="/admin/rounds/{{ $round->id }}" class="mt-2 text-right"
                            onsubmit="return confirm('Xóa vòng này và TẤT CẢ câu hỏi trong vòng?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 text-sm underline">Xóa vòng</button>
                        </form>
                    </details>

                    <div class="divide-y">
                        @forelse ($round->questions as $i => $q)
                            <div class="p-4 flex gap-3 items-start">
                                <div class="text-slate-400 font-bold w-8">{{ $i + 1 }}.</div>
                                @if ($q->image)
                                    <img src="{{ asset($q->image) }}" class="w-14 h-14 object-contain rounded border bg-white">
                                @endif
                                <div class="flex-1 min-w-0">
                                    <div class="font-semibold">{{ $q->content }}</div>
                                    <div class="text-xs text-slate-500 mt-1">
                                        <span class="bg-slate-100 rounded px-2 py-0.5">{{ $q->typeLabel() }}</span>
                                        · {{ $q->points }} điểm · {{ $q->time_limit }}s
                                        · Đáp án: <b>{{ \Illuminate\Support\Str::limit($q->answerText(), 60) }}</b>
                                    </div>
                                </div>
                                <a href="/admin/questions/{{ $q->id }}/edit" class="text-blue-600 text-sm">Sửa</a>
                                <form method="POST" action="/admin/questions/{{ $q->id }}" onsubmit="return confirm('Xóa câu hỏi này?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 text-sm">Xóa</button>
                                </form>
                            </div>
                        @empty
                            <p class="p-4 text-slate-400">Chưa có câu hỏi.</p>
                        @endforelse
                    </div>
                    <div class="p-4 border-t">
                        <a href="/admin/questions/create?round_id={{ $round->id }}" class="inline-block bg-green-600 text-white rounded-lg px-4 py-2 font-semibold">+ Thêm câu hỏi</a>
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
        <div class="bg-white rounded-2xl shadow p-4 h-fit">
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
    </div>
</div>
@endsection
