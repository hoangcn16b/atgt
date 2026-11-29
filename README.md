# atgt — Trò chơi An Toàn Giao Thông

Trò chơi tương tác dùng trong **workshop An toàn giao thông** nội bộ công ty.

## 1. Mô tả dự án

### Mục đích
Sau phần chia sẻ kiến thức của workshop, tổ chức một trò chơi ngắn để:
- Ôn lại kiến thức về **biển báo, quy tắc đi đường, thứ tự ưu tiên**.
- Tạo không khí vui vẻ, mọi người cùng tham gia, thảo luận theo đội.
- Nhắc lại các lỗi vi phạm thường gặp và mức phạt.

### Bối cảnh
| | |
|---|---|
| Số người | Khoảng 12–15 người, ngồi tại chỗ |
| Chia đội | 3–4 đội, mỗi đội 3–4 người |
| Thời lượng | 15–25 phút |
| Thiết bị | 1 laptop (chạy server + nối máy chiếu), mỗi đội 1 điện thoại |
| Mạng | Wifi nội bộ công ty (không cần internet) |
| Chấm điểm | Trắc nghiệm máy tự chấm, tự luận MC tự chấm |

### Cấu trúc trò chơi (3 vòng)

| Vòng | Tên | Nội dung | Dạng câu hỏi | Thời gian |
|---|---|---|---|---|
| 1 | **Nhìn Biển Đoán Ý** | Đoán ý nghĩa biển báo. Ảnh biển hiện mờ rồi rõ dần. | Trắc nghiệm A/B/C/D + 1 câu tự luận | ~5' |
| 2 | **Đúng Hay Sai?** | Các tình huống khi đi đường, chọn đúng/sai, kèm giải thích và mức phạt. | Đúng/Sai + 1 câu tự luận | ~6' |
| 3 | **Ai Đi Trước?** | Quy tắc nhường đường, thứ tự xe ưu tiên. Có câu ngôi sao điểm cao để lật kèo. | Trắc nghiệm, xếp thứ tự, tự luận | ~6' |

Mỗi vòng có một chất riêng: vòng 1 cần **phản xạ**, vòng 2 cần **hiểu luật**, vòng 3 cần **tư duy**.
Kết thúc có bảng điểm và màn hình vinh danh đội thắng.

### Diễn biến một câu hỏi
1. MC bấm **Tiếp**, câu hỏi hiện trên màn chiếu và trên điện thoại các đội, đồng hồ bắt đầu đếm.
2. Các đội bàn bạc rồi trả lời trên điện thoại (được đổi đáp án đến khi hết giờ).
3. MC bấm **Tiếp**, màn chiếu công bố đáp án, giải thích, và đội nào được bao nhiêu điểm.
4. Câu tự luận: câu trả lời các đội hiện trên trang MC, MC bấm số điểm để chấm.

## 2. Các màn hình

| Trang | Ai dùng | Chức năng |
|---|---|---|
| `/screen` | Máy chiếu | Mã QR vào chơi, câu hỏi, đồng hồ, đáp án, bảng điểm |
| `/host` | MC | Chuyển bước (Tiếp / Lùi / nhảy tới), xem đáp án, chấm tự luận, cộng/trừ điểm |
| `/play` | Điện thoại các đội | Chọn đội, trả lời câu hỏi, xem kết quả |
| `/admin` | MC | Thêm / sửa / xóa vòng, câu hỏi, đội; upload ảnh |

Mật khẩu vào `/host` và `/admin`: **`atgt2026`** (đổi ở dòng `HOST_PASSWORD` trong file `.env`).

Phím tắt trang MC: `→` hoặc `Space` = Tiếp, `←` = Lùi.

## 3. Cài đặt trên máy mới

