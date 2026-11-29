<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameState extends Model
{
    protected $fillable = ['phase', 'round_id', 'question_id', 'question_started_at', 'version'];

    protected $casts = [
        'question_started_at' => 'datetime',
    ];

    /** Lấy trạng thái game hiện tại (luôn chỉ có 1 dòng). */
    public static function current(): self
    {
        return self::firstOrCreate(['id' => 1], ['phase' => 'lobby']);
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /** Số giây còn lại của câu hỏi hiện tại. */
    public function remainingSeconds(): int
    {
        if ($this->phase !== 'question' || ! $this->question || ! $this->question_started_at) {
            return 0;
        }

        $elapsed = $this->question_started_at->diffInSeconds(now());

        return max(0, (int) ceil($this->question->time_limit - $elapsed));
    }

    /** Lưu thay đổi và báo cho các màn hình biết trạng thái đã đổi. */
    public function change(array $attributes): void
    {
        $this->fill($attributes);
        $this->version++;
        $this->save();
    }
}
