# Cổng đăng ký học Codestar

Ứng dụng PHP thuần lưu đơn đăng ký trong `data/students.json`, không dùng framework hoặc cơ sở dữ liệu.

Giao diện các trang dùng chung `templates/header.php` và `templates/footer.php`; tiêu đề từng trang được truyền qua biến `$pageTitle`.

## Cách chạy ứng dụng

1. Cài PHP 8.1 trở lên và bật hai extension `mbstring` và `fileinfo`. Kiểm tra trong PowerShell:

   ```powershell
   php -v
   php -m | findstr /I "mbstring fileinfo"
   ```

   Nếu thiếu extension, chạy `php --ini` để tìm `php.ini`, bật `extension=mbstring` và `extension=fileinfo`, rồi mở terminal mới.

2. Mở terminal tại thư mục gốc dự án. Bảo đảm PHP có quyền ghi vào `data/` và `uploads/`. Tệp `data/students.json` sẽ được tự tạo nếu chưa có.

3. Khởi động máy chủ PHP dùng cho phát triển:

   ```powershell
   php -S 127.0.0.1:8000
   ```

4. Mở [http://127.0.0.1:8000](http://127.0.0.1:8000) trong trình duyệt. Dừng máy chủ bằng `Ctrl+C`.

Tài khoản quản trị mặc định: `admin@codestar.vn` / `admin123`.

Ảnh được phân phối qua `image.php`, chỉ quản trị viên hoặc chính học viên sở hữu đơn mới xem được. `.htaccess` trong `uploads/` chặn truy cập trực tiếp và thực thi script trên Apache. Máy chủ PHP tích hợp bỏ qua `.htaccess`, vì vậy chỉ dùng nó để phát triển cục bộ; khi triển khai, hãy cấu hình web server để chặn truy cập trực tiếp vào `uploads/`.

## Ba lỗ hổng bảo mật đã chặn

1. **XSS – chèn mã vào trang:** Người dùng có thể nhập nội dung giống mã HTML hoặc JavaScript. Trước khi hiện nội dung đó lên trang, hàm `e()` trong `lib/helpers.php` biến các ký tự đặc biệt thành văn bản thường. Vì vậy, mã do người dùng nhập không bị trình duyệt chạy.
2. **CSRF – giả mạo thao tác gửi form:** Một trang lạ có thể tìm cách khiến trình duyệt gửi form thay cho bạn. Mỗi form có một mã bảo vệ riêng gắn với phiên đăng nhập; máy chủ kiểm tra mã này bằng `hash_equals()` trước khi nhận mọi yêu cầu POST.
3. **Upload file nguy hiểm:** Kẻ xấu có thể đổi tên một chương trình thành ảnh để tải lên. Dự án kiểm tra loại ảnh thật, chỉ nhận JPEG/PNG/WebP và giới hạn 2MB; ảnh được đổi sang tên ngẫu nhiên. Thư mục upload chặn truy cập trực tiếp và chạy mã; ảnh chỉ được xem qua `image.php` sau khi kiểm tra quyền.

Mật khẩu học viên được lưu bằng `password_hash()` và kiểm tra bằng `password_verify()`. File JSON được đọc/ghi với `JSON_THROW_ON_ERROR`; các thao tác đồng bộ dùng khóa file và ghi bằng `file_put_contents(..., LOCK_EX)`.
