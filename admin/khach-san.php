<?php
require_once __DIR__ . '/_init.php';
require_login();
$pdo = db();

// Ẩn / hiện / xóa nơi lưu trú
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $do = $_POST['do'] ?? '';
    if ($do === 'an' || $do === 'hien') {
        $pdo->prepare('UPDATE khach_san SET hien_thi = ? WHERE id = ?')->execute([$do === 'hien' ? 1 : 0, $id]);
        flash($do === 'hien' ? 'Đã cho hiện lại trên website.' : 'Đã ẩn khỏi website.');
    } elseif ($do === 'xoa') {
        $used = $pdo->prepare('SELECT COUNT(*) FROM phieu_dat_phong WHERE khach_san_id = ?');
        $used->execute([$id]);
        if ($used->fetchColumn() > 0) {
            flash('Nơi này đã có phiếu đặt phòng nên không xóa được. Hãy dùng nút "Ẩn" thay thế.', 'err');
        } else {
            $pdo->prepare('DELETE FROM khach_san WHERE id = ?')->execute([$id]);
            flash('Đã xóa nơi lưu trú.');
        }
    }
    redirect('khach-san.php?' . http_build_query(['q' => $_POST['q'] ?? '', 'vung' => $_POST['vung'] ?? '']));
}

$q = trim($_GET['q'] ?? '');
$vung = $_GET['vung'] ?? '';
$where = [];
$args = [];
if ($q !== '') { $where[] = '(k.ten LIKE ? OR k.dia_chi LIKE ? OR x.ten LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
if (isset(VUNG[$vung])) { $where[] = 'x.vung = ?'; $args[] = $vung; }
$st = $pdo->prepare('SELECT k.*, x.ten AS xa, x.vung FROM khach_san k JOIN xa_phuong x ON x.id = k.xa_phuong_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY x.thu_tu, k.id');
$st->execute($args);
$rows = $st->fetchAll();

page_top('Nơi lưu trú', 'ks');
?>
<div class="toolbar">
  <form class="search">
    <input name="q" value="<?= h($q) ?>" placeholder="Tìm theo tên, địa chỉ, xã/phường…">
    <select name="vung"><option value="">Tất cả vùng</option><?php foreach (VUNG as $k => $v): ?><option value="<?= $k ?>" <?= $vung === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
    <button class="btn sm">Lọc</button>
  </form>
  <a class="btn" href="sua-khach-san.php">+ Thêm nơi lưu trú</a>
</div>

<div class="card">
<p class="muted">Đang hiển thị <?= count($rows) ?> nơi lưu trú.</p>
<table>
  <thead><tr><th>#</th><th>Tên</th><th>Loại</th><th>Sao</th><th>Xã/phường</th><th>Giá tham khảo</th><th>Trạng thái</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $k): ?>
    <tr class="<?= $k['hien_thi'] ? '' : 'hidden-row' ?>">
      <td><?= (int) $k['id'] ?></td>
      <td><b><?= h($k['ten']) ?></b><br><span class="muted"><?= h($k['dia_chi']) ?> · <?= h($k['dien_thoai']) ?></span></td>
      <td><?= h(LOAI[$k['loai_hinh']] ?? $k['loai_hinh']) ?></td>
      <td><?= $k['hang_sao'] ? (int) $k['hang_sao'] . '★' : '–' ?></td>
      <td><?= h($k['xa']) ?><br><span class="muted"><?= h(VUNG[$k['vung']] ?? '') ?></span></td>
      <td><?= money((int) $k['gia']) ?></td>
      <td><?= $k['hien_thi'] ? '<span class="tag ok">Đang hiện</span>' : '<span class="tag huy">Đang ẩn</span>' ?></td>
      <td class="acts">
        <a class="btn sm ghost" href="sua-khach-san.php?id=<?= (int) $k['id'] ?>">Sửa</a>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $k['id'] ?>"><input type="hidden" name="q" value="<?= h($q) ?>"><input type="hidden" name="vung" value="<?= h($vung) ?>">
          <?php if ($k['hien_thi']): ?><button class="btn sm ghost" name="do" value="an">Ẩn</button><?php else: ?><button class="btn sm" name="do" value="hien">Hiện</button><?php endif; ?>
          <button class="btn sm red" name="do" value="xoa" onclick="return confirm('Xóa hẳn nơi lưu trú này?')">Xóa</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php page_bottom();
