<?php
// =============================================================
// CẤU HÌNH KẾT NỐI CƠ SỞ DỮ LIỆU
// Mặc định của XAMPP: máy chủ localhost, tài khoản root, mật khẩu để trống.
// Nếu MySQL của bạn có mật khẩu thì sửa dòng DB_PASS bên dưới.
// =============================================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'khachsan_vinhlong');
define('DB_USER', 'root');
define('DB_PASS', '');

// Chuỗi kết nối PDO. Biến môi trường KS_DSN chỉ dùng khi chạy thử (không cần sửa).
define('DB_DSN', getenv('KS_DSN') ?: 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4');

date_default_timezone_set('Asia/Ho_Chi_Minh');
