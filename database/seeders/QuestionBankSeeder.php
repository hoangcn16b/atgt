<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\GameState;
use App\Models\Question;
use App\Models\Round;
use App\Models\Snapshot;
use App\Support\Backup;
use Database\Seeders\Concerns\MakesQuestions;
use Illuminate\Database\Seeder;

/**
 * Bộ câu hỏi (khó, đáp án nhiễu dễ nhầm). Mỗi vòng có 1-2 câu vừa phải.
 *
 * Chỉ thay VÒNG + CÂU HỎI, giữ nguyên các đội.
 * Chạy:  php artisan db:seed --class=QuestionBankSeeder
 * (Tự sao lưu dữ liệu cũ trước khi thay, khôi phục ở /admin/backups)
 *
 * Căn cứ: Luật Trật tự, an toàn giao thông đường bộ 2024; Nghị định 168/2024/NĐ-CP;
 * Thông tư 38/2024/TT-BGTVT (tốc độ); Quy chuẩn báo hiệu đường bộ QCVN 41.
 * => Nên đối chiếu lại với tài liệu workshop trước khi dùng.
 */
class QuestionBankSeeder extends Seeder
{
    use MakesQuestions;

    public function run(): void
    {
        if (Question::exists()) {
            $name = Backup::create('truoc-khi-thay-bo-cau-hoi', true);
            $this->command?->info("Đã sao lưu bộ câu hỏi cũ: storage/app/backups/$name");
        }

        // Xóa câu trả lời, câu hỏi, vòng cũ + lịch sử hoàn tác (vì trỏ tới câu hỏi cũ)
        Answer::query()->delete();
        Snapshot::query()->delete();
        GameState::current()->change(['phase' => 'lobby', 'round_id' => null, 'question_id' => null, 'question_started_at' => null]);
        Question::query()->delete();
        Round::query()->delete();

        $this->round1();
        $this->round2();
        $this->call(UTurnRoundSeeder::class);   // Vòng 3 - Quay Đầu Xe
        $this->round3();                         // Vòng 4 - Ai Đi Trước (vòng chốt)
        $this->call(IntersectionQuestionSeeder::class); // + câu sa hình ngã tư (trước câu ⭐)
        $this->call(ExamQuestionSeeder::class);         // + các câu lấy từ bộ đề sát hạch
    }

