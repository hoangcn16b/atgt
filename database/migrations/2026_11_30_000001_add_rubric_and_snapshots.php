<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            // Tiêu chí chấm tự luận: [{"text": "Nêu được dừng hẳn", "points": 1}, ...]
            $table->json('rubric')->nullable()->after('answer');
            // Bật/tắt câu hỏi: câu tắt sẽ không xuất hiện khi chơi (không cần xóa)
            $table->boolean('enabled')->default(true)->after('position');
        });

        Schema::table('answers', function (Blueprint $table) {
            // Các tiêu chí MC đã tích cho câu tự luận: [0, 2] = tiêu chí 1 và 3
            $table->json('rubric_checked')->nullable()->after('content');
            // Điểm MC cộng/trừ thêm cho câu trả lời này (ngoài tiêu chí)
            $table->integer('extra_points')->default(0)->after('rubric_checked');
        });

        // Ảnh chụp tiến trình game, dùng để Hoàn tác / khôi phục khi có sự cố
        Schema::create('snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->longText('data');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('snapshots');
        Schema::table('answers', fn (Blueprint $t) => $t->dropColumn(['rubric_checked', 'extra_points']));
        Schema::table('questions', fn (Blueprint $t) => $t->dropColumn(['rubric', 'enabled']));
    }
};
