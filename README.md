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

### Vào đội
- Mỗi đội chỉ dùng **1 điện thoại**: máy đầu tiên chọn đội sẽ **khóa** đội đó, máy khác không chọn được.
- Chỉ **đổi đội** được khi đang ở phòng chờ. Trò chơi bắt đầu rồi thì không đổi được (tránh nhảy sang trả lời giùm đội khác).
- Trang MC hiện trạng thái điện thoại từng đội (📱 đang kết nối / 📵 mất kết nối) và nút **🔓 Mở khóa** khi cần đổi máy.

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
| `/admin` | MC | Quản lý vòng, câu hỏi, đội; ước tính thời lượng |
| `/admin/backups` | MC | Sao lưu / khôi phục dữ liệu, xuất file `.sql` |

Mật khẩu vào `/host` và `/admin`: **`atgt2026`** (đổi ở dòng `HOST_PASSWORD` trong file `.env`).

Phím tắt trang MC: `→` hoặc `Space` = Tiếp, `←` = Lùi, `Ctrl+Z` = Hoàn tác.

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

| Việc | Lệnh / nơi làm |
|---|---|
| Xuất dữ liệu hiện tại ra `database/atgt.sql` | `php artisan db:export` hoặc nút trên `/admin/backups` |
| Nạp dữ liệu từ `database/atgt.sql` (tự sao lưu dữ liệu cũ trước) | `php artisan db:import` |
| Về bộ câu hỏi mẫu ban đầu (xóa hết dữ liệu đã sửa) | `php artisan migrate:fresh --seed` |

> ⚠️ Sau khi sửa câu hỏi trên `/admin`, nhớ **Xuất file .sql** rồi commit `database/atgt.sql` và thư mục
> `public/uploads/` (ảnh tự upload) để mang sang máy khác.

Các bảng:

| Bảng | Nội dung |
|---|---|
| `rounds` | Các vòng chơi (tên, luật chơi) |
| `questions` | Câu hỏi: dạng câu, nội dung, ảnh, lựa chọn, đáp án, giải thích, điểm, thời gian |
| `teams` | Các đội: tên, màu, điểm cộng/trừ tay |
| `answers` | Câu trả lời của từng đội cho từng câu + điểm được chấm |
| `game_states` | Game đang ở bước nào (1 dòng duy nhất) |
| `snapshots` | Ảnh chụp tiến trình game trước mỗi thao tác của MC (dùng cho Hoàn tác) |

## 6. Quản lý câu hỏi (trang `/admin`)

### Danh sách câu hỏi
- **⏱ Thời lượng dự kiến** của cả game và từng vòng, tính từ thời gian các câu đang bật.
  Màu xanh = trong khoảng 15–25 phút, vàng = ngắn quá, đỏ = dài quá.
- **▲▼** đổi thứ tự câu · **👁/🚫** bật/tắt câu (câu tắt không xuất hiện khi chơi, không cần xóa) ·
  **⧉** nhân bản · **✕** xóa (tự sao lưu trước khi xóa).

### Soạn một câu hỏi
Form chia 3 phần:
1. **Thông tin chung:** vòng, thứ tự, nội dung, ảnh (tùy chọn "ảnh mờ rõ dần" cho vòng biển báo), bật/tắt.
2. **Dạng câu hỏi & đáp án:**

   | Dạng | Cách nhập đáp án | Chấm |
   |---|---|---|
   | 🔤 Trắc nghiệm | Mỗi lựa chọn 1 ô (2–6 ô), tích ● vào đáp án đúng | Máy tự chấm |
   | ✅ Đúng / Sai | Bấm chọn ĐÚNG hoặc SAI | Máy tự chấm |
   | 🔢 Xếp thứ tự | Nhập các mục theo **đúng thứ tự** (▲▼ để đổi), khi chơi máy tự xáo trộn | Máy tự chấm (đúng hết mới có điểm) |
   | ✍️ Tự luận | Đáp án mẫu + **các tiêu chí chấm**, mỗi tiêu chí bao nhiêu điểm | MC chấm bằng cách tích tiêu chí |

3. **Thời gian & điểm:** thời gian trả lời (có nút chọn nhanh 10s…90s), điểm, giải thích sau khi công bố.

### Chấm câu tự luận theo tiêu chí
Khi soạn, nhập các tiêu chí, ví dụ câu "Gặp biển STOP phải làm gì?":

| Tiêu chí | Điểm |
|---|---|
| Nêu được phải dừng hẳn trước vạch | 1 |
| Nêu được quan sát / nhường đường rồi mới đi | 1 |

Điểm tối đa của câu = tổng các tiêu chí (tự tính).

Khi chơi, trên trang MC mỗi đội có danh sách tiêu chí. MC **tích ô** tiêu chí đội đạt, điểm tự cộng.
Có thêm nút **−/+** để cộng trừ thêm, và nút nhanh **0 điểm** / **Đạt hết**.
Chấm lại bao nhiêu lần cũng được, điểm luôn tính lại đúng.
Câu tự luận không nhập tiêu chí thì MC bấm thẳng số điểm.

Ảnh biển báo mẫu (SVG) ở `public/signs/`, ảnh tự upload lưu ở `public/uploads/`.