    // =====================================================================
    // VÒNG 1: Biển báo — các biển trông giống nhau, dễ nhầm
    // =====================================================================
    private function round1(): void
    {
        $r = Round::create([
            'position' => 1,
            'title' => 'Vòng 1 - Nhìn Biển Đoán Ý',
            'description' => "Biển báo hiện mờ rồi rõ dần.\nCẩn thận: nhiều biển trông rất giống nhau!\nMỗi câu đúng: 1 điểm.",
        ]);

        // (vừa phải)
        $this->q($r, 'choice', 'Biển báo này có ý nghĩa gì?', [
            'image' => 'signs/duong-cam.svg', 'blur_reveal' => true, 'time_limit' => 15,
            'options' => [
                'Cấm đi ngược chiều',
                'Hết tất cả các lệnh cấm',
                'Đường cấm: cấm mọi phương tiện đi cả hai hướng',
                'Cấm dừng xe và đỗ xe',
            ],
            'answer' => 'C',
            'explanation' => 'Biển "Đường cấm" (tròn, nền trắng, viền đỏ, không có hình): cấm tất cả phương tiện đi lại cả hai hướng (trừ xe ưu tiên). Khác với biển "Cấm đi ngược chiều" (nền đỏ, vạch ngang trắng) chỉ cấm đi vào theo chiều đặt biển.',
        ]);

        $this->q($r, 'choice', 'Biển báo này có ý nghĩa gì?', [
            'image' => 'signs/cam-do-ngay-le.svg', 'blur_reveal' => true, 'time_limit' => 15,
            'options' => [
                'Cấm đỗ xe vào ngày chẵn',
                'Cấm đỗ xe vào ngày lẻ',
                'Cấm dừng xe và đỗ xe vào ngày lẻ',
                'Cấm đỗ xe quá 1 giờ',
            ],
            'answer' => 'B',
            'explanation' => '1 vạch trắng = cấm đỗ NGÀY LẺ, 2 vạch trắng = cấm đỗ NGÀY CHẴN. Biển chỉ có 1 gạch chéo đỏ nên chỉ cấm ĐỖ, vẫn được DỪNG xe.',
        ]);

        // (vừa phải)
        $this->q($r, 'choice', 'Biển tròn nền xanh này yêu cầu gì?', [
            'image' => 'signs/toc-do-toi-thieu-30.svg', 'blur_reveal' => true, 'time_limit' => 15,
            'options' => [
                'Tốc độ tối đa cho phép 30 km/h',
                'Tốc độ khuyến cáo nên đi 30 km/h',
                'Giữ khoảng cách tối thiểu 30 m với xe trước',
                'Tốc độ tối thiểu cho phép 30 km/h',
            ],
            'answer' => 'D',
            'explanation' => 'Biển tròn NỀN XANH có số = tốc độ TỐI THIỂU (không được đi chậm hơn). Biển tròn nền trắng VIỀN ĐỎ có số mới là tốc độ TỐI ĐA.',
        ]);

        $this->q($r, 'choice', 'Đi qua biển này, điều gì thay đổi?', [
            'image' => 'signs/het-toc-do-50.svg', 'blur_reveal' => true, 'time_limit' => 15,
            'options' => [
                'Bắt đầu đoạn hạn chế tốc độ tối đa 50 km/h',
                'Hết đoạn hạn chế tốc độ tối đa 50 km/h',
                'Hết khu đông dân cư, được chạy tối đa 50 km/h',
                'Cấm xe chạy chậm hơn 50 km/h',
            ],
            'answer' => 'B',
            'explanation' => 'Biển trắng có số màu xám và các vạch đen chéo = HẾT hạn chế tốc độ tối đa. Lưu ý: hết hạn chế không có nghĩa muốn chạy bao nhiêu cũng được, mà quay về tốc độ tối đa theo quy định chung của loại đường và loại xe.',
        ]);

        $this->q($r, 'choice', 'Gặp biển này ở ngã tư (không có biển nào khác), xe được phép làm gì?', [
            'image' => 'signs/cam-re-trai.svg', 'blur_reveal' => true, 'time_limit' => 20,
            'options' => [
                'Được quay đầu xe',
                'Không được rẽ trái và cũng không được quay đầu',
                'Chỉ được đi thẳng',
                'Được rẽ trái nếu đường vắng',
            ],
            'answer' => 'A',
            'explanation' => 'Theo quy chuẩn báo hiệu đường bộ, biển "Cấm rẽ trái" KHÔNG có giá trị cấm quay đầu xe; muốn cấm quay đầu phải có biển "Cấm quay đầu" riêng. Ngược lại, biển cấm quay đầu cũng không cấm rẽ trái.',
        ]);

        $this->q($r, 'choice', 'Biển báo hình thoi màu vàng này có ý nghĩa gì?', [
            'image' => 'signs/bat-dau-duong-uu-tien.svg', 'blur_reveal' => true, 'time_limit' => 15,
            'options' => [
                'Hết đoạn đường ưu tiên',
                'Giao nhau với đường ưu tiên',
                'Bắt đầu đường ưu tiên',
                'Nơi đổi chiều xe',
            ],
            'answer' => 'C',
            'explanation' => 'Hình thoi vàng viền trắng = BẮT ĐẦU đường ưu tiên: xe đi trên đường này được ưu tiên tại các nơi giao nhau. Cùng biển đó có vạch đen chéo = HẾT đường ưu tiên.',
        ]);

        $this->q($r, 'essay', 'TỰ LUẬN: "Dừng xe" và "đỗ xe" khác nhau thế nào? Gặp biển này, bạn được làm gì?', [
            'image' => 'signs/cam-do.svg', 'points' => 3, 'time_limit' => 60,
            'answer' => 'Dừng xe: đứng yên TẠM THỜI, đủ để người lên xuống, xếp dỡ hàng hoặc làm việc khác. Đỗ xe: đứng yên KHÔNG GIỚI HẠN thời gian. Biển này cấm ĐỖ, vẫn được DỪNG.',
            'rubric' => [
                ['text' => 'Nêu đúng: dừng xe là đứng yên tạm thời (lên xuống người, xếp dỡ hàng…)', 'points' => 1],
                ['text' => 'Nêu đúng: đỗ xe là đứng yên không giới hạn thời gian', 'points' => 1],
                ['text' => 'Nêu đúng: biển này cấm đỗ nhưng vẫn được dừng', 'points' => 1],
            ],
            'explanation' => 'Theo Luật Trật tự, an toàn giao thông đường bộ 2024. Biển 1 gạch chéo = cấm đỗ; biển 2 gạch chéo (hình chữ X) = cấm cả dừng và đỗ.',
        ]);
    }

