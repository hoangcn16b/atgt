<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\Round;
use App\Support\Backup;
use Database\Seeders\Concerns\MakesQuestions;
use Illuminate\Database\Seeder;

/**
 * Các câu lấy từ BỘ ĐỀ SÁT HẠCH LÝ THUYẾT lái xe (giữ nguyên câu hỏi, đáp án, hình).
 * Hình cắt từ đề, lưu ở public/uploads/de-thi-cau-<số câu>.png
 *
 * Thêm vào dữ liệu đang có: php artisan db:seed --class=ExamQuestionSeeder
 * - Câu nào đã có (trùng hình) thì bỏ qua, nên chạy lại nhiều lần không bị trùng.
 * - Muốn thêm câu mới: thêm 1 phần tử vào QUESTIONS rồi chạy lại lệnh trên.
 */
class ExamQuestionSeeder extends Seeder
{
    use MakesQuestions;

    public const QUESTIONS = [
        [
            'exam_no' => 237,
            'round' => 'Ai Đi Trước',          // tên (một phần) của vòng muốn đưa câu vào
            'type' => 'choice',
            'content' => 'Trong trường hợp này, thứ tự xe đi như thế nào là đúng quy tắc giao thông?',
            'image' => 'uploads/de-thi-cau-237.png',
            'options' => [
                'Xe công an đi làm nhiệm vụ khẩn cấp, xe quân sự đi làm nhiệm vụ khẩn cấp, xe con + xe mô tô',
                'Xe quân sự đi làm nhiệm vụ khẩn cấp, xe công an đi làm nhiệm vụ khẩn cấp, xe con + xe mô tô',
                'Xe mô tô + xe con, xe quân sự đi làm nhiệm vụ khẩn cấp, xe công an đi làm nhiệm vụ khẩn cấp',
            ],
            'answer' => 'B',
            'points' => 2,
            'time_limit' => 30,
            'explanation' => "Đáp án theo bộ đề sát hạch (câu 237): Xe quân sự → Xe công an → Xe con + xe mô tô.\nXe quân sự, xe công an đi làm nhiệm vụ khẩn cấp là xe được quyền ưu tiên nên đi trước. Xe con và xe mô tô đi từ đường có biển \"Giao nhau với đường ưu tiên\" (tam giác ngược) phải nhường đường nên đi sau cùng.",
        ],
        [
            'exam_no' => 234,
            'round' => 'Ai Đi Trước',
            'type' => 'choice',
            'content' => 'Theo hướng mũi tên, xe nào được phép đi?',
            'image' => 'uploads/de-thi-cau-234.png',
            'options' => [
                'Xe mô tô, xe con',
                'Xe con, xe tải',
                'Xe mô tô, xe tải',
                'Cả ba xe',
            ],
            'answer' => 'C',
            'points' => 2,
            'time_limit' => 25,
            'explanation' => "Đáp án theo bộ đề sát hạch (câu 234): Xe mô tô, xe tải.\nNgười điều khiển giao thông dang ngang hai tay: người ở phía TRƯỚC và phía SAU phải dừng lại; người ở bên PHẢI và bên TRÁI được đi. Xe mô tô và xe tải ở hai bên tay nên được đi, xe con ở phía trước/sau nên phải dừng.",
        ],
        [
            'exam_no' => 233,
            'round' => 'Ai Đi Trước',
            'type' => 'choice',
            'content' => 'Các xe đi như thế nào là đúng quy tắc giao thông?',
            'image' => 'uploads/de-thi-cau-233.png',
            'options' => [
                'Các xe ở phía tay phải và tay trái của người điều khiển được phép đi thẳng',
                'Cho phép các xe ở mọi hướng được phép rẽ phải',
                'Tất cả các xe phải dừng lại trước ngã tư, trừ những xe đã ở trong ngã tư được phép tiếp tục đi',
            ],
            'answer' => 'C',
            'points' => 2,
            'time_limit' => 25,
            'explanation' => "Đáp án theo bộ đề sát hạch (câu 233).\nNgười điều khiển giao thông giơ tay thẳng đứng: người tham gia giao thông ở TẤT CẢ các hướng phải dừng lại, trừ những xe đã ở trong khu vực giao nhau thì được đi tiếp.",
        ],
        [
            'exam_no' => 230,
            'round' => 'Ai Đi Trước',
            'type' => 'choice',
            'content' => 'Theo hướng mũi tên, thứ tự các xe đi như thế nào là đúng quy tắc giao thông?',
            'image' => 'uploads/de-thi-cau-230.png',
            'options' => [
                'Xe con (A), xe mô tô, xe con (B), xe đạp',
                'Xe con (B), xe đạp, xe mô tô, xe con (A)',
                'Xe con (A), xe con (B), xe mô tô + xe đạp',
                'Xe mô tô + xe đạp, xe con (A), xe con (B)',
            ],
            'answer' => 'D',
            'points' => 2,
            'time_limit' => 30,
            'explanation' => 'Đáp án theo bộ đề sát hạch (câu 230): Xe mô tô + xe đạp → Xe con (A) → Xe con (B).',
        ],
        [
            'exam_no' => 224,
            'round' => 'Ai Đi Trước',
            'type' => 'choice',
            'content' => 'Theo hướng mũi tên, thứ tự các xe đi như thế nào là đúng quy tắc giao thông?',
            'image' => 'uploads/de-thi-cau-224.png',
            'options' => [
                'Xe khách, xe tải, xe mô tô, xe con',
                'Xe con, xe khách, xe tải, xe mô tô',
                'Xe mô tô, xe tải, xe khách, xe con',
                'Xe mô tô, xe tải, xe con, xe khách',
            ],
            'answer' => 'C',
            'points' => 2,
            'time_limit' => 30,
            'explanation' => 'Đáp án theo bộ đề sát hạch (câu 224): Xe mô tô → Xe tải → Xe khách → Xe con.',
        ],
        [
            'exam_no' => 227,
            'round' => 'Nhìn Biển',
            'before' => 'TỰ LUẬN%',            // đặt trước câu tự luận cuối vòng
            'type' => 'choice',
            'content' => 'Xe nào đỗ vi phạm quy tắc giao thông?',
            'image' => 'uploads/de-thi-cau-227.png',
            'options' => [
                'Cả hai xe',
                'Không xe nào vi phạm',
                'Chỉ xe mô tô vi phạm',
                'Chỉ xe tải vi phạm',
            ],
            'answer' => 'A',
            'points' => 1,
            'time_limit' => 20,
            'explanation' => "Đáp án theo bộ đề sát hạch (câu 227): Cả hai xe.\nBiển cấm đỗ xe có biển phụ mũi tên hai đầu: vị trí này nằm giữa đoạn đường cấm đỗ, lệnh cấm có hiệu lực cả phía trước và phía sau biển, nên cả xe tải và xe mô tô đều đỗ sai.",
        ],
    ];

    public function run(): void
    {
        $backedUp = false;

        foreach (self::QUESTIONS as $item) {
            if (Question::where('image', $item['image'])->exists()) {
                $this->command?->warn("Câu {$item['exam_no']} đã có, bỏ qua.");

                continue;
            }

            $round = Round::where('title', 'like', '%'.$item['round'].'%')->first();
            if (! $round) {
                $this->command?->error("Câu {$item['exam_no']}: không tìm thấy vòng \"{$item['round']}\"");

                continue;
            }

            if (! $backedUp && Question::exists()) {
                $name = Backup::create('truoc-khi-them-cau-de-thi', true);
                $this->command?->info("Đã sao lưu: storage/app/backups/$name");
                $backedUp = true;
            }

            $data = collect($item)->except(['exam_no', 'round', 'before', 'type', 'content'])->all();
            $question = $this->q($round, $item['type'], $item['content'], $data);
            // Mặc định đặt trước câu ngôi sao ⭐; có 'before' thì đặt trước câu khớp mẫu đó
            $this->moveBefore($round, $question, $item['before'] ?? '⭐%');

            $this->command?->info("Đã thêm câu {$item['exam_no']} vào \"{$round->title}\"");
        }
    }
}
