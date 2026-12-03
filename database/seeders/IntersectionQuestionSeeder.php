<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\Round;
use App\Support\Backup;
use Database\Seeders\Concerns\MakesQuestions;
use Illuminate\Database\Seeder;

/**
 * Câu sa hình: thứ tự xe qua ngã tư (có xe cứu thương + quy tắc nhường xe bên phải).
 * Hình: public/signs/sa-hinh-nga-tu-uu-tien.svg
 *
 * Thêm vào dữ liệu đang có: php artisan db:seed --class=IntersectionQuestionSeeder
 * - Chèn vào vòng "Ai Đi Trước?", ngay TRƯỚC câu ngôi sao ⭐ (câu ⭐ vẫn là câu chốt).
 * - Nếu đã có câu này rồi thì bỏ qua.
 *
 * Căn cứ: Luật TTATGTĐB 2024 (nhường đường tại nơi giao nhau; quyền ưu tiên).
 */
class IntersectionQuestionSeeder extends Seeder
{
    use MakesQuestions;

    public const IMAGE = 'signs/sa-hinh-nga-tu-uu-tien.svg';

    public function run(): void
    {
        if (Question::where('image', self::IMAGE)->exists()) {
            $this->command?->warn('Đã có câu sa hình ngã tư, bỏ qua.');

            return;
        }

        $round = Round::where('title', 'like', '%Ai Đi Trước%')->first();
        if (! $round) {
            $this->command?->error('Không tìm thấy vòng "Ai Đi Trước?"');

            return;
        }

        if ($round->questions()->exists()) {
            $name = Backup::create('truoc-khi-them-cau-sa-hinh', true);
            $this->command?->info("Đã sao lưu: storage/app/backups/$name");
        }

        // Tạo câu ở cuối vòng, rồi dời lên đứng ngay trước câu ⭐ (nếu có)
        $question = $this->q($round, 'order', 'Ngã tư KHÔNG có đèn, KHÔNG có biển báo. Xe cứu thương đang làm nhiệm vụ. Xếp thứ tự các xe được đi qua ngã tư.', [
            'image' => self::IMAGE, 'points' => 3, 'time_limit' => 60,
            'answer_order' => [
                '🚑 Xe cứu thương',
                '🚙 Xe A (xe con xanh)',
                '🚚 Xe B (xe tải cam)',
                '🛵 Xe C (xe máy xanh lá)',
            ],
            'explanation' => "1. Xe cứu thương đang làm nhiệm vụ là xe được quyền ưu tiên: đi trước.\n2. Ngã tư không đèn, không biển, không vòng xuyến: xe nào cũng phải nhường xe đi đến từ BÊN PHẢI của mình.\n• Bên phải xe B là xe A → B nhường A.\n• Bên phải xe C là xe B → C nhường B.\n→ Thứ tự: Cứu thương → A → B → C.",
        ]);

        $this->moveBeforeStar($round, $question);
    }
}
