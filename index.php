<?php
// =============================================================
// TRANG CHỦ BẢN ĐỘNG
// Lấy danh sách nơi lưu trú từ cơ sở dữ liệu MySQL rồi gửi kèm trang index.html.
// Nếu chưa kết nối được CSDL, trang vẫn hiện bản tĩnh (dữ liệu có sẵn trong script.js).
// =============================================================
require_once __DIR__ . '/api/db.php';

$html = file_get_contents(__DIR__ . '/index.html');

try {
    $data = load_site_data();
    $data['api'] = 'api/';
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    $inject = "<script>window.DB_DATA = $json;</script>\n";
} catch (Throwable $e) {
    // Không có CSDL: ghi chú cho người làm web, người xem vẫn dùng được bản tĩnh.
    $inject = "<!-- Chưa kết nối được CSDL: " . htmlspecialchars($e->getMessage()) . " -->\n";
}

$html = str_replace('<script src="script.js"></script>', $inject . '<script src="script.js"></script>', $html);
header('Content-Type: text/html; charset=utf-8');
echo $html;
