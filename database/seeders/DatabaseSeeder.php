<?php

namespace Database\Seeders;

use App\Models\GameState;
use App\Models\Team;
use Illuminate\Database\Seeder;

/**
 * Dữ liệu ban đầu: các đội + bộ câu hỏi (QuestionBankSeeder).
 * Chạy lại từ đầu (XÓA HẾT dữ liệu): php artisan migrate:fresh --seed
 * Chỉ thay bộ câu hỏi, giữ các đội:   php artisan db:seed --class=QuestionBankSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ===== Các đội =====
        Team::create(['name' => 'Đội Đèn Đỏ', 'color' => '#ef4444']);
        Team::create(['name' => 'Đội Đèn Vàng', 'color' => '#eab308']);
        Team::create(['name' => 'Đội Đèn Xanh', 'color' => '#22c55e']);
        Team::create(['name' => 'Đội Đèn Tím', 'color' => '#8b5cf6']);

        GameState::current();

        // ===== Vòng chơi + câu hỏi =====
        $this->call(QuestionBankSeeder::class);
    }
}