> Các mức phạt trong bộ câu hỏi mẫu lấy theo Nghị định 168/2024, nên đối chiếu lại với tài liệu workshop.

## 7. Xử lý sự cố & khôi phục

### Trong lúc chơi
| Sự cố | Cách xử lý |
|---|---|
| Bấm nhầm Tiếp / Lùi, chấm nhầm, cộng nhầm điểm | Bấm **↶ Hoàn tác** (hoặc `Ctrl+Z`) trên trang MC. Bấm nhiều lần để lùi nhiều thao tác. |
| Muốn quay về một thời điểm trước đó | Mở **🕘 Lịch sử / khôi phục** trên trang MC, bấm **Về đây** ở dòng mong muốn. Khôi phục nhầm thì bấm Hoàn tác. |
| Lỡ bấm "Chơi lại từ đầu" | Bấm **Hoàn tác**, điểm và câu trả lời trở lại. |
| Các đội chưa kịp trả lời | Bấm **+10s** để cộng thêm giờ (bấm nhiều lần được, kể cả khi đã hết giờ). Hoặc **⟳ Đếm lại** để đếm lại từ đầu (có hỏi xác nhận). |
| Các đội đã trả lời xong, không muốn chờ | Bấm **⏹ Hết giờ** (có hỏi xác nhận): khóa nhận đáp án ngay, rồi bấm Tiếp để công bố. |
| Phát hiện sai câu hỏi / đáp án / thời gian giữa chừng | Sửa ở `/admin`, lưu lại: màn chiếu và điện thoại **tự cập nhật** ngay. |
| Một màn hình bị đơ, hiển thị lạ | Bấm **⟳** trên điện thoại / **⟳ Tải lại** ở góc phải trên màn chiếu. Hoặc trên trang MC bấm **⟳ Tải lại mọi màn hình**. |
| Điện thoại một đội hết pin / hỏng | Trên trang MC bấm **🔓 Mở khóa** ở đội đó, rồi đội dùng máy khác quét QR chọn lại đội. Điểm và câu trả lời vẫn còn. |
| Điện thoại bị văng khỏi trình duyệt / tải lại trang | Mở lại link, máy tự vào lại đúng đội (không cần chọn lại). |
| Có người chọn nhầm đội | Trong phòng chờ: bấm **Đổi đội** trên điện thoại. Đã bắt đầu chơi: MC bấm **🔓 Mở khóa** đội đó. |
| Laptop tắt / lỡ đóng cửa sổ server | Chạy lại `start.bat`, mở lại các trang. Game tiếp tục **đúng bước đang dở**, điểm vẫn còn (lưu trong database). |
| Wifi hỏng, điện thoại không vào được | Phát hotspot từ laptop/điện thoại. Hoặc chơi "không điện thoại": màn chiếu vẫn chạy, các đội giơ tay trả lời, MC dùng nút **+/−** để cộng điểm. |

### Dữ liệu câu hỏi
- Trước mỗi lần **xóa câu hỏi / vòng / đội**, **chơi lại từ đầu**, **khôi phục**, **nhập file .sql**,
  hệ thống **tự sao lưu** (giữ 30 bản tự động gần nhất).
- Vào **`/admin/backups`** để tạo bản sao lưu thủ công, **khôi phục**, tải về hoặc xóa.
  Khôi phục cũng tự sao lưu dữ liệu hiện tại trước, nên khôi phục nhầm vẫn quay lại được.
- Bản sao lưu lưu ở `storage/app/backups/` (chỉ trên máy này, không lên git).
  Để mang sang máy khác, dùng **Xuất file .sql** rồi commit.
- File ảnh upload không bị xóa khi xóa câu hỏi, để khôi phục vẫn còn ảnh.

> 💡 Trước buổi workshop: tạo 1 bản sao lưu thủ công (ghi chú "truoc-workshop") và chơi thử 1 lượt.

## 8. Cấu trúc code

Laravel 13 + Blade + Tailwind (chạy offline) + JavaScript thuần. Không cần Node.js, không cần build.

| File | Nội dung |
|---|---|
| `routes/web.php` | Danh sách các trang |
| `routes/console.php` | Lệnh `db:export` / `db:import` |
| `app/Support/GameFlow.php` | Tiến trình game (các bước) và dữ liệu gửi cho màn hình |
| `app/Support/Network.php` | Dò IP mạng nội bộ để tạo mã QR |
| `app/Support/Backup.php` | Sao lưu / khôi phục database (file SQLite trong `storage/app/backups/`) |
| `app/Models/Snapshot.php` | Ảnh chụp tiến trình game cho Hoàn tác / Lịch sử |
| `app/Http/Controllers/` | Xử lý từng trang: `Play`, `Screen`, `Host`, `Admin`, `Question`, `Backup` |
| `app/Models/` | `Round`, `Question`, `Team`, `Answer`, `GameState`, `Snapshot` |
| `resources/views/` | Giao diện: `screen`, `host`, `play`, `admin/*` |
| `database/migrations/` | Cấu trúc bảng |
| `database/seeders/DatabaseSeeder.php` | Bộ câu hỏi mẫu |
| `database/atgt.sql` | Bản sao lưu dữ liệu |

Các màn hình tự cập nhật bằng cách hỏi server mỗi giây (polling), không cần WebSocket.
