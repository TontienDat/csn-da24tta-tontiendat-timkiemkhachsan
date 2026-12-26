<?php
require_once __DIR__ . '/_init.php';

if (!empty($_SESSION['admin'])) redirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $user = trim($_POST['user'] ?? '');
    $pass = $_POST['pass'] ?? '';
    $st = db()->prepare('SELECT id, ten_dang_nhap, mat_khau, ho_ten FROM quan_tri WHERE ten_dang_nhap = ?');
    $st->execute([$user]);
    $row = $st->fetch();
    if ($row && password_verify($pass, $row['mat_khau'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = ['id' => (int) $row['id'], 'user' => $row['ten_dang_nhap'], 'ho_ten' => $row['ho_ten']];
        redirect('index.php');
    }
    $error = 'Sai tên đăng nhập hoặc mật khẩu.';
}
?><!DOCTYPE html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Đăng nhập quản trị – Lưu trú Vĩnh Long</title><link rel="stylesheet" href="admin.css"></head>
<body class="login">
<form class="card loginbox" method="post">
  <div class="logo"><b>Lưu trú</b><small>Trang quản trị</small></div>
  <h1>Đăng nhập</h1>
  <?php if ($error): ?><div class="flash err"><?= h($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>Tên đăng nhập<input name="user" required autofocus value="<?= h($_POST['user'] ?? '') ?>"></label>
  <label>Mật khẩu<input name="pass" type="password" required></label>
  <button class="btn" type="submit">Đăng nhập</button>
  <p class="muted"><a href="../index.php">← Về trang chủ</a></p>
</form>
</body></html>
