<?php
/**
 * Jalankan file ini SEKALI lewat browser untuk membuat akun admin
 * pertama, misalnya: http://localhost/admin-barang/setup/buat_admin.php
 *
 * Setelah akun berhasil dibuat, HAPUS file ini (atau seluruh folder
 * /setup) dari server agar tidak disalahgunakan orang lain.
 */

require_once '../config/database.php';

$pesan = '';
$sukses = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nama === '' || $username === '' || $password === '') {
        $pesan = 'Semua kolom wajib diisi.';
    } elseif (strlen($password) < 6) {
        $pesan = 'Password minimal 6 karakter.';
    } else {
        $cek = $pdo->prepare('SELECT id FROM admin WHERE username = ?');
        $cek->execute([$username]);
        if ($cek->fetch()) {
            $pesan = 'Username sudah dipakai, pilih username lain.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO admin (nama_lengkap, username, password, level) VALUES (?, ?, ?, ?)');
            $stmt->execute([$nama, $username, $hash, 'super_admin']);
            $sukses = true;
            $pesan = 'Akun admin berhasil dibuat. Silakan hapus file ini, lalu masuk lewat login.php.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Setup Akun Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="login-body">
  <div class="login-wrap">
    <div class="login-card">
      <div class="login-brand">
        <div class="brand-mark">G</div>
        <div>
          <div class="brand-name">Setup Awal</div>
          <div class="brand-sub">Buat Akun Admin Pertama</div>
        </div>
      </div>

      <?php if ($pesan): ?>
        <div class="alert <?= $sukses ? 'alert-success' : 'alert-danger' ?>"><?= htmlspecialchars($pesan) ?></div>
      <?php endif; ?>

      <?php if (!$sukses): ?>
      <form method="POST" novalidate>
        <div class="field">
          <label for="nama_lengkap">Nama lengkap</label>
          <input type="text" id="nama_lengkap" name="nama_lengkap" required>
        </div>
        <div class="field">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" required>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required minlength="6">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Buat Akun Admin</button>
      </form>
      <?php else: ?>
        <a href="../login.php" class="btn btn-primary btn-block" style="text-align:center;text-decoration:none;display:block;">Ke Halaman Login</a>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
