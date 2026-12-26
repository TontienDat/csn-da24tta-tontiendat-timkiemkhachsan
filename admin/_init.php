<?php
// Phần dùng chung cho các trang quản trị: phiên đăng nhập, bảo vệ form, khung giao diện.
require_once __DIR__ . '/../api/db.php';

session_start();

const VUNG = ['vl' => 'Vĩnh Long', 'bt' => 'Bến Tre (cũ)', 'tv' => 'Trà Vinh (cũ)'];
const LOAI = ['ks' => 'Khách sạn', 'hs' => 'Homestay', 'nn' => 'Nhà nghỉ', 'rs' => 'Resort'];
const TIEN_ICH = ['pool' => 'Hồ bơi', 'spa' => 'Spa', 'gym' => 'Phòng gym', 'bf' => 'Ăn sáng', 'river' => 'View sông', 'park' => 'Đậu xe', 'rest' => 'Nhà hàng'];
const TRANG_THAI = ['pending' => 'Chờ liên hệ', 'ok' => 'Đã xác nhận', 'huy' => 'Đã hủy'];

// In chuỗi ra HTML an toàn (chống chèn mã)
function h($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

// Mọi form POST phải có mã csrf đúng, tránh bị trang khác giả mạo yêu cầu
function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Phiên làm việc đã hết hạn. Hãy tải lại trang và thử lại.');
    }
}

function require_login(): array
{
    if (empty($_SESSION['admin'])) {
        header('Location: login.php');
        exit;
    }
    return $_SESSION['admin'];
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = [$msg, $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function money(int $v): string
{
    return $v ? number_format($v, 0, ',', '.') . 'đ' : '–';
}

function vn_date(?string $d): string
{
    if (!$d) return '';
    $t = strtotime($d);
    return strlen($d) > 10 ? date('d/m/Y H:i', $t) : date('d/m/Y', $t);
}

function page_top(string $title, string $active): void
{
    $admin = $_SESSION['admin'] ?? null;
    $pdo = db();
    $newBk = (int) $pdo->query("SELECT COUNT(*) FROM phieu_dat_phong WHERE trang_thai = 'pending'")->fetchColumn();
    $newMsg = (int) $pdo->query('SELECT COUNT(*) FROM lien_he WHERE da_doc = 0')->fetchColumn();
    $menu = [
        'index' => ['index.php', 'Tổng quan', 0],
        'phieu' => ['phieu.php', 'Phiếu đặt phòng', $newBk],
        'ks' => ['khach-san.php', 'Nơi lưu trú', 0],
        'lienhe' => ['lien-he.php', 'Liên hệ', $newMsg],
        'mk' => ['doi-mat-khau.php', 'Đổi mật khẩu', 0],
    ];
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . h($title) . ' – Quản trị Lưu trú Vĩnh Long</title><link rel="stylesheet" href="admin.css"></head><body>';
    echo '<aside class="side"><a class="logo" href="index.php"><b>Lưu trú</b><small>Trang quản trị</small></a><nav>';
    foreach ($menu as $k => [$url, $label, $badge]) {
        echo '<a href="' . $url . '"' . ($k === $active ? ' class="on"' : '') . '>' . h($label) . ($badge ? ' <span class="badge">' . $badge . '</span>' : '') . '</a>';
    }
    echo '</nav><div class="me">' . h($admin['ho_ten'] ?? '') . '<br><a href="../index.php" target="_blank">Xem website ↗</a> · <a href="logout.php">Đăng xuất</a></div></aside>';
    echo '<main><h1>' . h($title) . '</h1>';
    if ($f = flash()) echo '<div class="flash ' . h($f[1]) . '">' . h($f[0]) . '</div>';
}

function page_bottom(): void
{
    echo '</main></body></html>';
}
