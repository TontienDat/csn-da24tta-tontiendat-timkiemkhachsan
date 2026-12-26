<?php
// Kết nối CSDL bằng PDO và một số hàm dùng chung cho các API.
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        if (str_starts_with(DB_DSN, 'sqlite:')) {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }
    return $pdo;
}

// Trả kết quả dạng JSON rồi dừng.
function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Đọc dữ liệu JSON do trình duyệt gửi lên.
function read_json(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '[]', true);
    return is_array($data) ? $data : [];
}

// Cắt chuỗi gọn, tránh dữ liệu quá dài.
function clean(?string $s, int $max): string
{
    $s = trim((string) $s);
    return mb_substr($s, 0, $max);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

// Lấy danh sách xã/phường và nơi lưu trú đang hiển thị (dùng cho trang chủ).
function load_site_data(): array
{
    $pdo = db();
    $areas = $pdo->query('SELECT id, ten, vung, vi_do, kinh_do FROM xa_phuong ORDER BY thu_tu, id')->fetchAll();
    $hotels = $pdo->query(
        'SELECT k.id, k.ten, k.hang_sao, k.dien_thoai, k.dia_chi, x.ten AS xa_phuong, x.vung, k.loai_hinh,
                k.vi_do, k.kinh_do, k.gia, k.tien_ich, k.mo_ta, k.danh_gia, k.loai_phong, k.nguon, k.uu_tien
         FROM khach_san k JOIN xa_phuong x ON x.id = k.xa_phuong_id
         WHERE k.hien_thi = 1
         ORDER BY x.thu_tu, k.id'
    )->fetchAll();
    return ['areas' => $areas, 'hotels' => $hotels];
}
