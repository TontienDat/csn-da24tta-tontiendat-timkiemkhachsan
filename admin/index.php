<?php
require_once __DIR__ . '/_init.php';
require_login();
$pdo = db();

$c = fn(string $sql) => (int) $pdo->query($sql)->fetchColumn();
$stats = [
    ['Nơi lưu trú đang hiển thị', $c('SELECT COUNT(*) FROM khach_san WHERE hien_thi = 1'), 'khach-san.php'],
    ['Phiếu chờ liên hệ', $c("SELECT COUNT(*) FROM phieu_dat_phong WHERE trang_thai = 'pending'"), 'phieu.php?tt=pending'],
    ['Phiếu đã xác nhận', $c("SELECT COUNT(*) FROM phieu_dat_phong WHERE trang_thai = 'ok'"), 'phieu.php?tt=ok'],
    ['Tin liên hệ chưa đọc', $c('SELECT COUNT(*) FROM lien_he WHERE da_doc = 0'), 'lien-he.php'],
];
$byRegion = $pdo->query('SELECT x.vung, COUNT(*) AS n FROM khach_san k JOIN xa_phuong x ON x.id = k.xa_phuong_id WHERE k.hien_thi = 1 GROUP BY x.vung')->fetchAll(PDO::FETCH_KEY_PAIR);
$latest = $pdo->query('SELECT p.ma_phieu, p.ho_ten, p.dien_thoai, p.ngay_nhan, p.ngay_tra, p.trang_thai, p.ngay_tao, k.ten AS ks
    FROM phieu_dat_phong p JOIN khach_san k ON k.id = p.khach_san_id ORDER BY p.id DESC LIMIT 6')->fetchAll();

page_top('Tổng quan', 'index');
?>
<div class="stats">
  <?php foreach ($stats as [$label, $n, $url]): ?>
    <a class="stat card" href="<?= h($url) ?>"><small><?= h($label) ?></small><b><?= $n ?></b></a>
  <?php endforeach; ?>
</div>

<div class="grid2">
  <section class="card">
    <h2>Phiếu đặt phòng mới nhất</h2>
    <?php if (!$latest): ?><p class="muted">Chưa có phiếu nào. Phiếu khách tạo trên website sẽ hiện ở đây.</p>
    <?php else: ?>
    <table><thead><tr><th>Mã</th><th>Nơi lưu trú</th><th>Khách</th><th>Ngày ở</th><th>Trạng thái</th></tr></thead><tbody>
    <?php foreach ($latest as $p): ?>
      <tr><td><b><?= h($p['ma_phieu']) ?></b></td><td><?= h($p['ks']) ?></td><td><?= h($p['ho_ten']) ?><br><span class="muted"><?= h($p['dien_thoai']) ?></span></td>
      <td><?= vn_date($p['ngay_nhan']) ?> → <?= vn_date($p['ngay_tra']) ?></td><td><span class="tag <?= h($p['trang_thai']) ?>"><?= h(TRANG_THAI[$p['trang_thai']] ?? $p['trang_thai']) ?></span></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <p><a href="phieu.php">Xem tất cả phiếu →</a></p>
    <?php endif; ?>
  </section>
  <section class="card">
    <h2>Nơi lưu trú theo vùng</h2>
    <?php $max = max($byRegion ?: [1]); foreach (VUNG as $k => $name): $n = (int) ($byRegion[$k] ?? 0); ?>
      <div class="bar"><span><?= h($name) ?></span><i style="width:<?= round($n / $max * 100) ?>%"></i><b><?= $n ?></b></div>
    <?php endforeach; ?>
    <p><a class="btn sm" href="sua-khach-san.php">+ Thêm nơi lưu trú</a></p>
  </section>
</div>
<?php page_bottom();
