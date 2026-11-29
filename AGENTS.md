# Dự án: Trò chơi An Toàn Giao Thông (atgt)

Web app trò chơi dùng trong **workshop An toàn giao thông** nội bộ công ty (12–15 người, 3–4 đội, 15–25 phút).
Chạy trên 1 laptop qua mạng nội bộ; máy chiếu mở `/screen`, MC mở `/host`, mỗi đội dùng 1 điện thoại vào `/play`.
3 vòng: (1) Nhìn Biển Đoán Ý — biển báo, (2) Đúng Hay Sai — tình huống, (3) Ai Đi Trước — thứ tự ưu tiên.
Câu hỏi có 4 dạng: trắc nghiệm, đúng/sai, xếp thứ tự (máy tự chấm), tự luận (MC tự chấm).

**Đọc `README.md` để biết đầy đủ mô tả, cách cài và chạy.**

Quy ước khi sửa code:
- Người duy trì không biết Node.js: giữ Laravel + Blade + JavaScript thuần, Tailwind offline (`public/vendor/`). Không thêm bước build (Vite/npm).
- Database SQLite (`database/database.sqlite`, không lên git). Dữ liệu câu hỏi sao lưu ở `database/atgt.sql` (`php artisan db:export` / `db:import`).
- Đồng bộ thời gian thực bằng polling mỗi giây (không dùng WebSocket). Logic tiến trình game ở `app/Support/GameFlow.php`.
- Thao tác MC làm đổi game phải gọi `Snapshot::take()` trước (để Hoàn tác). Thao tác xóa dữ liệu phải gọi `Backup::create(..., true)` trước.
- Thêm cột/bảng mới: tạo migration mới, không sửa migration cũ. Sau khi đổi dữ liệu mẫu, chạy `php artisan db:export`.
- Comment và giao diện viết bằng tiếng Việt.

---

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