    // =====================================================================
    // VÒNG 2: Đúng hay Sai — các "hiểu lầm phổ biến" (3 đúng, 3 sai, xen kẽ không theo quy luật)
    // =====================================================================
    private function round2(): void
    {
        $r = Round::create([
            'position' => 2,
            'title' => 'Vòng 2 - Đúng Hay Sai?',
            'description' => "Những điều \"ai cũng tưởng là đúng\"... nhưng chưa chắc!\nChọn ĐÚNG hoặc SAI. Câu cuối là tự luận.",
        ]);

        $this->q($r, 'truefalse', 'Trong khu đông dân cư, từ 22 giờ đêm đến 5 giờ sáng vẫn được bấm còi, miễn là chỉ bấm nhẹ một tiếng để cảnh báo.', [
            'answer' => 'false', 'time_limit' => 20,
            'explanation' => 'SAI. Trong khu đông dân cư, khu vực cơ sở khám chữa bệnh, KHÔNG được dùng còi từ 22 giờ đến 5 giờ sáng hôm sau (trừ xe ưu tiên đang làm nhiệm vụ). Muốn cảnh báo ban đêm thì dùng đèn (nháy đèn pha/cốt).',
        ]);

        // (vừa phải)
        $this->q($r, 'truefalse', 'Đèn chuyển sang VÀNG đúng lúc bánh trước xe bạn đã vượt qua vạch dừng. Bạn được đi tiếp.', [
            'answer' => 'true', 'time_limit' => 15,
            'explanation' => 'ĐÚNG. Đèn vàng phải dừng trước vạch dừng, TRỪ trường hợp đã đi quá vạch dừng thì được đi tiếp. Dừng đột ngột giữa ngã tư còn nguy hiểm hơn.',
        ]);

        $this->q($r, 'truefalse', 'Xe gắn máy (xe có dung tích dưới 50 cm³) chỉ được chạy tối đa 40 km/h, kể cả trên đường vắng ngoài khu dân cư.', [
            'answer' => 'true', 'time_limit' => 20,
            'explanation' => 'ĐÚNG. Theo Thông tư 38/2024/TT-BGTVT, xe gắn máy (kể cả xe máy điện) tốc độ tối đa 40 km/h trên mọi loại đường. Nhiều người nhầm với xe mô tô (được chạy nhanh hơn).',
        ]);

        $this->q($r, 'truefalse', 'Chở bé 5 tuổi ngồi sau xe máy mà bé không đội mũ bảo hiểm thì người lái sẽ bị phạt lỗi "chở người không đội mũ bảo hiểm".', [
            'answer' => 'false', 'time_limit' => 20,
            'explanation' => 'SAI. Nghị định 168/2024 không xử phạt lỗi này khi chở trẻ em dưới 6 tuổi (cùng với chở người bệnh đi cấp cứu, áp giải người vi phạm). Tuy không bị phạt, vẫn NÊN cho trẻ đội mũ bảo hiểm dành cho trẻ em!',
        ]);

        // (vừa phải)
        $this->q($r, 'truefalse', 'Tối qua uống bia, sáng nay ngủ dậy thấy tỉnh táo hoàn toàn. Đi xe máy mà máy đo vẫn ra nồng độ cồn thì vẫn bị phạt.', [
            'answer' => 'true', 'time_limit' => 15,
            'explanation' => 'ĐÚNG. Luật cấm tuyệt đối điều khiển phương tiện khi trong máu hoặc hơi thở có nồng độ cồn, bất kể uống lúc nào và có "thấy say" hay không. Cồn có thể còn trong cơ thể đến sáng hôm sau.',
        ]);

        $this->q($r, 'truefalse', 'Bằng lái xe có 12 điểm. Nếu bị trừ hết 12 điểm thì phải đi học và thi lại bằng lái từ đầu.', [
            'answer' => 'false', 'time_limit' => 20,
            'explanation' => 'SAI. Bị trừ hết điểm thì KHÔNG được lái xe theo bằng đó; sau ít nhất 6 tháng được tham gia kiểm tra kiến thức pháp luật về trật tự, an toàn giao thông, đạt thì được phục hồi đủ 12 điểm. Ngoài ra, nếu chưa bị trừ hết và không bị trừ thêm trong 12 tháng thì cũng được phục hồi đủ 12 điểm.',
        ]);

        $this->q($r, 'essay', 'TỰ LUẬN: Xe máy chỉ được chở 1 người. Kể 3 trường hợp được chở tối đa 2 người.', [
            'points' => 3, 'time_limit' => 60,
            'answer' => 'Chở người bệnh đi cấp cứu · Trẻ em DƯỚI 12 TUỔI · Người già yếu hoặc người khuyết tật · Áp giải người có hành vi vi phạm pháp luật',
            'rubric' => [
                ['text' => 'Trường hợp thứ 1 đúng (trẻ em phải ghi "dưới 12 tuổi", ghi "dưới 14" không tính)', 'points' => 1],
                ['text' => 'Trường hợp thứ 2 đúng', 'points' => 1],
                ['text' => 'Trường hợp thứ 3 đúng', 'points' => 1],
            ],
            'explanation' => 'Lưu ý: luật cũ là "trẻ em dưới 14 tuổi", Luật 2024 đã đổi thành "dưới 12 tuổi" và bổ sung "người già yếu, người khuyết tật".',
        ]);
    }

