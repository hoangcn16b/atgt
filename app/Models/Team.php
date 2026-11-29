<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    // bonus = điểm MC cộng/trừ thêm bằng tay
    protected $fillable = ['name', 'color', 'bonus'];

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    /**
     * Tổng điểm của đội = điểm các câu đã chấm + điểm cộng/trừ tay.
     * $exceptQuestionId: bỏ qua câu đang hỏi để không lộ kết quả trước khi công bố.
     */
    public function totalScore(?int $exceptQuestionId = null): int
    {
        $query = $this->answers();

        if ($exceptQuestionId) {
            $query->where('question_id', '!=', $exceptQuestionId);
        }

        return $this->bonus + (int) $query->sum('points_awarded');
    }
}
