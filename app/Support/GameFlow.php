<?php

namespace App\Support;

use App\Models\GameState;
use App\Models\Question;
use App\Models\Round;
use App\Models\Snapshot;
use App\Models\Team;

/**
 * Điều khiển tiến trình game và tạo dữ liệu gửi cho các màn hình.
 *
 * Game là một danh sách "bước" nối tiếp nhau:
 *   lobby → [giới thiệu vòng → (câu hỏi → đáp án) x N → bảng điểm] x số vòng → kết thúc
 * MC bấm "Tiếp" / "Lùi" để đi qua từng bước.
 */
class GameFlow
{
    /** Danh sách tất cả các bước của game theo thứ tự. */
    public static function steps(): array
    {
        $steps = [['phase' => 'lobby', 'round_id' => null, 'question_id' => null]];

        $rounds = Round::with('activeQuestions')->orderBy('position')->orderBy('id')->get();

        foreach ($rounds as $round) {
            $steps[] = ['phase' => 'round_intro', 'round_id' => $round->id, 'question_id' => null];

            foreach ($round->activeQuestions as $question) {
                $steps[] = ['phase' => 'question', 'round_id' => $round->id, 'question_id' => $question->id];
                $steps[] = ['phase' => 'reveal', 'round_id' => $round->id, 'question_id' => $question->id];
            }

            $steps[] = ['phase' => 'scoreboard', 'round_id' => $round->id, 'question_id' => null];
        }

        $steps[] = ['phase' => 'end', 'round_id' => null, 'question_id' => null];

        return $steps;
    }

    /** Vị trí của bước hiện tại trong danh sách. */
    public static function currentIndex(GameState $state, array $steps): int
    {
        foreach ($steps as $i => $step) {
            if ($step['phase'] === $state->phase
                && $step['round_id'] == $state->round_id
                && $step['question_id'] == $state->question_id) {
                return $i;
            }
        }

        return 0;
    }

    /** Chuyển tới bước thứ $index. */
    public static function goTo(int $index): void
    {
        $steps = self::steps();
        $index = max(0, min($index, count($steps) - 1));
        $step = $steps[$index];

        $state = GameState::current();
        $isNewQuestion = $step['phase'] === 'question'
            && ! ($state->phase === 'question' && $state->question_id == $step['question_id']);

        $state->change([
            'phase' => $step['phase'],
            'round_id' => $step['round_id'],
            'question_id' => $step['question_id'],
            // Bắt đầu đếm giờ khi vào câu hỏi mới
            'question_started_at' => $isNewQuestion ? now() : $state->question_started_at,
        ]);
    }

    public static function move(int $delta): void
    {
        $state = GameState::current();
        self::goTo(self::currentIndex($state, self::steps()) + $delta);
    }

