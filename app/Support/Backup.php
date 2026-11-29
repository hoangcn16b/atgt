<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Sao lưu / khôi phục toàn bộ dữ liệu game (câu hỏi, đội, câu trả lời, tiến trình).
 *
 * Mỗi bản sao lưu là 1 file SQLite trong storage/app/backups/.
 * - Tự động sao lưu trước khi: xóa câu hỏi/vòng/đội, chơi lại từ đầu, khôi phục, nhập file .sql
 * - Có thể tạo / tải về / khôi phục trên trang /admin/backups
 */
class Backup
{
    /** Các bảng được sao lưu & khôi phục (bảng cha trước bảng con) */
    public const TABLES = ['rounds', 'questions', 'teams', 'answers', 'game_states'];

    /** Giữ lại tối đa bao nhiêu bản sao lưu tự động */
    public const KEEP_AUTO = 30;

    public static function dir(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir;
    }

    /**
     * Tạo bản sao lưu. $reason sẽ nằm trong tên file, ví dụ "truoc-khi-xoa-cau-hoi".
     * Trả về tên file.
     */
    public static function create(string $reason = 'thu-cong', bool $auto = false): string
    {
        $name = now()->format('Y-m-d_His').'_'.($auto ? 'auto_' : '').self::slug($reason).'.sqlite';
        $path = self::dir().DIRECTORY_SEPARATOR.$name;

        // VACUUM INTO: SQLite tự tạo bản sao an toàn kể cả khi server đang chạy
        DB::statement('VACUUM INTO ?', [$path]);

        if ($auto) {
            self::pruneAuto();
        }

        return $name;
    }

    /** Danh sách bản sao lưu, mới nhất trước. */
    public static function all(): array
    {
        $files = glob(self::dir().DIRECTORY_SEPARATOR.'*.sqlite') ?: [];
        rsort($files);

        return array_map(fn ($f) => [
            'name' => basename($f),
            'size' => filesize($f),
            'time' => date('d/m/Y H:i:s', filemtime($f)),
            'auto' => str_contains(basename($f), '_auto_'),
        ], $files);
    }

    /** Đường dẫn đầy đủ của 1 bản sao lưu (chặn tên file lạ). */
    public static function path(string $name): string
    {
        if (! preg_match('/^[\w\-]+\.sqlite$/', $name) || ! file_exists(self::dir().DIRECTORY_SEPARATOR.$name)) {
            abort(404, 'Không tìm thấy bản sao lưu');
        }

        return self::dir().DIRECTORY_SEPARATOR.$name;
    }

    /**
     * Khôi phục dữ liệu từ bản sao lưu.
     * Tự động sao lưu dữ liệu hiện tại trước, để có thể quay lại nếu khôi phục nhầm.
     */
    public static function restore(string $name): void
    {
        $path = self::path($name);
        self::create('truoc-khi-khoi-phuc', true);

        DB::statement('ATTACH DATABASE ? AS bk', [$path]);

        try {
            DB::statement('PRAGMA foreign_keys = OFF');
            DB::transaction(function () {
                foreach (array_reverse(self::TABLES) as $table) {
                    DB::statement("DELETE FROM main.\"$table\"");
                }
                foreach (self::TABLES as $table) {
                    // Chỉ copy các cột có ở cả 2 bên (phòng khi bản sao lưu cũ thiếu cột mới)
                    $cols = array_intersect(self::columns('main', $table), self::columns('bk', $table));
                    if (! $cols) {
                        continue;
                    }
                    $list = implode(', ', array_map(fn ($c) => "\"$c\"", $cols));
                    DB::statement("INSERT INTO main.\"$table\" ($list) SELECT $list FROM bk.\"$table\"");
                }
            });
        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
            DB::statement('DETACH DATABASE bk');
        }
    }

    public static function delete(string $name): void
    {
        @unlink(self::path($name));
    }

    private static function columns(string $schema, string $table): array
    {
        return array_map(fn ($c) => $c->name, DB::select("PRAGMA $schema.table_info(\"$table\")"));
    }

    private static function pruneAuto(): void
    {
        $auto = array_values(array_filter(self::all(), fn ($b) => $b['auto']));
        foreach (array_slice($auto, self::KEEP_AUTO) as $old) {
            @unlink(self::dir().DIRECTORY_SEPARATOR.$old['name']);
        }
    }

    private static function slug(string $text): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(\Illuminate\Support\Str::ascii($text))), '-') ?: 'backup';
    }
}