**Yêu cầu:** PHP 8.2 trở lên (bật các extension `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`) và Composer.
Trên Windows có thể cài nhanh bằng [Laragon](https://laragon.org/download/), hoặc:
```powershell
winget install PHP.PHP.8.4
# Composer: tải tại https://getcomposer.org/download/
```
> Nếu cài PHP bằng winget: copy `php.ini-development` thành `php.ini` trong thư mục PHP, bỏ dấu `;` trước các dòng
> `extension_dir = "ext"`, các `extension=...` ở trên, và `zend_extension=opcache` (giúp chạy nhanh hơn).

**Các bước:**
```bash
git clone https://github.com/hoangcn16b/atgt.git
cd atgt
composer install
cp .env.example .env          # Windows CMD: copy .env.example .env
php artisan key:generate
php artisan migrate           # tạo database (file database/database.sqlite)
php artisan db:import         # nạp dữ liệu câu hỏi từ database/atgt.sql
```

## 4. Chạy trò chơi

- Windows: nhấp đúp **`start.bat`**
- Hoặc: `php artisan serve --host=0.0.0.0 --port=8000`

Lần đầu Windows hỏi *Allow access* thì bấm **Allow** (nếu không, điện thoại sẽ không vào được).

Sau đó mở `http://localhost:8000/screen` trên máy chiếu (bấm F11 toàn màn hình) và `http://localhost:8000/host` để điều khiển.
Người chơi quét mã QR trên màn chiếu.

### Nếu điện thoại không vào được
1. Điện thoại và laptop phải **cùng một mạng wifi**.
2. Kiểm tra Windows Firewall đã cho phép PHP (cổng 8000).
3. Một số wifi công ty/wifi khách chặn các máy kết nối với nhau. Khi đó hãy phát **hotspot từ laptop hoặc điện thoại**.
4. Nếu mã QR hiện sai IP (máy có nhiều card mạng), đặt `GAME_URL=http://<IP-đúng>:8000` trong file `.env`.

> 💡 Nên chạy thử bằng wifi công ty trước buổi workshop 1–2 ngày.

## 5. Dữ liệu & sao lưu

Database là **SQLite**: một file duy nhất `database/database.sqlite` (không đưa lên git).
Dữ liệu câu hỏi được sao lưu thành file **`database/atgt.sql`** (có trên git).

| Việc | Lệnh |
|---|---|
| Xuất dữ liệu hiện tại ra `database/atgt.sql` | `php artisan db:export` |
| Nạp dữ liệu từ `database/atgt.sql` | `php artisan db:import` |
| Về bộ câu hỏi mẫu ban đầu (xóa hết dữ liệu đã sửa) | `php artisan migrate:fresh --seed` |

> ⚠️ Sau khi sửa câu hỏi trên `/admin`, nhớ chạy `php artisan db:export` rồi commit file `database/atgt.sql`
> để mang sang máy khác.
> Ảnh tự upload nằm trong `public/uploads/` (không lên git), nhớ copy theo nếu cần.

Các bảng:

| Bảng | Nội dung |
|---|---|
| `rounds` | Các vòng chơi (tên, luật chơi) |
| `questions` | Câu hỏi: dạng câu, nội dung, ảnh, lựa chọn, đáp án, giải thích, điểm, thời gian |
| `teams` | Các đội: tên, màu, điểm cộng/trừ tay |
| `answers` | Câu trả lời của từng đội cho từng câu + điểm được chấm |
| `game_states` | Game đang ở bước nào (1 dòng duy nhất) |

## 6. Soạn câu hỏi (trang `/admin`)

| Dạng | Cách nhập | Chấm |
|---|---|---|
| Trắc nghiệm A/B/C/D | Mỗi dòng 1 lựa chọn (2–6 dòng), chọn đáp án đúng | Tự động |
| Đúng / Sai | Chọn đáp án ĐÚNG hoặc SAI | Tự động |
| Xếp thứ tự | Nhập các mục theo **đúng thứ tự**, máy tự xáo trộn khi hiển thị | Tự động (đúng hết mới có điểm) |
| Tự luận | Nhập gợi ý chấm (MC xem, công bố lên màn chiếu) | MC chấm tay |

Tùy chọn **"ảnh mờ rõ dần"** hợp với vòng đoán biển báo. Ảnh biển báo mẫu (SVG) ở `public/signs/`.

> Các mức phạt trong bộ câu hỏi mẫu lấy theo Nghị định 168/2024, nên đối chiếu lại với tài liệu workshop.

## 7. Cấu trúc code

Laravel 13 + Blade + Tailwind (chạy offline) + JavaScript thuần. Không cần Node.js, không cần build.

| File | Nội dung |
|---|---|
| `routes/web.php` | Danh sách các trang |
| `routes/console.php` | Lệnh `db:export` / `db:import` |
| `app/Support/GameFlow.php` | Tiến trình game (các bước) và dữ liệu gửi cho màn hình |
| `app/Support/Network.php` | Dò IP mạng nội bộ để tạo mã QR |
| `app/Http/Controllers/` | Xử lý từng trang: `Play`, `Screen`, `Host`, `Admin`, `Question` |
| `app/Models/` | `Round`, `Question`, `Team`, `Answer`, `GameState` |
| `resources/views/` | Giao diện: `screen`, `host`, `play`, `admin/*` |
| `database/migrations/` | Cấu trúc bảng |
| `database/seeders/DatabaseSeeder.php` | Bộ câu hỏi mẫu |
| `database/atgt.sql` | Bản sao lưu dữ liệu |

Các màn hình tự cập nhật bằng cách hỏi server mỗi giây (polling), không cần WebSocket.
