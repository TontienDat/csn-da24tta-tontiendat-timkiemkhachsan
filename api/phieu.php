<?php
// =============================================================
// API PHIẾU ĐẶT PHÒNG
//   POST {action:"tao", ma, ksid, ho_ten, dien_thoai, so_khach, ngay_nhan, ngay_tra, ghi_chu}
//        -> lưu phiếu mới, trả về mã phiếu
//   POST {action:"trang_thai", ma, dien_thoai, trang_thai:"ok"|"pending"}
//   POST {action:"huy", ma, dien_thoai}
//        -> khách đổi trạng thái / hủy phiếu của chính mình (phải đúng số điện thoại)
//   GET  ?ma=VL123456,VL654321
//        -> trả trạng thái mới nhất của các phiếu (để trang "Phiếu của tôi" cập nhật)
// =============================================================
require_once __DIR__ . '/db.php';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $codes = array_filter(array_map('trim', explode(',', $_GET['ma'] ?? '')), fn($c) => preg_match('/^VL\d{6}$/', $c));
        $codes = array_slice(array_values(array_unique($codes)), 0, 50);
        if (!$codes) json_out(['ok' => true, 'phieu' => []]);
        $in = implode(',', array_fill(0, count($codes), '?'));
        $st = db()->prepare("SELECT ma_phieu, trang_thai FROM phieu_dat_phong WHERE ma_phieu IN ($in)");
        $st->execute($codes);
        json_out(['ok' => true, 'phieu' => $st->fetchAll()]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'loi' => 'Phương thức không hợp lệ.'], 405);

    $in = read_json();
    $action = $in['action'] ?? 'tao';

    if ($action === 'tao') {
        $ksid  = (int) ($in['ksid'] ?? 0);
        $name  = clean($in['ho_ten'] ?? '', 100);
        $phone = clean($in['dien_thoai'] ?? '', 30);
        $d1    = clean($in['ngay_nhan'] ?? '', 10);
        $d2    = clean($in['ngay_tra'] ?? '', 10);
        $guest = clean($in['so_khach'] ?? '', 40);
        $note  = clean($in['ghi_chu'] ?? '', 500);
        $ma    = clean($in['ma'] ?? '', 12);

        // Kiểm tra dữ liệu (giống kiểm tra trên trình duyệt, làm lại ở máy chủ cho chắc)
        $ok1 = DateTime::createFromFormat('Y-m-d', $d1);
        $ok2 = DateTime::createFromFormat('Y-m-d', $d2);
        if ($name === '') json_out(['ok' => false, 'loi' => 'Vui lòng nhập họ tên.'], 422);
        if (!preg_match('/^[0-9+\s().-]{8,}$/', $phone)) json_out(['ok' => false, 'loi' => 'Số điện thoại chưa đúng.'], 422);
        if (!$ok1 || !$ok2 || $ok1->format('Y-m-d') !== $d1 || $ok2->format('Y-m-d') !== $d2 || $d2 <= $d1) json_out(['ok' => false, 'loi' => 'Ngày nhận, ngày trả phòng chưa đúng.'], 422);

        $ks = db()->prepare('SELECT id, gia FROM khach_san WHERE id = ? AND hien_thi = 1');
        $ks->execute([$ksid]);
        $hotel = $ks->fetch();
        if (!$hotel) json_out(['ok' => false, 'loi' => 'Không tìm thấy nơi lưu trú.'], 404);

        $nights = (int) (new DateTime($d1))->diff(new DateTime($d2))->days;
        $total = (int) $hotel['gia'] * $nights;

        // Mã phiếu: dùng mã trình duyệt gửi lên nếu hợp lệ và chưa trùng, nếu không thì tạo mã mới
        $exists = db()->prepare('SELECT 1 FROM phieu_dat_phong WHERE ma_phieu = ?');
        if (!preg_match('/^VL\d{6}$/', $ma)) $ma = '';
        for ($i = 0; $i < 20; $i++) {
            if ($ma !== '') {
                $exists->execute([$ma]);
                if (!$exists->fetchColumn()) break;
            }
            $ma = 'VL' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        }

        $st = db()->prepare('INSERT INTO phieu_dat_phong
            (ma_phieu, khach_san_id, ho_ten, dien_thoai, so_khach, ngay_nhan, ngay_tra, so_dem, tam_tinh, ghi_chu, trang_thai, ngay_tao)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
        $st->execute([$ma, $ksid, $name, $phone, $guest, $d1, $d2, $nights, $total, $note, 'pending', now()]);
        json_out(['ok' => true, 'ma' => $ma, 'so_dem' => $nights, 'tam_tinh' => $total]);
    }

    if ($action === 'trang_thai' || $action === 'huy') {
        $ma = clean($in['ma'] ?? '', 12);
        $phone = clean($in['dien_thoai'] ?? '', 30);
        $new = $action === 'huy' ? 'huy' : (($in['trang_thai'] ?? '') === 'ok' ? 'ok' : 'pending');
        $st = db()->prepare('UPDATE phieu_dat_phong SET trang_thai = ? WHERE ma_phieu = ? AND dien_thoai = ? AND trang_thai <> ?');
        $st->execute([$new, $ma, $phone, 'huy']);
        if (!$st->rowCount()) json_out(['ok' => false, 'loi' => 'Không tìm thấy phiếu hoặc phiếu đã hủy.'], 404);
        json_out(['ok' => true, 'trang_thai' => $new]);
    }

    json_out(['ok' => false, 'loi' => 'Yêu cầu không hợp lệ.'], 400);
} catch (Throwable $e) {
    json_out(['ok' => false, 'loi' => 'Lỗi máy chủ: không lưu được dữ liệu.'], 500);
}
