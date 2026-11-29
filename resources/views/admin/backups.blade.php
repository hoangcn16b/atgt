@extends('layout')

@section('title', 'Sao lưu & khôi phục')

@section('content')
<div class="max-w-4xl mx-auto p-4">
    <a href="/admin" class="text-blue-600">← Quay lại quản trị</a>
    <h1 class="text-2xl font-black my-4">💾 Sao lưu & khôi phục dữ liệu</h1>

    @if (session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-4">{{ session('success') }}</div>
    @endif

    <div class="grid sm:grid-cols-2 gap-4 mb-6">
        <form method="POST" action="/admin/backups" class="bg-white rounded-2xl shadow p-4">
            @csrf
            <h2 class="font-bold mb-1">Tạo bản sao lưu ngay</h2>
            <p class="text-sm text-slate-500 mb-3">Lưu toàn bộ câu hỏi, đội, câu trả lời, điểm và tiến trình hiện tại.</p>
            <div class="flex gap-2">
                <input name="note" placeholder="Ghi chú (vd: truoc-workshop)" class="flex-1 min-w-0 border rounded-lg px-3 py-2">
                <button class="bg-blue-600 text-white rounded-lg px-4 py-2 font-semibold">Sao lưu</button>
            </div>
        </form>
        <form method="POST" action="/admin/backups/export-sql" class="bg-white rounded-2xl shadow p-4">
            @csrf
            <h2 class="font-bold mb-1">Xuất ra file database/atgt.sql</h2>
            <p class="text-sm text-slate-500 mb-3">Dùng để commit lên git, mang sang máy khác (nạp lại bằng <code>php artisan db:import</code>).</p>
            <button class="bg-slate-800 text-white rounded-lg px-4 py-2 font-semibold">Xuất file .sql</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow">
        <div class="p-4 border-b">
            <h2 class="font-bold">Các bản sao lưu ({{ count($backups) }})</h2>
            <p class="text-sm text-slate-500">
                Hệ thống <b>tự sao lưu</b> trước khi: xóa câu hỏi / vòng / đội, chơi lại từ đầu, khôi phục.
                Khôi phục cũng tự sao lưu dữ liệu hiện tại trước, nên khôi phục nhầm vẫn quay lại được.
            </p>
        </div>
        <div class="divide-y">
            @forelse ($backups as $b)
                <div class="p-3 flex flex-wrap items-center gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="font-mono text-sm truncate">{{ $b['name'] }}</div>
                        <div class="text-xs text-slate-500">
                            {{ $b['time'] }} · {{ number_format($b['size'] / 1024, 0) }} KB
                            @if ($b['auto']) · <span class="text-amber-700">tự động</span> @endif
                        </div>
                    </div>
                    <form method="POST" action="/admin/backups/{{ $b['name'] }}/restore"
                        onsubmit="return confirm('Khôi phục dữ liệu về bản sao lưu lúc {{ $b['time'] }}?\nDữ liệu hiện tại sẽ được tự sao lưu trước.')">
                        @csrf
                        <button class="bg-amber-500 text-white rounded-lg px-3 py-1 text-sm font-semibold">↺ Khôi phục</button>
                    </form>
                    <a href="/admin/backups/{{ $b['name'] }}/download" class="text-blue-600 text-sm">Tải về</a>
                    <form method="POST" action="/admin/backups/{{ $b['name'] }}" onsubmit="return confirm('Xóa bản sao lưu này?')">
                        @csrf @method('DELETE')
                        <button class="text-red-600 text-sm">Xóa</button>
                    </form>
                </div>
            @empty
                <p class="p-4 text-slate-400">Chưa có bản sao lưu nào.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
