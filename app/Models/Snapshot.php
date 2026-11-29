<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Ảnh chụp tiến trình game (bước hiện tại, câu trả lời, điểm).
 *
 * Trước mỗi thao tác của MC (chuyển bước, chấm điểm, cộng trừ điểm, chơi lại...)
 * hệ thống tự chụp lại. Khi bấm nhầm hoặc có sự cố, MC bấm "Hoàn tác"
 * hoặc chọn một thời điểm trong "Lịch sử" để quay lại.
 */
class Snapshot extends Model
{
    /** Giữ lại tối đa bao nhiêu ảnh chụp gần nhất */
    public const KEEP = 200;

    protected $fillable = ['label', 'data'];

    protected $casts = ['data' => 'array'];

    /** Chụp lại trạng thái hiện tại. */
    public static function take(string $label): self
    {
        $state = GameState::current();
        $teams = Team::orderBy('id')->get();

        $snapshot = self::create([
            'label' => $label,
            'data' => [
                'state' => [
                    'phase' => $state->phase,
                    'round_id' => $state->round_id,
                    'question_id' => $state->question_id,
                    'question_started_at' => $state->question_started_at?->toIso8601String(),
                ],
                'bonus' => $teams->pluck('bonus', 'id')->all(),
                'scores' => $teams->mapWithKeys(fn (Team $t) => [$t->name => $t->totalScore()])->all(),
                'answers' => Answer::all()->map(fn (Answer $a) => [
                    'question_id' => $a->question_id,
                    'team_id' => $a->team_id,
                    'content' => $a->content,
                    'rubric_checked' => $a->rubric_checked,
                    'extra_points' => $a->extra_points,
                    'points_awarded' => $a->points_awarded,
                    'created_at' => $a->created_at,
                    'updated_at' => $a->updated_at,
                ])->all(),
            ],
        ]);

        // Xóa bớt ảnh chụp cũ
        $oldest = self::orderByDesc('id')->skip(self::KEEP)->value('id');
        if ($oldest) {
            self::where('id', '<=', $oldest)->delete();
        }

        return $snapshot;
    }

    /** Khôi phục game về đúng thời điểm của ảnh chụp này. */
    public function restore(): void
    {
        $data = $this->data;

        DB::transaction(function () use ($data) {
            // Điểm cộng/trừ tay của các đội
            foreach ($data['bonus'] as $teamId => $bonus) {
                Team::whereKey($teamId)->update(['bonus' => $bonus]);
            }

            // Câu trả lời (bỏ qua câu hỏi/đội đã bị xóa)
            Answer::query()->delete();
            $questionIds = Question::pluck('id')->all();
            $teamIds = Team::pluck('id')->all();
            foreach ($data['answers'] as $a) {
                if (in_array($a['question_id'], $questionIds) && in_array($a['team_id'], $teamIds)) {
                    Answer::create($a);
                }
            }

            // Bước hiện tại + đồng hồ đúng như lúc chụp
            // (ảnh chụp cũ không lưu giờ thì đếm lại từ đầu; nếu đồng hồ đã hết, MC bấm +10s hoặc Đếm lại)
            $startedAt = $data['state']['question_started_at'] ?? null;
            GameState::current()->change([
                'phase' => $data['state']['phase'],
                'round_id' => $data['state']['round_id'],
                'question_id' => $data['state']['question_id'],
                'question_started_at' => $data['state']['phase'] === 'question'
                    ? ($startedAt ? \Illuminate\Support\Carbon::parse($startedAt) : now())
                    : null,
            ]);
        });
    }

    /** Tóm tắt điểm để hiển thị trong lịch sử, ví dụ "Đội A 3 · Đội B 1". */
    public function scoresText(): string
    {
        return collect($this->data['scores'] ?? [])
            ->map(fn ($score, $name) => "$name $score")
            ->implode(' · ');
    }
}
