<?php

namespace Database\Seeders;

use App\Models\Round;
use App\Support\Backup;
use Database\Seeders\Concerns\MakesQuestions;
use Illuminate\Database\Seeder;

/**
 * Vòng "Quay Đầu Xe": quay đầu & vạch kẻ đường (có hình sa hình tự vẽ trong public/signs/qd-*.svg).
 *
 * Thêm vào dữ liệu đang có (không xóa gì): php artisan db:seed --class=UTurnRoundSeeder
 * - Chèn làm vòng thứ 3, các vòng từ thứ 3 trở đi lùi xuống 1 bậc.
 * - Nếu đã có vòng này rồi thì bỏ qua.
 *
 * Căn cứ: Luật TTATGTĐB 2024 (quy định quay đầu xe); QCVN 41 (vạch kẻ đường, biển báo).
 * => Nên đối chiếu lại với tài liệu workshop trước khi dùng.
 */
class UTurnRoundSeeder extends Seeder
{
    use MakesQuestions;

    public const TITLE = 'Vòng 3 - Quay Đầu Xe';

    public function run(): void
    {
        if (Round::where('title', self::TITLE)->exists()) {
            $this->command?->warn('Đã có vòng "'.self::TITLE.'", bỏ qua.');

            return;
        }

        if (Round::exists()) {
            $name = Backup::create('truoc-khi-them-vong-quay-dau', true);
            $this->command?->info("Đã sao lưu: storage/app/backups/$name");
        }

        // Dời các vòng từ thứ 3 trở đi xuống 1 bậc (và đổi số trong tên "Vòng 3 - ..." thành "Vòng 4 - ...")
        foreach (Round::where('position', '>=', 3)->orderByDesc('position')->get() as $round) {
            $newPos = $round->position + 1;
            $round->update([
                'position' => $newPos,
                'title' => preg_replace('/^Vòng \d+/u', 'Vòng '.$newPos, $round->title),
            ]);
        }

        $r = Round::create([
            'position' => 3,
            'title' => self::TITLE,
            'description' => "Nhìn sa hình: vạch kẻ đường, biển báo, vị trí…\nXe nào được quay đầu? Quay đầu ở đâu?\nMỗi câu đúng: 1 điểm.",
        ]);

        // (vừa phải)
        $this->q($r, 'choice', 'Vạch giữa đường là vạch vàng LIỀN, không có biển cấm quay đầu. Xe đỏ có được quay đầu như hình không?', [
            'image' => 'signs/qd-vach-lien.svg', 'time_limit' => 20,
            'options' => [
                'Được, vì không có biển cấm quay đầu',
                'Được, nếu bật xi nhan và đường vắng',
                'Không được, vì phải cắt qua vạch liền',
                'Chỉ xe máy được, ô tô thì không',
            ],
            'answer' => 'C',
            'explanation' => 'Vạch liền giữa đường: không được lấn, đè hay cắt qua. Quay đầu tại đây buộc phải cắt qua vạch liền nên KHÔNG được quay đầu, dù không có biển cấm. Nếu là vạch ĐỨT (và không phải nơi cấm quay đầu) thì được quay đầu khi đảm bảo an toàn.',
        ]);

        $this->q($r, 'choice', 'Giữa đường là vạch đôi: một vạch ĐỨT, một vạch LIỀN. Xe nào được quay đầu như hình?', [
            'image' => 'signs/qd-vach-doi.svg', 'time_limit' => 25,
            'options' => [
                'Cả xe 1 và xe 2',
                'Chỉ xe 1',
                'Chỉ xe 2',
                'Không xe nào được',
            ],
            'answer' => 'B',
            'explanation' => 'Vạch đôi gồm 1 vạch đứt và 1 vạch liền: xe ở phía vạch ĐỨT được cắt qua; xe ở phía vạch LIỀN không được. Xe 1 nằm sát vạch đứt nên được quay đầu, xe 2 nằm sát vạch liền nên không được.',
        ]);

        $this->q($r, 'choice', 'Trên đoạn đường này (vạch giữa đường nét đứt, không có biển cấm), xe được phép quay đầu ở vị trí nào?', [
            'image' => 'signs/qd-vi-tri.svg', 'time_limit' => 25,
            'options' => [
                'Vị trí 1 và 3',
                'Vị trí 2 và 3',
                'Cả 3 vị trí',
                'Chỉ vị trí 3',
            ],
            'answer' => 'D',
            'explanation' => 'Không được quay đầu xe ở phần đường dành cho người đi bộ qua đường (vị trí 1) và trên cầu (vị trí 2). Nơi đường giao nhau (ngã ba, vị trí 3) là nơi được quay đầu nếu không có biển cấm.',
        ]);

        // (vừa phải)
        $this->q($r, 'choice', 'Đoạn đường có đặt biển này. Người đi XE MÁY có được quay đầu không?', [
            'image' => 'signs/cam-o-to-quay-dau.svg', 'time_limit' => 20,
            'options' => [
                'Không, biển cấm quay đầu áp dụng cho mọi loại xe',
                'Được, biển này chỉ cấm ô tô quay đầu',
                'Chỉ được quay đầu khi không có ô tô',
                'Chỉ xe ưu tiên mới được quay đầu',
            ],
            'answer' => 'B',
            'explanation' => 'Biển "Cấm ô tô quay đầu xe" (có hình ô tô) chỉ cấm ô tô; xe máy và các xe khác vẫn được quay đầu. Biển "Cấm quay đầu xe" (chỉ có mũi tên, không có hình xe) mới cấm tất cả các loại xe.',
        ]);

        $this->q($r, 'truefalse', 'Xe đang ở làn có vạch mũi tên RẼ TRÁI (không có biển cấm quay đầu) thì được phép quay đầu xe tại ngã tư phía trước.', [
            'image' => 'signs/qd-mui-ten-re-trai.svg', 'time_limit' => 20,
            'answer' => 'true',
            'explanation' => 'ĐÚNG. Theo quy chuẩn báo hiệu đường bộ, làn có mũi tên chỉ hướng rẽ trái thì xe được phép quay đầu để chuyển hướng ngược lại, nếu không có biển cấm quay đầu. Làn chỉ có mũi tên đi thẳng thì không được rẽ trái hay quay đầu.',
        ]);

        $this->q($r, 'essay', 'TỰ LUẬN: Kể 3 nơi KHÔNG được quay đầu xe (dù không có biển cấm).', [
            'time_limit' => 60,
            'answer' => 'Phần đường dành cho người đi bộ qua đường · Trên cầu, đầu cầu, gầm cầu vượt · Ngầm, hầm đường bộ · Nơi đường bộ giao nhau với đường sắt · Đường hẹp, đường dốc, đoạn cong khuất tầm nhìn · Đường cao tốc',
            'rubric' => [
                ['text' => 'Nơi thứ 1 đúng', 'points' => 1],
                ['text' => 'Nơi thứ 2 đúng', 'points' => 1],
                ['text' => 'Nơi thứ 3 đúng', 'points' => 1],
            ],
            'explanation' => 'Quay đầu xe phải giảm tốc độ, có báo hiệu, quan sát và nhường đường cho người đi bộ, xe khác; chỉ quay đầu ở nơi được phép.',
        ]);
    }
}
