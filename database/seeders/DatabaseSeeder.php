<?php

namespace Database\Seeders;

use App\Models\GameState;
use App\Models\Question;
use App\Models\Round;
use App\Models\Team;
use Illuminate\Database\Seeder;

/**
 * Dữ liệu mẫu: 3 đội + 3 vòng chơi.
 * Chạy lại từ đầu: php artisan migrate:fresh --seed
 *
 * Lưu ý: mức phạt trong phần giải thích lấy theo Nghị định 168/2024,
 * nên đối chiếu lại với tài liệu workshop trước khi dùng.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ===== Các đội =====
        Team::create(['name' => 'Đội Đèn Đỏ', 'color' => '#ef4444']);
        Team::create(['name' => 'Đội Đèn Vàng', 'color' => '#eab308']);
        Team::create(['name' => 'Đội Đèn Xanh', 'color' => '#22c55e']);

        // ===== VÒNG 1: Biển báo =====
        $r1 = Round::create([
            'position' => 1,
            'title' => 'Vòng 1 - Nhìn Biển Đoán Ý',
            'description' => "Biển báo sẽ hiện ra mờ rồi rõ dần.\nĐoán càng sớm càng chắc, nhưng sai là mất điểm!\nMỗi câu đúng: 1 điểm.",
        ]);

        $this->q($r1, 'choice', 'Biển báo này có ý nghĩa gì?', [
            'image' => 'signs/cam-nguoc-chieu.svg', 'blur_reveal' => true,
            'options' => ['Đường cụt', 'Cấm đi ngược chiều', 'Cấm tất cả các loại xe', 'Hết đoạn đường ưu tiên'],
            'answer' => 'B',
            'explanation' => 'Biển cấm đi ngược chiều (P.102): cấm mọi loại xe đi vào theo chiều đặt biển, trừ xe được ưu tiên.',
        ]);

        $this->q($r1, 'choice', 'Biển báo này có ý nghĩa gì?', [
            'image' => 'signs/cam-do.svg', 'blur_reveal' => true,
            'options' => ['Cấm dừng xe và đỗ xe', 'Cấm đỗ xe', 'Cấm đi thẳng', 'Đường một chiều'],
            'answer' => 'B',
            'explanation' => 'Một gạch chéo = CẤM ĐỖ xe (vẫn được dừng xe). Hai gạch chéo hình chữ X = cấm cả dừng và đỗ.',
        ]);

        $this->q($r1, 'choice', 'Còn biển này thì sao?', [
            'image' => 'signs/cam-dung-do.svg', 'blur_reveal' => true,
            'options' => ['Cấm đỗ xe', 'Cấm dừng xe và đỗ xe', 'Nơi giao nhau', 'Cấm xe ô tô'],
            'answer' => 'B',
            'explanation' => 'Hai gạch chéo hình chữ X = CẤM DỪNG XE VÀ ĐỖ XE (P.130).',
        ]);

        $this->q($r1, 'choice', 'Gặp biển này, xe máy được phép đi tối đa bao nhiêu km/h?', [
            'image' => 'signs/toc-do-50.svg', 'blur_reveal' => true,
            'options' => ['Tối thiểu 50 km/h', 'Tối đa 50 km/h', 'Khuyến cáo nên đi 50 km/h', 'Chỉ áp dụng cho ô tô'],
            'answer' => 'B',
            'explanation' => 'Biển tròn viền đỏ có số là tốc độ TỐI ĐA cho phép. Biển tròn nền xanh có số mới là tốc độ tối thiểu.',
        ]);

        $this->q($r1, 'choice', 'Biển báo này cấm điều gì?', [
            'image' => 'signs/cam-re-trai.svg', 'blur_reveal' => true,
            'options' => ['Cấm rẽ phải', 'Cấm quay đầu', 'Cấm rẽ trái', 'Cấm đi thẳng'],
            'answer' => 'C',
            'explanation' => 'Biển cấm rẽ trái. Lưu ý: biển cấm rẽ trái thì cũng không được quay đầu xe (trừ khi có biển cho phép).',
        ]);

        $this->q($r1, 'essay', 'TỰ LUẬN: Gặp biển này, người lái xe phải làm gì?', [
            'image' => 'signs/stop.svg', 'points' => 2, 'time_limit' => 45,
            'answer' => 'Phải DỪNG HẲN trước vạch dừng, quan sát, chỉ được đi tiếp khi thấy an toàn.',
            'rubric' => [
                ['text' => 'Nêu được phải DỪNG HẲN (trước vạch dừng)', 'points' => 1],
                ['text' => 'Nêu được quan sát / nhường đường rồi mới đi', 'points' => 1],
            ],
            'explanation' => 'Biển STOP (R.122): bắt buộc dừng hẳn, kể cả khi đường vắng.',
        ]);

        // ===== VÒNG 2: Đúng hay Sai =====
        $r2 = Round::create([
            'position' => 2,
            'title' => 'Vòng 2 - Đúng Hay Sai?',
            'description' => "Mỗi tình huống: chọn ĐÚNG hoặc SAI trên điện thoại.\nCâu cuối là tự luận, MC sẽ chấm điểm.",
        ]);

        $this->q($r2, 'truefalse', 'Đèn vàng bật lên thì nên tăng tốc vượt qua cho kịp trước khi chuyển đỏ.', [
            'answer' => 'false', 'time_limit' => 15,
            'explanation' => 'SAI. Đèn vàng phải dừng lại trước vạch dừng. Chỉ được đi tiếp nếu đã đi quá vạch dừng. (Đèn vàng nhấp nháy: được đi nhưng phải giảm tốc, chú ý quan sát.)',
        ]);

        $this->q($r2, 'truefalse', 'Người ngồi sau xe máy cũng bắt buộc phải đội mũ bảo hiểm và cài quai đúng quy cách.', [
            'answer' => 'true', 'time_limit' => 15,
            'explanation' => 'ĐÚNG. Cả người lái và người ngồi sau đều phải đội mũ bảo hiểm, cài quai đúng quy cách. Mức phạt theo NĐ 168/2024: 400.000 - 600.000đ.',
        ]);

        $this->q($r2, 'truefalse', 'Đi xe máy mà nghe điện thoại bằng tai nghe thì không vi phạm, vì tay vẫn cầm lái.', [
            'answer' => 'false', 'time_limit' => 15,
            'explanation' => 'SAI. Luật cấm người lái xe mô tô, xe gắn máy sử dụng điện thoại và thiết bị âm thanh khi đang điều khiển xe (trừ thiết bị trợ thính).',
        ]);

        $this->q($r2, 'truefalse', 'Uống 1 lon bia rồi đi xe máy, nếu không thấy say thì không bị phạt.', [
            'answer' => 'false', 'time_limit' => 15,
            'explanation' => 'SAI. Luật cấm tuyệt đối điều khiển phương tiện khi trong máu hoặc hơi thở có nồng độ cồn, dù chỉ 1 lon bia. "Đã uống rượu bia - không lái xe!"',
        ]);

        $this->q($r2, 'truefalse', 'Trẻ em dưới 10 tuổi và cao dưới 1,35m không được ngồi cùng hàng ghế với người lái xe ô tô.', [
            'answer' => 'true', 'time_limit' => 15,
            'explanation' => 'ĐÚNG. Theo Luật Trật tự, an toàn giao thông đường bộ 2024, trẻ dưới 10 tuổi và cao dưới 1,35m không được ngồi cùng hàng ghế người lái (trừ xe chỉ có 1 hàng ghế) và phải dùng thiết bị an toàn phù hợp.',
        ]);

        $this->q($r2, 'essay', 'TỰ LUẬN: Kể tên 3 lỗi vi phạm giao thông mà người đi xe máy hay mắc nhất.', [
            'points' => 3, 'time_limit' => 60,
            'answer' => 'Ví dụ: vượt đèn đỏ, không đội mũ bảo hiểm, dùng điện thoại khi lái, đi ngược chiều, đi lên vỉa hè, chở quá số người, uống rượu bia khi lái, lạng lách...',
            'rubric' => [
                ['text' => 'Lỗi thứ 1 đúng', 'points' => 1],
                ['text' => 'Lỗi thứ 2 đúng', 'points' => 1],
                ['text' => 'Lỗi thứ 3 đúng', 'points' => 1],
            ],
            'explanation' => 'Đây là những lỗi phổ biến, cũng là nguyên nhân chính gây tai nạn.',
        ]);

        // ===== VÒNG 3: Thứ tự ưu tiên =====
        $r3 = Round::create([
            'position' => 3,
            'title' => 'Vòng 3 - Ai Đi Trước?',
            'description' => "Vòng quyết định! Xếp thứ tự đúng trên điện thoại.\nĐiểm cao hơn, cơ hội lật kèo cho mọi đội!",
        ]);

        $this->q($r3, 'choice', 'Tại nơi giao nhau KHÔNG có đèn, KHÔNG có biển báo, KHÔNG có vòng xuyến, bạn phải nhường đường cho xe đi đến từ hướng nào?', [
            'options' => ['Bên trái', 'Bên phải', 'Phía đối diện', 'Không phải nhường ai'],
            'answer' => 'B', 'points' => 2, 'time_limit' => 20,
            'explanation' => 'Nơi giao nhau không có báo hiệu đi theo vòng xuyến: phải nhường đường cho xe đi đến từ BÊN PHẢI.',
        ]);

        $this->q($r3, 'choice', 'Còn khi đi vào nơi giao nhau CÓ VÒNG XUYẾN thì phải nhường đường cho xe đi đến từ đâu?', [
            'options' => ['Bên phải', 'Bên trái', 'Xe nào to hơn', 'Xe nào đến trước'],
            'answer' => 'B', 'points' => 2, 'time_limit' => 20,
            'explanation' => 'Nơi giao nhau có báo hiệu đi theo vòng xuyến: phải nhường đường cho xe đi đến từ BÊN TRÁI.',
        ]);

        $this->q($r3, 'order', 'Muốn rẽ trái tại ngã tư, hãy xếp các bước theo đúng thứ tự.', [
            'answer_order' => [
                'Quan sát gương, phía sau',
                'Bật xi nhan trái',
                'Giảm tốc, đi sát tim đường',
                'Nhường xe đi thẳng, người đi bộ',
                'Rẽ trái khi an toàn',
            ],
            'points' => 2, 'time_limit' => 45,
            'explanation' => 'Quan sát trước, báo hiệu sớm, chuyển làn từ từ, nhường đường rồi mới rẽ.',
        ]);

        $this->q($r3, 'order', '⭐ CÂU NGÔI SAO (x2): Cùng đến một ngã tư và đều đang làm nhiệm vụ, xếp các xe sau theo đúng thứ tự quyền ưu tiên.', [
            'answer_order' => [
                '🚒 Xe chữa cháy',
                '🚓 Xe công an làm nhiệm vụ khẩn cấp',
                '🚑 Xe cứu thương',
                '🚧 Xe hộ đê, khắc phục thiên tai',
                '⚫ Đoàn xe tang',
            ],
            'points' => 4, 'time_limit' => 60,
            'explanation' => 'Theo Luật TTATGTĐB 2024: Xe chữa cháy → Xe quân sự, công an khẩn cấp → Xe cứu thương → Xe hộ đê, khắc phục thiên tai → Đoàn xe tang.',
        ]);

        $this->q($r3, 'essay', 'TỰ LUẬN: Đèn tín hiệu ở ngã tư đang VÀNG NHẤP NHÁY. Bạn xử lý thế nào?', [
            'points' => 2, 'time_limit' => 45,
            'answer' => 'Được đi, nhưng phải giảm tốc độ, chú ý quan sát và nhường đường cho người đi bộ, xe khác theo quy tắc.',
            'rubric' => [
                ['text' => 'Nêu được: ĐƯỢC ĐI (không phải dừng)', 'points' => 1],
                ['text' => 'Nêu được: giảm tốc, quan sát, nhường đường', 'points' => 1],
            ],
            'explanation' => 'Đèn vàng nhấp nháy: được đi nhưng phải giảm tốc độ, chú ý quan sát, nhường đường cho người đi bộ qua đường.',
        ]);

        GameState::current();
    }

    /** Tạo nhanh một câu hỏi. */
    private function q(Round $round, string $type, string $content, array $data): void
    {
        // Câu xếp thứ tự: nhập theo đúng thứ tự, tự xáo trộn để hiển thị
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

        Question::create(array_merge([
            'round_id' => $round->id,
            'position' => $round->questions()->count() + 1,
            'type' => $type,
            'content' => $content,
            'points' => 1,
            'time_limit' => 20,
        ], $data));
    }
}
