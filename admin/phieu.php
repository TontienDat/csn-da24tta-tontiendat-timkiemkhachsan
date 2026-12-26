<?php
require_once __DIR__ . '/_init.php';
require_login();
$pdo = db();

// Xử lý nút: xác nhận / chuyển về chờ / hủy / xóa phiếu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $do = $_POST['do'] ?? '';
    if ($do === 'xoa') {
        $pdo->prepare('DELETE FROM phieu_dat_phong WHERE id = ?')->execute([$id]);
        flash('Đã xóa phiếu.');
    } elseif (isset(TRANG_THAI[$do])) {
        $pdo->prepare('UPDATE phieu_dat_phong SET trang_thai = ? WHERE id = ?')->execute([$do, $id]);
        flash('Đã chuyển phiếu sang "' . TRANG_THAI[$do] . '".');
    }
    redirect('phieu.php?' . http_build_query(['tt' => $_POST['tt'] ?? '', 'q' => $_POST['q'] ?? '']));
}

$tt = $_GET['tt'] ?? '';
$q = trim($_GET['q'] ?? '');
$where = [];
$args = [];
if (isset(TRANG_THAI[$tt])) { $where[] = 'p.trang_thai = ?'; $args[] = $tt; }
if ($q !== '') {
    $where[] = '(p.ma_phieu LIKE ? OR p.ho_ten LIKE ? OR p.dien_thoai LIKE ? OR k.ten LIKE ?)';
    array_push($args, "%$q%", "%$q%", "%$q%", "%$q%");
}
$sql = 'SELECT p.*, k.ten AS ks, k.dien_thoai AS ks_tel FROM phieu_dat_phong p JOIN khach_san k ON k.id = p.khach_san_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.id DESC';
$st = $pdo->prepare($sql);
$st->execute($args);
$rows = $st->fetchAll();
$count = $pdo->query('SELECT trang_thai, COUNT(*) FROM phieu_dat_phong GROUP BY trang_thai')->fetchAll(PDO::FETCH_KEY_PAIR);

page_top('Phiếu đặt phòng', 'phieu');
?>
<div class="toolbar">
  <div class="tabs">
    <a href="phieu.php" class="<?= $tt === '' ? 'on' : '' ?>">Tất cả (<?= array_sum($count) ?>)</a>
    <?php foreach (TRANG_THAI as $k => $v): ?>
      <a href="phieu.php?tt=<?= $k ?>" class="<?= $tt === $k ? 'on' : '' ?>"><?= h($v) ?> (<?= (int) ($count[$k] ?? 0) ?>)</a>
    <?php endforeach; ?>
  </div>
  <form class="search"><input type="hidden" name="tt" value="<?= h($tt) ?>"><input name="q" value="<?= h($q) ?>" placeholder="Tìm mã phiếu, tên khách, số điện thoại…"><button class="btn sm">Tìm</button></form>
</div>

<div class="card">
<?php if (!$rows): ?><p class="muted">Không có phiếu nào.</p><?php else: ?>
<table>
  <thead><tr><th>Mã phiếu</th><th>Nơi lưu trú</th><th>Khách hàng</th><th>Ngày ở</th><th>Tạm tính</th><th>Trạng thái</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $p): ?>
    <tr>
      <td><b><?= h($p['ma_phieu']) ?></b><br><span class="muted"><?= vn_date($p['ngay_tao']) ?></span></td>
      <td><?= h($p['ks']) ?><br><span class="muted"><?= h($p['ks_tel']) ?></span></td>
      <td><?= h($p['ho_ten']) ?><br><a href="tel:<?= h(preg_replace('/\s+/', '', $p['dien_thoai'])) ?>"><?= h($p['dien_thoai']) ?></a>
        <br><span class="muted"><?= h($p['so_khach']) ?></span><?= $p['ghi_chu'] !== '' ? '<br><i class="muted">“' . h($p['ghi_chu']) . '”</i>' : '' ?></td>
      <td><?= vn_date($p['ngay_nhan']) ?> → <?= vn_date($p['ngay_tra']) ?><br><span class="muted"><?= (int) $p['so_dem'] ?> đêm</span></td>
      <td><?= money((int) $p['tam_tinh']) ?></td>
      <td><span class="tag <?= h($p['trang_thai']) ?>"><?= h(TRANG_THAI[$p['trang_thai']] ?? $p['trang_thai']) ?></span></td>
      <td class="acts">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="tt" value="<?= h($tt) ?>"><input type="hidden" name="q" value="<?= h($q) ?>">
          <?php if ($p['trang_thai'] !== 'ok'): ?><button class="btn sm" name="do" value="ok">Xác nhận</button><?php endif; ?>
          <?php if ($p['trang_thai'] === 'ok'): ?><button class="btn sm ghost" name="do" value="pending">Chuyển về chờ</button><?php endif; ?>
          <?php if ($p['trang_thai'] !== 'huy'): ?><button class="btn sm ghost" name="do" value="huy">Hủy</button><?php endif; ?>
          <button class="btn sm red" name="do" value="xoa" onclick="return confirm('Xóa hẳn phiếu <?= h($p['ma_phieu']) ?>?')">Xóa</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</div>
<?php page_bottom();
