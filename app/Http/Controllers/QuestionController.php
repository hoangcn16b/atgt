<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Round;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Thêm / sửa / xóa câu hỏi.
 */
class QuestionController extends Controller
{
    public function create(Request $request)
    {
        $question = new Question([
            'round_id' => $request->query('round_id'),
            'type' => 'choice',
            'points' => 1,
            'time_limit' => 20,
            'position' => Question::where('round_id', $request->query('round_id'))->max('position') + 1,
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
        $this->deleteImage($question->image);
        $question->delete();

        return back()->with('success', 'Đã xóa câu hỏi');
    }

    private function form(Question $question)
    {
        // Câu xếp thứ tự: hiển thị các mục theo đúng thứ tự (đáp án) để dễ sửa
        $optionsText = implode("\n", $question->options ?? []);
        if ($question->type === 'order' && $question->answer) {
            $optionsText = collect(explode(',', $question->answer))
                ->map(fn ($i) => $question->options[(int) $i - 1] ?? '')
                ->implode("\n");
        }

        return view('admin.question-form', [
            'question' => $question,
            'rounds' => Round::orderBy('position')->get(),
            'optionsText' => $optionsText,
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
            'options_text' => 'nullable|string',
            'answer_choice' => 'nullable|string',
            'answer_truefalse' => 'nullable|in:true,false',
            'answer_essay' => 'nullable|string',
            'explanation' => 'nullable|string',
            'points' => 'required|integer|min:0|max:100',
            'time_limit' => 'required|integer|min:5|max:600',
        ]);

        // Mỗi dòng là một lựa chọn
        $lines = collect(preg_split('/\r\n|\r|\n/', (string) ($data['options_text'] ?? '')))
            ->map(fn ($l) => trim($l))
            ->filter()
            ->values();

        $result = [
            'round_id' => $data['round_id'],
            'position' => $data['position'],
            'type' => $data['type'],
            'content' => $data['content'],
            'blur_reveal' => $request->boolean('blur_reveal'),
            'explanation' => $data['explanation'] ?? null,
            'points' => $data['points'],
            'time_limit' => $data['time_limit'],
            'options' => null,
            'answer' => null,
        ];

        switch ($data['type']) {
            case 'choice':
                if ($lines->count() < 2) {
                    back()->withInput()->withErrors(['options_text' => 'Cần ít nhất 2 lựa chọn'])->throwResponse();
                }
                $result['options'] = $lines->take(6)->all();
                $result['answer'] = strtoupper($data['answer_choice'] ?? 'A');
                break;

            case 'truefalse':
                $result['answer'] = $data['answer_truefalse'] ?? 'true';
                break;

            case 'order':
                if ($lines->count() < 2) {
                    back()->withInput()->withErrors(['options_text' => 'Cần ít nhất 2 mục để xếp'])->throwResponse();
                }
                // Người soạn nhập theo ĐÚNG thứ tự -> xáo trộn để hiển thị, lưu lại đáp án
                $shuffled = $lines->shuffle()->values();
                // Tránh trường hợp xáo xong lại trùng đúng thứ tự
                if ($shuffled->all() === $lines->all()) {
                    $shuffled = $lines->reverse()->values();
                }
                $result['options'] = $shuffled->all();
                $result['answer'] = $lines->map(fn ($l) => $shuffled->search($l) + 1)->implode(',');
                break;

            case 'essay':
                $result['answer'] = $data['answer_essay'] ?? null;
                break;
        }

        // Ảnh
        if ($request->hasFile('image')) {
            $this->deleteImage($question?->image);
            $file = $request->file('image');
            $name = Str::random(12).'.'.$file->getClientOriginalExtension();
            $file->move(public_path('uploads'), $name);
            $result['image'] = 'uploads/'.$name;
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($question?->image);
            $result['image'] = null;
        }

        return $result;
    }

    private function deleteImage(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/') && file_exists(public_path($path))) {
            @unlink(public_path($path));
        }
    }
}
