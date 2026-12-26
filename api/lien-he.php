<?php
// API LIÊN HỆ: POST {ho_ten, lien_lac, chu_de, noi_dung} -> lưu vào bảng lien_he
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'loi' => 'Phương thức không hợp lệ.'], 405);

try {
    $in = read_json();
    $name = clean($in['ho_ten'] ?? '', 100);
    $contact = clean($in['lien_lac'] ?? '', 120);
    $topic = clean($in['chu_de'] ?? '', 100);
    $msg = clean($in['noi_dung'] ?? '', 2000);
    if ($name === '' || $contact === '' || $msg === '') {
        json_out(['ok' => false, 'loi' => 'Vui lòng nhập đủ họ tên, thông tin liên lạc và lời nhắn.'], 422);
    }
    $st = db()->prepare('INSERT INTO lien_he (ho_ten, lien_lac, chu_de, noi_dung, da_doc, ngay_tao) VALUES (?,?,?,?,0,?)');
    $st->execute([$name, $contact, $topic, $msg, now()]);
    json_out(['ok' => true]);
} catch (Throwable $e) {
    json_out(['ok' => false, 'loi' => 'Lỗi máy chủ: chưa gửi được tin nhắn.'], 500);
}