    /**
     * Dữ liệu trạng thái game gửi cho màn hình.
     * $role: 'screen' | 'play' | 'host'
     */
    public static function payload(string $role, ?int $teamId = null): array
    {
        $state = GameState::current()->load('round', 'question.round');
        $question = $state->question;
        $round = $state->round;
        $phase = $state->phase;

        $teams = Team::orderBy('id')->get();
        $answers = $question ? $question->answers()->get()->keyBy('team_id') : collect();

        // Khi đang hỏi: chưa cộng điểm câu hiện tại (MC thì vẫn thấy đủ)
        $hideQuestionId = ($phase === 'question' && $role !== 'host') ? $question?->id : null;

        $data = [
            // Mã tải lại: MC bấm "Tải lại mọi màn hình" thì mã đổi, điện thoại & màn chiếu tự tải lại
            'reload' => $role === 'host' ? null : GameState::reloadToken(),
            'version' => $state->version,
            'phase' => $phase,
            'remaining' => $state->remainingSeconds(),
            'round' => $round ? [
                'title' => $round->title,
                'description' => $round->description,
            ] : null,
            'question' => null,
            'reveal' => null,
            'teams' => $teams->map(fn (Team $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'color' => $t->color,
                'score' => $t->totalScore($hideQuestionId),
                'bonus' => $t->bonus,
                'device' => $t->deviceStatus(),   // none | online | offline
                'answered' => $answers->has($t->id),
            ])->values(),
        ];

        if ($question && in_array($phase, ['question', 'reveal'])) {
            $siblings = $question->round->activeQuestions->pluck('id')->values();

            $data['question'] = [
                'id' => $question->id,
                'type' => $question->type,
                'type_label' => $question->typeLabel(),
                'content' => $question->content,
                'image' => $question->image ? asset($question->image) : null,
                'blur_reveal' => $question->blur_reveal,
                'options' => $question->options ?? [],
                'points' => $question->points,
                'time_limit' => $question->time_limit,
                'number' => $siblings->search($question->id) + 1,
                'total' => $siblings->count(),
            ];
        }

        if ($question && $phase === 'reveal') {
            $data['reveal'] = [
                'answer' => $question->answerText(),
                'answer_raw' => $question->answer,
                'explanation' => $question->explanation,
                'results' => $teams->map(fn (Team $t) => [
                    'team_id' => $t->id,
                    'points' => $answers->get($t->id)?->points_awarded,
                    'answered' => $answers->has($t->id),
                ])->values(),
            ];
        }

        // Điện thoại: gửi kèm câu trả lời của chính đội mình
        if ($role === 'play' && $teamId && $question) {
            $mine = $answers->get($teamId);
            $data['my_answer'] = $mine ? [
                'content' => $mine->content,
                'points' => $phase === 'reveal' ? $mine->points_awarded : null,
            ] : null;
        }

        // MC: thấy hết đáp án, câu trả lời của các đội, danh sách bước
        if ($role === 'host') {
            $steps = self::steps();
            $data['step_index'] = self::currentIndex($state, $steps);
            $data['step_count'] = count($steps);
            $data['steps'] = self::stepLabels($steps);

            // Lịch sử để Hoàn tác / khôi phục
            $data['snapshots'] = Snapshot::orderByDesc('id')->limit(30)->get()->map(fn (Snapshot $s) => [
                'id' => $s->id,
                'label' => $s->label,
                'time' => $s->created_at->format('H:i:s'),
                'scores' => $s->scoresText(),
            ])->values();

            if ($question) {
                $data['host'] = [
                    'answer' => $question->answerText(),
                    'explanation' => $question->explanation,
                    'rubric' => $question->rubric ?? [],
                    'answers' => $teams->map(function (Team $t) use ($answers, $question) {
                        $a = $answers->get($t->id);

                        return [
                            'team_id' => $t->id,
                            'team_name' => $t->name,
                            'color' => $t->color,
                            'answer_id' => $a?->id,
                            'content' => $a ? $question->formatAnswer($a->content) : null,
                            'points' => $a?->points_awarded,
                            'rubric_checked' => $a?->rubric_checked ?? [],
                            'extra_points' => $a?->extra_points ?? 0,
                        ];
                    })->values(),
                ];
            }
        }

        return $data;
    }

    /** Tên bước hiện tại, ví dụ "❓ Câu 2: hỏi" (dùng để ghi lịch sử). */
    public static function currentLabel(): string
    {
        $steps = self::steps();
        $label = self::stepLabels($steps)[self::currentIndex(GameState::current(), $steps)] ?? '';

        return trim($label);
    }

    /** Tên dễ đọc của từng bước (cho menu "Nhảy tới" của MC). */
    private static function stepLabels(array $steps): array
    {
        $rounds = Round::pluck('title', 'id');
        $questions = Question::with('round.activeQuestions')->get()->keyBy('id');

        return array_map(function ($s) use ($rounds, $questions) {
            $q = $s['question_id'] ? $questions->get($s['question_id']) : null;
            $qNum = $q ? ' Câu '.($q->round->activeQuestions->pluck('id')->search($q->id) + 1) : '';

            return match ($s['phase']) {
                'lobby' => 'Phòng chờ',
                'round_intro' => '▶ '.($rounds[$s['round_id']] ?? ''),
                'question' => '   ❓'.$qNum.': hỏi',
                'reveal' => '   ✅'.$qNum.': đáp án',
                'scoreboard' => '   🏆 Bảng điểm',
                'end' => '🎉 Kết thúc',
                default => $s['phase'],
            };
        }, $steps);
    }
}
