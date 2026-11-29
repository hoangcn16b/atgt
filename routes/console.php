<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Sao lưu / khôi phục dữ liệu game ra file .sql
|--------------------------------------------------------------------------
| Xuất:     php artisan db:export            -> database/atgt.sql
| Nhập lại: php artisan db:import            <- database/atgt.sql
| (có thể chỉ định file khác: php artisan db:export database/ban-sao.sql)
*/

// Các bảng của trò chơi, theo thứ tự (bảng cha trước bảng con)
const GAME_TABLES = ['rounds', 'questions', 'teams', 'answers', 'game_states'];

Artisan::command('db:export {file=database/atgt.sql}', function (string $file) {
    $pdo = DB::connection()->getPdo();
    $lines = [
        '-- Dữ liệu trò chơi An Toàn Giao Thông',
        '-- Xuất lúc: '.now()->format('Y-m-d H:i:s'),
        '-- Nhập lại bằng lệnh: php artisan db:import',
        '',
        'PRAGMA foreign_keys = OFF;',
        'BEGIN TRANSACTION;',
        '',
    ];

    foreach (GAME_TABLES as $table) {
        // Cấu trúc bảng
        $schema = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$table]);
        $lines[] = "-- ===== Bảng: $table =====";
        $lines[] = "DROP TABLE IF EXISTS \"$table\";";
        $lines[] = $schema->sql.';';

        // Dữ liệu. File .sql chỉ mang NỘI DUNG (vòng, câu hỏi, đội), không mang tiến trình chơi:
        // bỏ câu trả lời, game luôn bắt đầu ở phòng chờ.
        // (Muốn giữ cả tiến trình thì dùng Sao lưu ở trang /admin/backups)
        $rows = $table === 'answers' ? collect() : DB::table($table)->orderBy('id')->get();
        if ($table === 'game_states') {
            $rows = $rows->map(fn ($r) => (object) array_merge((array) $r, [
                'phase' => 'lobby', 'round_id' => null, 'question_id' => null, 'question_started_at' => null,
            ]));
        }
        foreach ($rows as $row) {
            $row = (array) $row;
            // Không xuất mã điện thoại đang giữ đội (sang máy khác các đội phải chọn lại)
            if ($table === 'teams') {
                $row['device_token'] = null;
                $row['device_seen_at'] = null;
            }
            $columns = implode(', ', array_map(fn ($c) => "\"$c\"", array_keys($row)));
            $values = implode(', ', array_map(
                fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? $v : $pdo->quote((string) $v)),
                array_values($row)
            ));
            $lines[] = "INSERT INTO \"$table\" ($columns) VALUES ($values);";
        }
        $lines[] = '';
    }

    $lines[] = 'COMMIT;';
    $lines[] = 'PRAGMA foreign_keys = ON;';

    file_put_contents(base_path($file), implode("\n", $lines)."\n");
    $this->info("Đã xuất dữ liệu ra $file");
})->purpose('Xuất dữ liệu game (vòng, câu hỏi, đội...) ra file .sql');

Artisan::command('db:import {file=database/atgt.sql}', function (string $file) {
    $path = base_path($file);
    if (! file_exists($path)) {
        $this->error("Không tìm thấy file $file");

        return 1;
    }

    if (! $this->confirm('Dữ liệu game hiện tại sẽ bị THAY THẾ bằng nội dung file. Tiếp tục?', true)) {
        return 0;
    }

    // Đảm bảo đủ các bảng (session, cache, snapshots...)
    $this->call('migrate', ['--force' => true]);

    // Sao lưu dữ liệu hiện tại trước khi thay thế (nếu đã có dữ liệu)
    if (DB::table('questions')->exists()) {
        $name = \App\Support\Backup::create('truoc-khi-nhap-sql', true);
        $this->line("Đã sao lưu dữ liệu cũ: storage/app/backups/$name");
    }

    DB::unprepared(file_get_contents($path));
    $this->info("Đã nhập dữ liệu từ $file");
})->purpose('Nhập dữ liệu game từ file .sql');
