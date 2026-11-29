<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Các vòng chơi (Vòng 1, 2, 3...)
        Schema::create('rounds', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('position')->default(1);   // thứ tự vòng
            $table->string('title');                            // "Vòng 1 - Biển báo"
            $table->text('description')->nullable();            // luật chơi hiển thị trên màn chiếu
            $table->timestamps();
        });

        // Câu hỏi
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('round_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(1);   // thứ tự trong vòng
            // choice = trắc nghiệm ABCD | truefalse = Đúng/Sai | essay = tự luận | order = xếp thứ tự
            $table->string('type');
            $table->text('content');                            // nội dung câu hỏi
            $table->string('image')->nullable();                // đường dẫn ảnh (public/uploads/...)
            $table->boolean('blur_reveal')->default(false);     // ảnh mờ rồi rõ dần theo thời gian
            $table->json('options')->nullable();                // các lựa chọn (choice) hoặc các mục cần xếp (order)
            $table->text('answer')->nullable();                 // đáp án: "B" | "true" | "2,1,3" | gợi ý chấm tự luận
            $table->text('explanation')->nullable();            // giải thích sau khi công bố
            $table->unsignedInteger('points')->default(1);      // điểm tối đa
            $table->unsignedInteger('time_limit')->default(20); // giây
            $table->timestamps();
        });

        // Các đội chơi
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color')->default('#3b82f6');
            $table->integer('bonus')->default(0);                // điểm MC cộng/trừ thêm bằng tay
            $table->timestamps();
        });

        // Câu trả lời của từng đội cho từng câu
        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->text('content');
            $table->integer('points_awarded')->nullable();      // null = chưa chấm
            $table->timestamps();
            $table->unique(['question_id', 'team_id']);
        });

        // Trạng thái game hiện tại (chỉ có 1 dòng)
        Schema::create('game_states', function (Blueprint $table) {
            $table->id();
            // lobby = chờ | round_intro = giới thiệu vòng | question = đang hỏi
            // reveal = công bố đáp án | scoreboard = bảng điểm | end = kết thúc
            $table->string('phase')->default('lobby');
            $table->foreignId('round_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('question_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('question_started_at')->nullable();
            $table->unsignedInteger('version')->default(0);     // tăng mỗi lần đổi trạng thái
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_states');
        Schema::dropIfExists('answers');
        Schema::dropIfExists('teams');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('rounds');
    }
};
