<?php
require_once __DIR__ . '/_init.php';
require_login();
$pdo = db();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$areas = $pdo->query('SELECT id, ten, vung, vi_do, kinh_do FROM xa_phuong ORDER BY vung, ten')->fetchAll();

$ks = [
    'ten' => '', 'hang_sao' => 0, 'dien_thoai' => '', 'dia_chi' => '', 'xa_phuong_id' => 0, 'loai_hinh' => 'ks',
    'vi_do' => '', 'kinh_do' => '', 'gia' => 0, 'tien_ich' => '', 'mo_ta' => '', 'danh_gia' => '', 'loai_phong' => '',
    'nguon' => '', 'uu_tien' => 20, 'hien_thi' => 1,
];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM khach_san WHERE id = ?');
    $st->execute([$id]);
    $ks = $st->fetch();
    if (!$ks) { flash('Không tìm thấy nơi lưu trú.', 'err'); redirect('khach-san.php'); }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $in = [
        'ten' => clean($_POST['ten'] ?? '', 150),
        'hang_sao' => max(0, min(5, (int) ($_POST['hang_sao'] ?? 0))),
        'dien_thoai' => clean($_POST['dien_thoai'] ?? '', 60),
        'dia_chi' => clean($_POST['dia_chi'] ?? '', 200),
        'xa_phuong_id' => (int) ($_POST['xa_phuong_id'] ?? 0),
        'loai_hinh' => isset(LOAI[$_POST['loai_hinh'] ?? '']) ? $_POST['loai_hinh'] : 'ks',
        'vi_do' => trim($_POST['vi_do'] ?? ''),
        'kinh_do' => trim($_POST['kinh_do'] ?? ''),
        'gia' => max(0, (int) preg_replace('/\D/', '', $_POST['gia'] ?? '0')),
        'tien_ich' => implode(',', array_intersect(array_keys(TIEN_ICH), (array) ($_POST['tien_ich'] ?? []))),
        'mo_ta' => clean($_POST['mo_ta'] ?? '', 1000),
        'danh_gia' => clean($_POST['danh_gia'] ?? '', 100),
        'loai_phong' => implode('|', array_filter(array_map('trim', explode(',', clean($_POST['loai_phong'] ?? '', 255))))),
        'nguon' => clean($_POST['nguon'] ?? '', 255),
        'uu_tien' => (int) ($_POST['uu_tien'] ?? 20),
        'hien_thi' => isset($_POST['hien_thi']) ? 1 : 0,
    ];
    if ($in['ten'] === '') $errors[] = 'Chưa nhập tên nơi lưu trú.';
    $area = null;
    foreach ($areas as $a) if ((int) $a['id'] === $in['xa_phuong_id']) $area = $a;
    if (!$area) $errors[] = 'Chưa chọn xã, phường.';
    if ($in['vi_do'] !== '' && (!is_numeric($in['vi_do']) || !is_numeric($in['kinh_do']))) $errors[] = 'Tọa độ phải là số (ví dụ 10.2530 và 105.9720).';

    if (!$errors) {
        // Không nhập tọa độ thì lấy gần trung tâm xã/phường đã chọn
        if ($in['vi_do'] === '' || $in['kinh_do'] === '') {
            $in['vi_do'] = round($area['vi_do'] + (mt_rand(-40, 40) / 10000), 6);
            $in['kinh_do'] = round($area['kinh_do'] + (mt_rand(-40, 40) / 10000), 6);
        }
        $cols = array_keys($in);
        if ($id) {
            $sql = 'UPDATE khach_san SET ' . implode(', ', array_map(fn($c) => "$c = ?", $cols)) . ' WHERE id = ?';
            $pdo->prepare($sql)->execute([...array_values($in), $id]);
            flash('Đã lưu thay đổi cho "' . $in['ten'] . '".');
        } else {
            $sql = 'INSERT INTO khach_san (' . implode(', ', $cols) . ', ngay_tao) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ', ?)';
            $pdo->prepare($sql)->execute([...array_values($in), now()]);
            flash('Đã thêm "' . $in['ten'] . '". Nơi này sẽ hiện trên website ngay.');
        }
        redirect('khach-san.php');
    }
    $ks = array_merge($ks, $in);
}

