<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    /** Quá bao nhiêu giây không thấy điện thoại hỏi server thì coi là mất kết nối */
    public const ONLINE_SECONDS = 8;

    // bonus = điểm MC cộng/trừ thêm bằng tay
    protected $fillable = ['name', 'color', 'bonus', 'device_token', 'device_seen_at'];

    protected $casts = [
        'device_seen_at' => 'datetime',
    ];

    // Không bao giờ gửi mã thiết bị ra ngoài
    protected $hidden = ['device_token'];

    /** Sửa tên / màu / thêm / xóa đội -> các màn hình tự cập nhật ngay. */
    protected static function booted(): void
    {
        static::saved(fn () => GameState::bump());
        static::deleted(fn () => GameState::bump());
    }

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

    /** Đội đã có điện thoại giữ chưa. */
    public function isClaimed(): bool
    {
        return $this->device_token !== null;
    }

    /** Trạng thái điện thoại: 'none' = chưa có máy, 'online' = đang kết nối, 'offline' = mất kết nối. */
    public function deviceStatus(): string
    {
        if (! $this->device_token) {
            return 'none';
        }

        return $this->device_seen_at && $this->device_seen_at->diffInSeconds(now()) <= self::ONLINE_SECONDS
            ? 'online'
            : 'offline';
    }
}
