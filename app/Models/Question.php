<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    // Các dạng câu hỏi
    public const TYPES = [
        'choice' => 'Trắc nghiệm A/B/C/D',
        'truefalse' => 'Đúng / Sai',
        'essay' => 'Tự luận (MC tự chấm)',
        'order' => 'Xếp thứ tự (ví dụ thứ tự xe được đi)',
    ];

    protected $fillable = [
        'round_id', 'position', 'type', 'content', 'image', 'blur_reveal',
        'options', 'answer', 'explanation', 'points', 'time_limit',
    ];

    protected $casts = [
        'options' => 'array',
        'blur_reveal' => 'boolean',
    ];

    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /**
     * Tự động chấm điểm một câu trả lời.
     * Trả về số điểm, hoặc null nếu là câu tự luận (MC tự chấm).
     */
    public function autoGrade(string $content): ?int
    {
        if ($this->type === 'essay') {
            return null;
        }

        return $this->normalize($content) === $this->normalize((string) $this->answer)
            ? $this->points
            : 0;
    }

    /**
     * Đáp án dạng dễ đọc để hiển thị khi công bố.
     */
    public function answerText(): string
    {
        $options = $this->options ?? [];

        return match ($this->type) {
            'choice' => $this->answer.'. '.($options[ord(strtoupper((string) $this->answer)) - 65] ?? ''),
            'truefalse' => $this->answer === 'true' ? 'ĐÚNG' : 'SAI',
            'order' => collect(explode(',', (string) $this->answer))
                ->map(fn ($i) => $options[(int) trim($i) - 1] ?? '?')
                ->implode('  →  '),
            default => (string) $this->answer,
        };
    }

    /**
     * Câu trả lời của đội dạng dễ đọc (dùng cho trang MC).
     */
    public function formatAnswer(string $content): string
    {
        $options = $this->options ?? [];

        return match ($this->type) {
            'truefalse' => $content === 'true' ? 'ĐÚNG' : 'SAI',
            'order' => collect(explode(',', $content))
                ->map(fn ($i) => $options[(int) trim($i) - 1] ?? '?')
                ->implode(' → '),
            default => $content,
        };
    }

    private function normalize(string $value): string
    {
        return strtolower(str_replace(' ', '', trim($value)));
    }
}
