<?php
require_once __DIR__ . '/_init.php';
$admin = require_login();
$pdo = db();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $old = $_POST['old'] ?? '';
    $new = $_POST['new'] ?? '';
    $again = $_POST['again'] ?? '';
    $st = $pdo->prepare('SELECT mat_khau FROM quan_tri WHERE id = ?');
    $st->execute([$admin['id']]);
    if (!password_verify($old, (string) $st->fetchColumn())) $errors[] = 'Mật khẩu hiện tại không đúng.';
    if (mb_strlen($new) < 6) $errors[] = 'Mật khẩu mới cần ít nhất 6 ký tự.';
    if ($new !== $again) $errors[] = 'Hai lần nhập mật khẩu mới không giống nhau.';
    if (!$errors) {
        $pdo->prepare('UPDATE quan_tri SET mat_khau = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
        flash('Đã đổi mật khẩu.');
        redirect('doi-mat-khau.php');
    }
}
page_top('Đổi mật khẩu', 'mk');
?>
<?php foreach ($errors as $e): ?><div class="flash err"><?= h($e) ?></div><?php endforeach; ?>
<form method="post" class="card form narrow">
  <?= csrf_field() ?>
  <p class="muted">Tài khoản: <b><?= h($admin['user']) ?></b></p>
  <label>Mật khẩu hiện tại<input type="password" name="old" required></label>
  <label>Mật khẩu mới<input type="password" name="new" required minlength="6"></label>
  <label>Nhập lại mật khẩu mới<input type="password" name="again" required minlength="6"></label>
  <p><button class="btn" type="submit">Đổi mật khẩu</button></p>
</form>
<?php page_bottom();
