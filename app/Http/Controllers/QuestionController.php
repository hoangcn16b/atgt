<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Round;
use App\Support\Backup;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Thêm / sửa / xóa / bật tắt / sắp xếp câu hỏi.
 */
class QuestionController extends Controller
{
    public function create(Request $request)
    {
        $roundId = $request->query('round_id') ?? Round::orderBy('position')->value('id');

        $question = new Question([
            'round_id' => $roundId,
            'type' => 'choice',
            'points' => 1,
            'time_limit' => 20,
            'enabled' => true,
            'position' => Question::where('round_id', $roundId)->max('position') + 1,
        ]);

        return $this->form($question);
    }

    public function store(Request $request)
    {
        Question::create($this->validated($request));

        return redirect('/admin')->with('success', 'Đã thêm câu hỏi');
    }

    public function edit(Question $question)
    {
        return $this->form($question);
    }

    public function update(Request $request, Question $question)
    {
        $question->update($this->validated($request, $question));

        return redirect('/admin')->with('success', 'Đã lưu câu hỏi');
    }

    public function destroy(Question $question)
    {
        Backup::create('truoc-khi-xoa-cau-hoi', true);
        // Không xóa file ảnh trong public/uploads để còn khôi phục được từ bản sao lưu
        $question->delete();

        return back()->with('success', 'Đã xóa câu hỏi (đã tự sao lưu trước khi xóa, có thể khôi phục ở trang Sao lưu)');
    }

    /** Bật / tắt câu hỏi (câu tắt không xuất hiện khi chơi). */
    public function toggle(Question $question)
    {
        $question->update(['enabled' => ! $question->enabled]);

        return back()->with('success', $question->enabled ? 'Đã bật câu hỏi' : 'Đã tắt câu hỏi (không xuất hiện khi chơi)');
    }

