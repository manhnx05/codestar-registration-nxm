# Cổng đăng ký học Codestar

Ứng dụng đăng ký học viết bằng PHP 8.1+, không dùng framework hoặc cơ sở dữ liệu. Đơn đăng ký được lưu trong file JSON; mã nguồn tổ chức theo OOP và Composer.

## Yêu cầu

- PHP 8.1 trở lên
- Composer 2
- Các PHP extension: `fileinfo`, `json`, `mbstring`, `openssl` và `zip`

Kiểm tra PHP và extension trong PowerShell:

```powershell
php -v
php -m | findstr /I "fileinfo json mbstring openssl zip"
composer --version
```

Nếu thiếu extension, chạy `php --ini` để tìm `php.ini`, bật extension tương ứng rồi mở terminal mới.

## Cài đặt và chạy

Mở PowerShell tại thư mục gốc dự án. Lần đầu cài đặt, tạo file cấu hình và cài các package:

```powershell
Copy-Item .env.example .env
composer install
```

Nếu đã có `.env`, không cần sao chép lại. File này chứa cấu hình Admin và môi trường chạy, không chia sẻ hoặc commit file đó. Bản cấu hình mẫu dùng tài khoản Admin `admin@codestar.vn` với mật khẩu `admin123`; hãy đổi mật khẩu trước khi triển khai.

Khởi động máy chủ PHP dành cho phát triển:

```powershell
php -S 127.0.0.1:8000 -t public
```

Mở <http://127.0.0.1:8000> trong trình duyệt. Dừng máy chủ bằng `Ctrl+C`.

PHP cần quyền ghi vào `data/`, `uploads/` và `logs/`. `data/students.json` được tạo khi ứng dụng cần đọc hoặc lưu dữ liệu; `logs/app.log` được Monolog tạo khi ghi log.

## Cấu trúc chính

```text
data/                         Dữ liệu học viên dạng JSON
logs/                         Log ứng dụng
uploads/                      Ảnh riêng tư, nằm ngoài web root
src/
  Exceptions/                 Exception nghiệp vụ và validation
  Models/                     Model Student
  Repositories/               Interface và JSON repository
  Services/                    Nghiệp vụ học viên và xác thực
  Support/                     CSRF, session, flash message, escape HTML
  bootstrap.php                Khởi tạo cấu hình, logger và dependency
public/                        Các trang web và entry point
templates/                     Header và footer dùng chung
```

## Kiến trúc OOP

- `StudentRepository` định nghĩa các thao tác đọc và lưu học viên; `JsonStudentRepository` triển khai chúng bằng file JSON.
- `StudentService` và `AuthService` nhận `StudentRepository` qua constructor (Dependency Injection), không tự phụ thuộc vào cách lưu dữ liệu.
- Khi chuyển sang MySQL, có thể thêm `PdoStudentRepository implements StudentRepository` và đổi implementation trong `src/bootstrap.php`; không cần sửa các service.
- `StudentService` phụ trách validate, upload, băm mật khẩu và lưu đơn. `AuthService` phụ trách đăng nhập, session và phân quyền.
- Exception nghiệp vụ được xử lý ở tầng public; Monolog ghi log vào `logs/app.log` và giao diện chỉ hiển thị thông báo phù hợp.

## Bảo mật

1. **XSS (Cross-Site Scripting):** Dữ liệu được escape trước khi đưa vào HTML bằng `Helpers::e()`, sử dụng `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`.
2. **CSRF (Cross-Site Request Forgery):** Token ngẫu nhiên được lưu trong session, gửi kèm form POST và xác thực bằng `hash_equals()` trước khi xử lý yêu cầu.
3. **Upload file độc hại:** Ứng dụng kiểm tra MIME thật bằng `finfo`, chỉ nhận JPEG/PNG/WebP, giới hạn 2MB và đặt tên file ngẫu nhiên. `uploads/` nằm ngoài web root; `.htaccess` cũng chặn thực thi script trên Apache. Ảnh chỉ được phân phối qua `public/image.php` sau khi kiểm tra quyền truy cập.

Mật khẩu học viên được lưu bằng `password_hash()` và kiểm tra bằng `password_verify()`. Khi đăng nhập, session ID được làm mới. Repository đọc/ghi JSON với `JSON_THROW_ON_ERROR` và dùng khóa file cùng `LOCK_EX` khi ghi.

Máy chủ PHP tích hợp chỉ phù hợp để phát triển cục bộ. Khi triển khai, hãy cấu hình web server, HTTPS, quyền truy cập file và mật khẩu Admin phù hợp với môi trường production.