    // =====================================================================
    // VÒNG 4: Ai đi trước — quyền ưu tiên, hiệu lệnh, thứ tự chấp hành
    // =====================================================================
    private function round3(): void
    {
        $r = Round::create([
            'position' => 4,
            'title' => 'Vòng 4 - Ai Đi Trước?',
            'description' => "Vòng quyết định: điểm cao hơn!\nQuyền ưu tiên, hiệu lệnh CSGT, thứ tự chấp hành.\nCâu ngôi sao ⭐ cuối vòng: cơ hội lật kèo!",
        ]);

        // (vừa phải)
        $this->q($r, 'choice', 'Đến nơi giao nhau CÓ BIỂN BÁO đi theo vòng xuyến. Bạn phải nhường đường cho xe nào?', [
            'points' => 2, 'time_limit' => 20,
            'options' => [
                'Xe đi đến từ bên phải',
                'Xe đi bên trái (xe đang ở trong vòng xuyến)',
                'Xe nào đến trước thì đi trước',
                'Xe có kích thước lớn hơn',
            ],
            'answer' => 'B',
            'explanation' => 'Có báo hiệu vòng xuyến: nhường xe đi bên TRÁI. Không có báo hiệu vòng xuyến: nhường xe đến từ bên PHẢI. Hai trường hợp ngược nhau nên rất dễ nhầm!',
        ]);

        // (vừa phải)
        $this->q($r, 'order', 'Khi các báo hiệu MÂU THUẪN nhau, xếp theo thứ tự phải chấp hành (cái nào được nghe theo trước).', [
            'points' => 2, 'time_limit' => 45,
            'answer_order' => [
                '👮 Hiệu lệnh của người điều khiển giao thông',
                '🚦 Tín hiệu đèn giao thông',
                '🪧 Biển báo hiệu đường bộ',
                '⬜ Vạch kẻ đường',
            ],
            'explanation' => 'Hiệu lệnh người điều khiển giao thông → Đèn tín hiệu → Biển báo → Vạch kẻ đường. Ví dụ đèn xanh mà CSGT ra hiệu dừng thì phải DỪNG.',
        ]);

        $this->q($r, 'choice', 'CSGT đứng giữa ngã tư, HAI TAY DANG NGANG. Bạn đang ở phía TRƯỚC mặt CSGT. Bạn phải làm gì?', [
            'points' => 2, 'time_limit' => 20,
            'options' => [
                'Được đi thẳng và rẽ phải',
                'Chỉ được rẽ phải',
                'Dừng lại',
                'Được đi tiếp nhưng phải giảm tốc độ',
            ],
            'answer' => 'C',
            'explanation' => 'Hai tay (hoặc một tay) dang ngang: người ở phía TRƯỚC và phía SAU CSGT phải dừng lại; người ở bên PHẢI và bên TRÁI CSGT được đi. (Tay giơ thẳng đứng: tất cả các hướng phải dừng.)',
        ]);

        $this->q($r, 'choice', 'Đoạn đường có biển cố định "Tốc độ tối đa 60 km/h", nhưng đang thi công nên đặt thêm biển tạm thời "Tốc độ tối đa 40 km/h". Bạn được chạy tối đa bao nhiêu?', [
            'points' => 2, 'time_limit' => 20,
            'options' => [
                '60 km/h vì biển cố định có giá trị lâu dài',
                '50 km/h (lấy trung bình 2 biển)',
                'Theo tốc độ của dòng xe xung quanh',
                '40 km/h',
            ],
            'answer' => 'D',
            'explanation' => 'Khi biển báo TẠM THỜI và biển báo cố định có ý nghĩa khác nhau thì phải chấp hành biển báo tạm thời.',
        ]);

        $this->q($r, 'order', '⭐ CÂU NGÔI SAO: Các xe sau cùng đến một ngã tư và đều đang làm nhiệm vụ. Xếp theo đúng thứ tự quyền ưu tiên.', [
            'points' => 4, 'time_limit' => 60,
            'answer_order' => [
                '🚒 Xe chữa cháy',
                '🚓 Xe công an làm nhiệm vụ khẩn cấp',
                '🚑 Xe cứu thương',
                '🚧 Xe hộ đê, khắc phục thiên tai',
                '⚫ Đoàn xe tang',
            ],
            'explanation' => 'Theo Luật TTATGTĐB 2024: Xe chữa cháy → Xe quân sự, công an làm nhiệm vụ khẩn cấp (và đoàn xe có CSGT dẫn đường) → Xe cứu thương → Xe hộ đê, khắc phục thiên tai, dịch bệnh → Đoàn xe tang. Nhiều người nghĩ xe cứu thương đứng đầu!',
        ]);

        $this->q($r, 'essay', 'TỰ LUẬN: Phía sau bạn có xe cứu thương đang bật đèn, hú còi làm nhiệm vụ. Bạn phải làm gì?', [
            'points' => 2, 'time_limit' => 45,
            'answer' => 'Nhanh chóng GIẢM TỐC ĐỘ, TRÁNH hoặc DỪNG LẠI SÁT LỀ ĐƯỜNG BÊN PHẢI để nhường đường; không được gây cản trở xe ưu tiên.',
            'rubric' => [
                ['text' => 'Nêu được: giảm tốc độ', 'points' => 1],
                ['text' => 'Nêu được: tránh / dừng sát lề bên phải để nhường đường', 'points' => 1],
            ],
            'explanation' => 'Không nhường đường hoặc gây cản trở xe được quyền ưu tiên là vi phạm và có thể bị phạt nặng.',
        ]);
    }
}
