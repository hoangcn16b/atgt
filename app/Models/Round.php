<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Round extends Model
{
    protected $fillable = ['position', 'title', 'description'];

    /** Sửa / thêm / xóa vòng -> các màn hình tự cập nhật ngay. */
    protected static function booted(): void
    {
        static::saved(fn () => GameState::bump());
        static::deleted(fn () => GameState::bump());
    }

    /** Tất cả câu hỏi (kể cả câu đang tắt) - dùng cho trang quản trị. */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position')->orderBy('id');
    }

    /** Chỉ các câu đang bật - dùng khi chơi. */
    public function activeQuestions(): HasMany
    {
        return $this->questions()->where('enabled', true);
    }
}
