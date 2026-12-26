<?php
require_once __DIR__ . '/_init.php';
require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $do = $_POST['do'] ?? '';
    if ($do === 'doc' || $do === 'chuadoc') {
        $pdo->prepare('UPDATE lien_he SET da_doc = ? WHERE id = ?')->execute([$do === 'doc' ? 1 : 0, $id]);
    } elseif ($do === 'xoa') {
        $pdo->prepare('DELETE FROM lien_he WHERE id = ?')->execute([$id]);
        flash('Đã xóa tin nhắn.');
    }
    redirect('lien-he.php');
}

$rows = $pdo->query('SELECT * FROM lien_he ORDER BY da_doc, id DESC')->fetchAll();
page_top('Tin nhắn liên hệ', 'lienhe');
?>
<?php if (!$rows): ?><div class="card"><p class="muted">Chưa có tin nhắn nào. Khách gửi từ mục “Liên hệ và hỗ trợ” trên website sẽ hiện ở đây.</p></div><?php endif; ?>
<div class="msgs">
<?php foreach ($rows as $m): ?>
  <article class="card msg <?= $m['da_doc'] ? '' : 'unread' ?>">
    <header><b><?= h($m['ho_ten']) ?></b> · <?= h($m['lien_lac']) ?><span class="muted"><?= vn_date($m['ngay_tao']) ?></span></header>
    <p class="topic"><?= h($m['chu_de']) ?></p>
    <p><?= nl2br(h($m['noi_dung'])) ?></p>
    <form method="post" class="acts"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
      <?php if ($m['da_doc']): ?><button class="btn sm ghost" name="do" value="chuadoc">Đánh dấu chưa đọc</button><?php else: ?><button class="btn sm" name="do" value="doc">Đánh dấu đã đọc</button><?php endif; ?>
      <button class="btn sm red" name="do" value="xoa" onclick="return confirm('Xóa tin nhắn này?')">Xóa</button>
    </form>
  </article>
<?php endforeach; ?>
</div>
<?php page_bottom();