    /** Đưa câu hỏi lên / xuống 1 bậc trong vòng. */
    public function move(Request $request, Question $question)
    {
        $direction = $request->input('direction') === 'up' ? -1 : 1;

        // Đánh lại số thứ tự 1, 2, 3... rồi đổi chỗ với câu bên cạnh
        $list = $question->round->questions()->get()->values();
        $index = $list->search(fn ($q) => $q->id === $question->id);
        $target = $index + $direction;

        if ($target >= 0 && $target < $list->count()) {
            $items = $list->all();
            [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
            foreach ($items as $i => $q) {
                $q->update(['position' => $i + 1]);
            }
        }

        return back();
    }

    /** Nhân bản câu hỏi (để soạn câu tương tự cho nhanh). */
    public function duplicate(Question $question)
    {
        $copy = $question->replicate();
        $copy->content = $question->content.' (bản sao)';
        $copy->position = $question->position + 1;
        $copy->save();

        return redirect('/admin/questions/'.$copy->id.'/edit')->with('success', 'Đã nhân bản, hãy sửa nội dung câu mới');
    }

    private function form(Question $question)
    {
        // Dữ liệu ban đầu cho form (ưu tiên dữ liệu vừa nhập nếu bị lỗi kiểm tra)
        $options = $question->options ?? [];
        $correct = $question->type === 'choice' ? max(0, ord(strtoupper((string) $question->answer)) - 65) : 0;

        // Câu xếp thứ tự: hiển thị các mục theo đúng thứ tự (đáp án)
        $orderItems = $question->type === 'order' && $question->answer
            ? collect(explode(',', $question->answer))->map(fn ($i) => $options[(int) $i - 1] ?? '')->all()
            : [];

        $initial = [
            'type' => old('type', $question->type),
            'options' => old('options', $question->type === 'choice' ? $options : ['', '', '', '']),
            'correct' => (int) old('correct', $correct),
            'orderItems' => old('order_items', $orderItems ?: ['', '', '']),
            'rubric' => old('rubric_text')
                ? collect(old('rubric_text'))->map(fn ($t, $i) => ['text' => $t, 'points' => old('rubric_points')[$i] ?? 1])->all()
                : ($question->rubric ?: [['text' => '', 'points' => 1]]),
        ];

        return view('admin.question-form', [
            'question' => $question,
            'rounds' => Round::orderBy('position')->get(),
            'initial' => $initial,
        ]);
    }

    /**
     * Kiểm tra dữ liệu form và chuyển thành dữ liệu lưu vào database.
     */
    private function validated(Request $request, ?Question $question = null): array
    {
        $data = $request->validate([
            'round_id' => 'required|exists:rounds,id',
            'position' => 'required|integer|min:1',
            'type' => 'required|in:'.implode(',', array_keys(Question::TYPES)),
            'content' => 'required|string',
            'image' => 'nullable|image|max:20480',
            'options' => 'nullable|array',
            'options.*' => 'nullable|string|max:500',
            'correct' => 'nullable|integer|min:0',
            'answer_truefalse' => 'nullable|in:true,false',
            'order_items' => 'nullable|array',
            'order_items.*' => 'nullable|string|max:500',
            'answer_essay' => 'nullable|string',
            'rubric_text' => 'nullable|array',
            'rubric_text.*' => 'nullable|string|max:500',
            'rubric_points' => 'nullable|array',
            'rubric_points.*' => 'nullable|integer|min:0|max:100',
            'explanation' => 'nullable|string',
            'points' => 'required|integer|min:0|max:100',
            'time_limit' => 'required|integer|min:5|max:600',
        ], [], [
            'content' => 'nội dung câu hỏi',
            'time_limit' => 'thời gian',
            'points' => 'điểm',
        ]);

        $result = [
            'round_id' => $data['round_id'],
            'position' => $data['position'],
            'enabled' => $request->boolean('enabled'),
            'type' => $data['type'],
            'content' => $data['content'],
            'blur_reveal' => $request->boolean('blur_reveal'),
            'explanation' => $data['explanation'] ?? null,
            'points' => $data['points'],
            'time_limit' => $data['time_limit'],
            'options' => null,
            'answer' => null,
            'rubric' => null,
        ];

        switch ($data['type']) {
            case 'choice':
                // Bỏ các ô trống nhưng vẫn giữ đúng vị trí đáp án đã chọn
                $correctText = $data['options'][$data['correct'] ?? 0] ?? null;
                $options = array_values(array_filter(array_map('trim', $data['options'] ?? []), 'strlen'));
                if (count($options) < 2) {
                    throw ValidationException::withMessages(['options' => 'Cần ít nhất 2 lựa chọn']);
                }
                if (count($options) > 6) {
                    throw ValidationException::withMessages(['options' => 'Tối đa 6 lựa chọn']);
                }
                $correctIndex = array_search(trim((string) $correctText), $options, true);
                if ($correctIndex === false) {
                    throw ValidationException::withMessages(['correct' => 'Hãy chọn đáp án đúng (ô đáp án đúng không được để trống)']);
                }
                $result['options'] = $options;
                $result['answer'] = chr(65 + $correctIndex);
                break;

            case 'truefalse':
                $result['answer'] = $data['answer_truefalse'] ?? 'true';
                break;

            case 'order':
                $items = collect($data['order_items'] ?? [])->map(fn ($l) => trim((string) $l))->filter()->values();
                if ($items->count() < 2) {
                    throw ValidationException::withMessages(['order_items' => 'Cần ít nhất 2 mục để xếp']);
                }
                if ($items->unique()->count() !== $items->count()) {
                    throw ValidationException::withMessages(['order_items' => 'Các mục không được trùng nhau']);
                }
                // Người soạn nhập theo ĐÚNG thứ tự -> xáo trộn để hiển thị, lưu lại đáp án
                $shuffled = $items->shuffle()->values();
                if ($shuffled->all() === $items->all()) {
                    $shuffled = $items->reverse()->values();
                }
                $result['options'] = $shuffled->all();
                $result['answer'] = $items->map(fn ($l) => $shuffled->search($l) + 1)->implode(',');
                break;

            case 'essay':
                $result['answer'] = $data['answer_essay'] ?? null;
                // Tiêu chí chấm: bỏ dòng trống. Có tiêu chí thì điểm tối đa = tổng điểm tiêu chí
                $rubric = [];
                foreach ($data['rubric_text'] ?? [] as $i => $text) {
                    if (trim((string) $text) !== '') {
                        $rubric[] = ['text' => trim($text), 'points' => (int) ($data['rubric_points'][$i] ?? 0)];
                    }
                }
                if ($rubric) {
                    $result['rubric'] = $rubric;
                    $result['points'] = array_sum(array_column($rubric, 'points'));
                }
                break;
        }

        // Ảnh (file cũ được giữ lại trong public/uploads để còn khôi phục được)
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $name = now()->format('Ymd_His').'_'.Str::random(6).'.'.strtolower($file->getClientOriginalExtension());
            $file->move(public_path('uploads'), $name);
            $result['image'] = 'uploads/'.$name;
        } elseif ($request->boolean('remove_image')) {
            $result['image'] = null;
        }

        return $result;
    }
}
