@extends('layout')

@section('title', $question->exists ? 'Sửa câu hỏi' : 'Thêm câu hỏi')

@section('content')
<div class="max-w-3xl mx-auto p-4">
    <a href="/admin" class="text-blue-600">← Quay lại</a>
    <h1 class="text-2xl font-black my-4">{{ $question->exists ? 'Sửa câu hỏi' : 'Thêm câu hỏi' }}</h1>

    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-4">
            @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data"
        action="{{ $question->exists ? '/admin/questions/'.$question->id : '/admin/questions' }}"
        class="bg-white rounded-2xl shadow p-6 space-y-5">
        @csrf
        @if ($question->exists) @method('PUT') @endif

        <div class="grid sm:grid-cols-3 gap-4">
            <label class="block sm:col-span-2">
                <span class="font-semibold">Vòng</span>
                <select name="round_id" class="w-full border rounded-lg px-3 py-2 mt-1">
                    @foreach ($rounds as $r)
                        <option value="{{ $r->id }}" @selected(old('round_id', $question->round_id) == $r->id)>{{ $r->title }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="font-semibold">Thứ tự trong vòng</span>
                <input type="number" name="position" value="{{ old('position', $question->position ?: 1) }}" class="w-full border rounded-lg px-3 py-2 mt-1">
            </label>
        </div>

        <label class="block">
            <span class="font-semibold">Dạng câu hỏi</span>
            <select name="type" id="type" class="w-full border rounded-lg px-3 py-2 mt-1">
                @foreach (\App\Models\Question::TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(old('type', $question->type) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label class="block">
            <span class="font-semibold">Nội dung câu hỏi</span>
            <textarea name="content" rows="3" class="w-full border rounded-lg px-3 py-2 mt-1" required>{{ old('content', $question->content) }}</textarea>
        </label>

        {{-- Ảnh --}}
        <div>
            <span class="font-semibold">Ảnh (biển báo, tình huống…) - không bắt buộc</span>
            @if ($question->image)
                <div class="flex items-center gap-4 mt-2">
                    <img src="{{ asset($question->image) }}" class="h-24 rounded border">
                    <label class="text-sm text-red-600"><input type="checkbox" name="remove_image" value="1"> Xóa ảnh</label>
                </div>
            @endif
            <input type="file" name="image" accept="image/*" class="block mt-2">
            <label class="flex items-center gap-2 mt-2 text-sm">
                <input type="checkbox" name="blur_reveal" value="1" @checked(old('blur_reveal', $question->blur_reveal))>
                Ảnh bị làm mờ, rõ dần theo thời gian (hợp với vòng đoán biển báo)
            </label>
        </div>

        {{-- Lựa chọn (trắc nghiệm / xếp thứ tự) --}}
        <div data-for="choice order">
            <span class="font-semibold" data-for="choice">Các lựa chọn (mỗi dòng 1 lựa chọn, tối đa 6)</span>
            <span class="font-semibold" data-for="order">Các mục cần xếp - nhập theo <u>ĐÚNG THỨ TỰ</u>, mỗi dòng 1 mục (máy sẽ tự xáo trộn khi hiển thị)</span>
            <textarea name="options_text" rows="5" class="w-full border rounded-lg px-3 py-2 mt-1 font-mono"
                placeholder="Dòng 1&#10;Dòng 2&#10;Dòng 3">{{ old('options_text', $optionsText) }}</textarea>
        </div>

        {{-- Đáp án --}}
        <label class="block" data-for="choice">
            <span class="font-semibold">Đáp án đúng</span>
            <select name="answer_choice" class="w-full border rounded-lg px-3 py-2 mt-1">
                @foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $l)
                    <option value="{{ $l }}" @selected(old('answer_choice', $question->type === 'choice' ? $question->answer : 'A') === $l)>{{ $l }} (dòng thứ {{ ord($l) - 64 }})</option>
                @endforeach
            </select>
        </label>

        <label class="block" data-for="truefalse">
            <span class="font-semibold">Đáp án đúng</span>
            <select name="answer_truefalse" class="w-full border rounded-lg px-3 py-2 mt-1">
                <option value="true" @selected(old('answer_truefalse', $question->answer) === 'true')>ĐÚNG</option>
                <option value="false" @selected(old('answer_truefalse', $question->answer) === 'false')>SAI</option>
            </select>
        </label>

        <label class="block" data-for="essay">
            <span class="font-semibold">Đáp án gợi ý / tiêu chí chấm (MC xem để chấm, hiện lên màn chiếu khi công bố)</span>
            <textarea name="answer_essay" rows="3" class="w-full border rounded-lg px-3 py-2 mt-1">{{ old('answer_essay', $question->type === 'essay' ? $question->answer : '') }}</textarea>
        </label>

        <label class="block">
            <span class="font-semibold">Giải thích (hiện sau khi công bố đáp án) - không bắt buộc</span>
            <textarea name="explanation" rows="3" class="w-full border rounded-lg px-3 py-2 mt-1">{{ old('explanation', $question->explanation) }}</textarea>
        </label>

        <div class="grid grid-cols-2 gap-4">
            <label class="block">
                <span class="font-semibold">Điểm tối đa</span>
                <input type="number" name="points" value="{{ old('points', $question->points) }}" class="w-full border rounded-lg px-3 py-2 mt-1">
            </label>
            <label class="block">
                <span class="font-semibold">Thời gian (giây)</span>
                <input type="number" name="time_limit" value="{{ old('time_limit', $question->time_limit) }}" class="w-full border rounded-lg px-3 py-2 mt-1">
            </label>
        </div>

        <button class="bg-blue-600 text-white rounded-lg px-6 py-3 font-bold">💾 Lưu câu hỏi</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
    // Chỉ hiện các ô liên quan đến dạng câu hỏi đang chọn
    const typeSelect = document.getElementById('type');
    function toggleFields() {
        document.querySelectorAll('[data-for]').forEach(el => {
            el.classList.toggle('hidden', !el.dataset.for.split(' ').includes(typeSelect.value));
        });
    }
    typeSelect.addEventListener('change', toggleFields);
    toggleFields();
</script>
@endpush
