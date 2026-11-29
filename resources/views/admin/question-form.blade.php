@extends('layout')

@section('title', $question->exists ? 'Sửa câu hỏi' : 'Thêm câu hỏi')

@section('content')
<div class="max-w-3xl mx-auto p-4">
    <a href="/admin" class="text-blue-600">← Quay lại danh sách</a>
    <h1 class="text-2xl font-black my-4">{{ $question->exists ? 'Sửa câu hỏi' : 'Thêm câu hỏi' }}</h1>

    @if (session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 mb-4">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-4">
            @foreach ($errors->all() as $e) <div>⚠ {{ $e }}</div> @endforeach
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data" id="qform"
        action="{{ $question->exists ? '/admin/questions/'.$question->id : '/admin/questions' }}"
        class="space-y-5">
        @csrf
        @if ($question->exists) @method('PUT') @endif

        {{-- ===== 1. Thông tin chung ===== --}}
        <section class="bg-white rounded-2xl shadow p-5 space-y-4">
            <h2 class="font-bold text-lg">① Thông tin chung</h2>
            <div class="grid sm:grid-cols-3 gap-4">
                <label class="block sm:col-span-2">
                    <span class="font-semibold">Thuộc vòng</span>
                    <select name="round_id" class="w-full border rounded-lg px-3 py-2 mt-1">
                        @foreach ($rounds as $r)
                            <option value="{{ $r->id }}" @selected(old('round_id', $question->round_id) == $r->id)>{{ $r->title }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="font-semibold">Thứ tự trong vòng</span>
                    <input type="number" name="position" min="1" value="{{ old('position', $question->position ?: 1) }}" class="w-full border rounded-lg px-3 py-2 mt-1">
                </label>
            </div>

            <label class="block">
                <span class="font-semibold">Nội dung câu hỏi</span>
                <textarea name="content" rows="3" class="w-full border rounded-lg px-3 py-2 mt-1" required
                    placeholder="Ví dụ: Biển báo này có ý nghĩa gì?">{{ old('content', $question->content) }}</textarea>
            </label>

            <div>
                <span class="font-semibold">Ảnh minh họa</span> <span class="text-sm text-slate-500">(biển báo, tình huống… không bắt buộc)</span>
                @if ($question->image)
                    <div class="flex items-center gap-4 mt-2">
                        <img src="{{ asset($question->image) }}" class="h-24 rounded border bg-white">
                        <label class="text-sm text-red-600"><input type="checkbox" name="remove_image" value="1"> Bỏ ảnh này</label>
                    </div>
                @endif
                <div class="flex flex-wrap items-center gap-3 mt-2">
                    {{-- Ô chọn file thật bị ẩn, bấm nút bên dưới để mở --}}
                    <input type="file" name="image" id="imageInput" accept="image/*" class="hidden">
                    <label for="imageInput" class="cursor-pointer inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg px-4 py-2 font-semibold">
                        🖼 {{ $question->image ? 'Đổi ảnh khác' : 'Chọn ảnh' }}
                    </label>
                    <span id="imageName" class="text-sm text-slate-500">Chưa chọn ảnh mới</span>
                    <button type="button" id="imageClear" class="hidden text-sm text-red-600 underline">Bỏ chọn</button>
                </div>
                <img id="imagePreview" class="hidden h-24 rounded border bg-white mt-2">
                <label class="flex items-center gap-2 mt-2 text-sm">
                    <input type="checkbox" name="blur_reveal" value="1" @checked(old('blur_reveal', $question->blur_reveal))>
                    Ảnh bị làm mờ, rõ dần theo thời gian (hợp với vòng đoán biển báo)
                </label>
            </div>

            <label class="flex items-center gap-2">
                <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $question->exists ? $question->enabled : true))>
                <span class="font-semibold">Dùng câu này khi chơi</span>
                <span class="text-sm text-slate-500">(bỏ tích = tạm ẩn, không cần xóa)</span>
            </label>
        </section>

        {{-- ===== 2. Dạng câu & đáp án ===== --}}
        <section class="bg-white rounded-2xl shadow p-5 space-y-4">
            <h2 class="font-bold text-lg">② Dạng câu hỏi & đáp án</h2>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2" id="typePicker">
                @php
                    $typeCards = [
                        'choice' => ['🔤', 'Trắc nghiệm', 'Chọn 1 trong A/B/C/D'],
                        'truefalse' => ['✅', 'Đúng / Sai', 'Chọn đúng hoặc sai'],
                        'order' => ['🔢', 'Xếp thứ tự', 'Sắp xếp các mục'],
                        'essay' => ['✍️', 'Tự luận', 'Đội tự gõ, MC chấm'],
                    ];
                @endphp
                @foreach ($typeCards as $key => [$icon, $label, $desc])
                    <label class="cursor-pointer">
                        <input type="radio" name="type" value="{{ $key }}" class="peer hidden" @checked($initial['type'] === $key)>
                        <div class="border-2 rounded-xl p-3 text-center peer-checked:border-blue-600 peer-checked:bg-blue-50 hover:bg-slate-50">
                            <div class="text-2xl">{{ $icon }}</div>
                            <div class="font-bold">{{ $label }}</div>
                            <div class="text-xs text-slate-500">{{ $desc }}</div>
                        </div>
                    </label>
                @endforeach
            </div>
            <p class="text-sm text-slate-500" id="gradingNote"></p>

            {{-- Trắc nghiệm --}}
            <div data-for="choice">
                <div class="font-semibold mb-2">Các lựa chọn <span class="text-sm font-normal text-slate-500">(tích ● vào đáp án đúng, 2–6 lựa chọn)</span></div>
                <div id="choiceRows" class="space-y-2"></div>
                <button type="button" onclick="addChoice()" class="mt-2 text-blue-600 text-sm">+ Thêm lựa chọn</button>
            </div>

            {{-- Đúng / Sai --}}
            <div data-for="truefalse">
                <div class="font-semibold mb-2">Đáp án đúng là</div>
                <div class="flex gap-3">
                    <label class="flex-1"><input type="radio" name="answer_truefalse" value="true" class="peer hidden" @checked(old('answer_truefalse', $question->answer) !== 'false')>
                        <div class="border-2 rounded-xl p-3 text-center font-bold peer-checked:border-green-600 peer-checked:bg-green-50">✅ ĐÚNG</div></label>
                    <label class="flex-1"><input type="radio" name="answer_truefalse" value="false" class="peer hidden" @checked(old('answer_truefalse', $question->answer) === 'false')>
                        <div class="border-2 rounded-xl p-3 text-center font-bold peer-checked:border-red-600 peer-checked:bg-red-50">❌ SAI</div></label>
                </div>
            </div>

            {{-- Xếp thứ tự --}}
            <div data-for="order">
                <div class="font-semibold mb-2">Các mục, nhập theo <u>ĐÚNG THỨ TỰ</u> <span class="text-sm font-normal text-slate-500">(khi chơi máy sẽ tự xáo trộn)</span></div>
                <div id="orderRows" class="space-y-2"></div>
                <button type="button" onclick="addOrder()" class="mt-2 text-blue-600 text-sm">+ Thêm mục</button>
            </div>

            {{-- Tự luận --}}
            <div data-for="essay" class="space-y-4">
                <label class="block">
                    <span class="font-semibold">Đáp án mẫu</span>
                    <span class="text-sm text-slate-500">(hiện lên màn chiếu khi công bố)</span>
                    <textarea name="answer_essay" rows="2" class="w-full border rounded-lg px-3 py-2 mt-1">{{ old('answer_essay', $question->type === 'essay' ? $question->answer : '') }}</textarea>
                </label>
                <div>
                    <div class="font-semibold">Tiêu chí chấm điểm</div>
                    <p class="text-sm text-slate-500 mb-2">Khi chấm, MC chỉ cần tích các tiêu chí đội đạt được, điểm tự cộng. Điểm tối đa = tổng các tiêu chí.</p>
                    <div id="rubricRows" class="space-y-2"></div>
                    <div class="flex justify-between items-center mt-2">
                        <button type="button" onclick="addRubric()" class="text-blue-600 text-sm">+ Thêm tiêu chí</button>
                        <div class="text-sm">Điểm tối đa: <b id="rubricTotal" class="text-lg">0</b></div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== 3. Thời gian & điểm ===== --}}
        <section class="bg-white rounded-2xl shadow p-5 space-y-4">
            <h2 class="font-bold text-lg">③ Thời gian & điểm</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <span class="font-semibold">Thời gian trả lời (giây)</span>
                    <input type="number" name="time_limit" id="timeLimit" min="5" max="600" value="{{ old('time_limit', $question->time_limit) }}" class="w-full border rounded-lg px-3 py-2 mt-1">
                    <div class="flex flex-wrap gap-1 mt-2">
                        @foreach ([10, 15, 20, 30, 45, 60, 90] as $s)
                            <button type="button" onclick="document.getElementById('timeLimit').value={{ $s }}" class="text-xs bg-slate-100 hover:bg-slate-200 rounded px-2 py-1">{{ $s }}s</button>
                        @endforeach
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Gợi ý: biển báo 15s, đúng/sai 15s, xếp thứ tự 45s, tự luận 45–60s.</p>
                </div>
                <div id="pointsBox">
                    <span class="font-semibold">Điểm khi trả lời đúng</span>
                    <input type="number" name="points" id="points" min="0" max="100" value="{{ old('points', $question->points) }}" class="w-full border rounded-lg px-3 py-2 mt-1">
                    <p class="text-xs text-slate-500 mt-1" id="pointsNote"></p>
                </div>
            </div>

            <label class="block">
                <span class="font-semibold">Giải thích</span>
                <span class="text-sm text-slate-500">(hiện sau khi công bố đáp án: luật, mức phạt… không bắt buộc)</span>
                <textarea name="explanation" rows="3" class="w-full border rounded-lg px-3 py-2 mt-1">{{ old('explanation', $question->explanation) }}</textarea>
            </label>
        </section>

        <div class="flex gap-3 sticky bottom-0 bg-slate-100 py-3">
            <button class="bg-blue-600 text-white rounded-lg px-6 py-3 font-bold">💾 Lưu câu hỏi</button>
            <a href="/admin" class="bg-white border rounded-lg px-6 py-3">Hủy</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const INITIAL = @json($initial);
    const form = document.getElementById('qform');
    const currentType = () => form.querySelector('input[name=type]:checked')?.value;

    // ===== Hiện các ô theo dạng câu hỏi =====
    const NOTES = {
        choice: '🤖 Máy tự chấm: chọn đúng được trọn điểm.',
        truefalse: '🤖 Máy tự chấm: chọn đúng được trọn điểm.',
        order: '🤖 Máy tự chấm: xếp đúng toàn bộ thứ tự mới được điểm.',
        essay: '👤 MC chấm: tích các tiêu chí đội đạt được trên trang MC.',
    };
    function toggleFields() {
        const type = currentType();
        document.querySelectorAll('[data-for]').forEach(el => {
            const show = el.dataset.for.split(' ').includes(type);
            el.classList.toggle('hidden', !show);
            // Ô bị ẩn thì không gửi lên server
            el.querySelectorAll('input, textarea, select').forEach(i => i.disabled = !show);
        });
        document.getElementById('gradingNote').textContent = NOTES[type];
        updateRubricTotal();
    }
    form.querySelectorAll('input[name=type]').forEach(r => r.addEventListener('change', toggleFields));

    // ===== Trắc nghiệm: mỗi lựa chọn 1 dòng =====
    const LET = ['A', 'B', 'C', 'D', 'E', 'F'];
    function addChoice(text = '', checked = false) {
        const rows = document.getElementById('choiceRows');
        if (rows.children.length >= 6) return alert('Tối đa 6 lựa chọn');
        const row = document.createElement('div');
        row.className = 'flex items-center gap-2';
        row.innerHTML = `
            <input type="radio" name="correct" class="w-5 h-5 accent-green-600" title="Đáp án đúng">
            <span class="letter font-black w-6 text-center"></span>
            <input name="options[]" class="flex-1 border rounded-lg px-3 py-2" placeholder="Nội dung lựa chọn">
            <button type="button" class="text-red-500 px-2" title="Xóa">✕</button>`;
        row.querySelector('input[name="options[]"]').value = text;
        row.querySelector('input[type=radio]').checked = checked;
        row.querySelector('button').onclick = () => { row.remove(); renumberChoices(); };
        rows.appendChild(row);
        renumberChoices();
    }
    function renumberChoices() {
        [...document.getElementById('choiceRows').children].forEach((row, i) => {
            row.querySelector('.letter').textContent = LET[i];
            row.querySelector('input[type=radio]').value = i;
        });
    }

    // ===== Xếp thứ tự =====
    function addOrder(text = '') {
        const rows = document.getElementById('orderRows');
        const row = document.createElement('div');
        row.className = 'flex items-center gap-2';
        row.innerHTML = `
            <span class="num bg-yellow-400 rounded-full w-7 h-7 flex items-center justify-center font-black text-sm shrink-0"></span>
            <input name="order_items[]" class="flex-1 border rounded-lg px-3 py-2" placeholder="Ví dụ: 🚑 Xe cứu thương">
            <button type="button" class="up px-2" title="Lên">▲</button>
            <button type="button" class="down px-2" title="Xuống">▼</button>
            <button type="button" class="del text-red-500 px-2" title="Xóa">✕</button>`;
        row.querySelector('input').value = text;
        row.querySelector('.up').onclick = () => { row.previousElementSibling?.before(row); renumberOrder(); };
        row.querySelector('.down').onclick = () => { row.nextElementSibling?.after(row); renumberOrder(); };
        row.querySelector('.del').onclick = () => { row.remove(); renumberOrder(); };
        rows.appendChild(row);
        renumberOrder();
    }
    function renumberOrder() {
        [...document.getElementById('orderRows').children].forEach((row, i) => row.querySelector('.num').textContent = i + 1);
    }

    // ===== Tiêu chí chấm tự luận =====
    function addRubric(text = '', points = 1) {
        const row = document.createElement('div');
        row.className = 'flex items-center gap-2';
        row.innerHTML = `
            <span class="text-slate-400">☐</span>
            <input name="rubric_text[]" class="flex-1 border rounded-lg px-3 py-2" placeholder="Ví dụ: Nêu được phải dừng hẳn">
            <input name="rubric_points[]" type="number" min="0" max="100" class="w-20 border rounded-lg px-2 py-2 text-center">
            <span class="text-sm text-slate-500">điểm</span>
            <button type="button" class="text-red-500 px-2" title="Xóa">✕</button>`;
        row.querySelector('input[name="rubric_text[]"]').value = text;
        row.querySelector('input[name="rubric_points[]"]').value = points;
        row.querySelector('input[type=number]').oninput = updateRubricTotal;
        row.querySelector('input[name="rubric_text[]"]').oninput = updateRubricTotal;
        row.querySelector('button').onclick = () => { row.remove(); updateRubricTotal(); };
        document.getElementById('rubricRows').appendChild(row);
        updateRubricTotal();
    }
    function updateRubricTotal() {
        let total = 0, count = 0;
        document.querySelectorAll('#rubricRows > div').forEach(row => {
            if (row.querySelector('input[name="rubric_text[]"]').value.trim()) {
                total += parseInt(row.querySelector('input[type=number]').value) || 0;
                count++;
            }
        });
        document.getElementById('rubricTotal').textContent = total;

        // Câu tự luận có tiêu chí: điểm tối đa tự tính, khóa ô điểm
        const points = document.getElementById('points');
        const auto = currentType() === 'essay' && count > 0;
        points.readOnly = auto;
        points.classList.toggle('bg-slate-100', auto);
        if (auto) points.value = total;
        document.getElementById('pointsNote').textContent = auto
            ? 'Tự tính bằng tổng điểm các tiêu chí.'
            : (currentType() === 'essay' ? 'Không có tiêu chí: MC tự cho điểm từ 0 đến mức này.' : '');
    }

    // ===== Chọn ảnh: hiện tên file + xem trước =====
    const imageInput = document.getElementById('imageInput');
    const imagePreview = document.getElementById('imagePreview');
    imageInput.addEventListener('change', () => {
        const file = imageInput.files[0];
        document.getElementById('imageName').textContent = file ? '✔ ' + file.name : 'Chưa chọn ảnh mới';
        document.getElementById('imageClear').classList.toggle('hidden', !file);
        imagePreview.classList.toggle('hidden', !file);
        if (file) imagePreview.src = URL.createObjectURL(file);
    });
    document.getElementById('imageClear').addEventListener('click', () => {
        imageInput.value = '';
        imageInput.dispatchEvent(new Event('change'));
    });

    // ===== Nạp dữ liệu ban đầu =====
    (INITIAL.options.length ? INITIAL.options : ['', '', '', '']).forEach((t, i) => addChoice(t, i === INITIAL.correct));
    INITIAL.orderItems.forEach(t => addOrder(t));
    INITIAL.rubric.forEach(r => addRubric(r.text, r.points));
    toggleFields();
</script>
@endpush