$am = array_filter(explode(',', (string) $ks['tien_ich']));
page_top($id ? 'Sửa nơi lưu trú' : 'Thêm nơi lưu trú', 'ks');
?>
<p><a href="khach-san.php">← Danh sách nơi lưu trú</a></p>
<?php foreach ($errors as $e): ?><div class="flash err"><?= h($e) ?></div><?php endforeach; ?>
<form method="post" class="card form">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="row">
    <label class="w2">Tên nơi lưu trú *<input name="ten" required value="<?= h($ks['ten']) ?>"></label>
    <label>Loại hình<select name="loai_hinh"><?php foreach (LOAI as $k => $v): ?><option value="<?= $k ?>" <?= $ks['loai_hinh'] === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></label>
    <label>Hạng sao<select name="hang_sao"><?php for ($i = 0; $i <= 5; $i++): ?><option value="<?= $i ?>" <?= (int) $ks['hang_sao'] === $i ? 'selected' : '' ?>><?= $i ? "$i sao" : 'Chưa xếp hạng' ?></option><?php endfor; ?></select></label>
  </div>
  <div class="row">
    <label class="w2">Địa chỉ<input name="dia_chi" value="<?= h($ks['dia_chi']) ?>" placeholder="Số nhà, tên đường, ấp…"></label>
    <label class="w2">Xã, phường *<select name="xa_phuong_id" required><option value="">– Chọn xã, phường –</option>
      <?php $g = ''; foreach ($areas as $a): if ($a['vung'] !== $g) { if ($g) echo '</optgroup>'; $g = $a['vung']; echo '<optgroup label="' . h(VUNG[$g]) . '">'; } ?>
        <option value="<?= (int) $a['id'] ?>" <?= (int) $ks['xa_phuong_id'] === (int) $a['id'] ? 'selected' : '' ?>><?= h($a['ten']) ?></option>
      <?php endforeach; echo '</optgroup>'; ?></select></label>
  </div>
  <div class="row">
    <label>Điện thoại<input name="dien_thoai" value="<?= h($ks['dien_thoai']) ?>"></label>
    <label>Giá tham khảo / đêm (đồng)<input name="gia" inputmode="numeric" value="<?= (int) $ks['gia'] ?: '' ?>" placeholder="Để trống nếu chưa rõ"></label>
    <label>Vĩ độ<input name="vi_do" value="<?= h($ks['vi_do']) ?>" placeholder="Bỏ trống: lấy theo xã"></label>
    <label>Kinh độ<input name="kinh_do" value="<?= h($ks['kinh_do']) ?>" placeholder="Bỏ trống: lấy theo xã"></label>
  </div>
  <fieldset><legend>Tiện ích</legend>
    <?php foreach (TIEN_ICH as $k => $v): ?><label class="chk"><input type="checkbox" name="tien_ich[]" value="<?= $k ?>" <?= in_array($k, $am, true) ? 'checked' : '' ?>> <?= h($v) ?></label><?php endforeach; ?>
  </fieldset>
  <label>Mô tả ngắn<textarea name="mo_ta" rows="3"><?= h($ks['mo_ta']) ?></textarea></label>
  <div class="row">
    <label class="w2">Loại phòng (cách nhau bằng dấu phẩy)<input name="loai_phong" value="<?= h(str_replace('|', ', ', (string) $ks['loai_phong'])) ?>" placeholder="Phòng đôi, Phòng gia đình"></label>
    <label class="w2">Đánh giá<input name="danh_gia" value="<?= h($ks['danh_gia']) ?>" placeholder="Ví dụ: 8,5/10 · Booking (120 đánh giá)"></label>
  </div>
  <div class="row">
    <label class="w2">Nguồn thông tin<input name="nguon" value="<?= h($ks['nguon']) ?>"></label>
    <label>Thứ tự ưu tiên (số nhỏ hiện trước)<input name="uu_tien" type="number" value="<?= (int) $ks['uu_tien'] ?>"></label>
    <label class="chk big"><input type="checkbox" name="hien_thi" <?= $ks['hien_thi'] ? 'checked' : '' ?>> Hiện trên website</label>
  </div>
  <p><button class="btn" type="submit"><?= $id ? 'Lưu thay đổi' : 'Thêm nơi lưu trú' ?></button> <a class="btn ghost" href="khach-san.php">Hủy</a></p>
</form>
<?php page_bottom();
