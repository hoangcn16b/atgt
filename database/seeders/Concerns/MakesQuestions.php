<?php

namespace Database\Seeders\Concerns;

use App\Models\Question;
use App\Models\Round;

/**
 * Hàm tạo nhanh câu hỏi, dùng chung cho các seeder câu hỏi.
 */
trait MakesQuestions
{
    /**
     * Tạo một câu hỏi.
     * - Câu xếp thứ tự: truyền 'answer_order' theo ĐÚNG thứ tự, tự xáo trộn để hiển thị.
     * - Câu tự luận có 'rubric': điểm tối đa = tổng điểm các tiêu chí.
     */
    protected function q(Round $round, string $type, string $content, array $data): Question
    {
        if (isset($data['answer_order'])) {
            $correct = $data['answer_order'];
            $shuffled = $correct;
            do {
                shuffle($shuffled);
            } while ($shuffled === $correct);

            $data['options'] = $shuffled;
            $data['answer'] = implode(',', array_map(fn ($item) => array_search($item, $shuffled) + 1, $correct));
            unset($data['answer_order']);
        }

        if (! empty($data['rubric'])) {
            $data['points'] = array_sum(array_column($data['rubric'], 'points'));
        }

        $question = Question::create(array_merge([
            'round_id' => $round->id,
            'position' => $round->questions()->count() + 1,
            'enabled' => true,
            'type' => $type,
            'content' => $content,
            'points' => 1,
            'time_limit' => 20,
        ], $data));

        return $question;
    }

    /**
     * Dời câu hỏi lên đứng ngay TRƯỚC câu ngôi sao ⭐ của vòng (câu ⭐ luôn là câu chốt).
     * Vòng không có câu ⭐ thì giữ nguyên ở cuối.
     */
    protected function moveBeforeStar(Round $round, Question $question): void
    {
        $this->moveBefore($round, $question, '⭐%');
    }

    /**
     * Dời câu hỏi lên đứng ngay TRƯỚC câu đầu tiên có nội dung khớp mẫu $contentLike
     * (ví dụ '⭐%' = câu ngôi sao, 'TỰ LUẬN%' = câu tự luận). Không tìm thấy thì giữ ở cuối.
     */
    protected function moveBefore(Round $round, Question $question, string $contentLike): void
    {
        $target = $round->questions()->where('content', 'like', $contentLike)->whereKeyNot($question->id)->first();
        if (! $target) {
            return;
        }

        $list = $round->questions()->get()->reject(fn ($q) => $q->id === $question->id)->values();
        $list->splice($list->search(fn ($q) => $q->id === $target->id), 0, [$question]);

        foreach ($list as $i => $q) {
            $q->update(['position' => $i + 1]);
        }
    }
}
