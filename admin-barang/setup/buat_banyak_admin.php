<?php
/**
 * Jalankan file ini SEKALI lewat browser untuk membuat banyak akun
 * admin sekaligus, misalnya:
 * http://localhost/admin-barang/setup/buat_banyak_admin.php
 *
 * Daftar akun sudah diisi di bawah ($daftarAkun). Ubah sesuai
 * kebutuhan sebelum menjalankan, lalu HAPUS file ini (atau folder
 * /setup) setelah selesai supaya tidak dipakai orang lain.
 */

require_once '../config/database.php';

// ====== Daftar akun yang akan dibuat ======
// Format: 'Nama Lengkap' => ['username' => '...', 'password' => '...', 'level' => '...']
$daftarAkun = [
    'Gilang' => ['username' => 'gilang', 'password' => 'gilang123', 'level' => 'admin'],
    'Arkan'  => ['username' => 'arkan',  'password' => 'arkan123',  'level' => 'super_admin'],
    'Dian'   => ['username' => 'dian',   'password' => 'dian123',   'level' => 'admin'],
    'Fifi'   => ['username' => 'fifi',   'password' => 'fifi123',   'level' => 'admin'],
    'Husein' => ['username' => 'husein', 'password' => 'husein123', 'level' => 'admin'],
    'Salma'  => ['username' => 'salma',  'password' => 'salma123',  'level' => 'admin'],
];
// ============================================

$hasil = [];
$sudahProses = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sudahProses = true;
    foreach ($daftarAkun as $nama => $data) {
        $username = trim($data['username']);
        $password = $data['password'];

        $cek = $pdo->prepare('SELECT id FROM admin WHERE username = ?');
        $cek->execute([$username]);

        if ($cek->fetch()) {
            $hasil[] = ['nama' => $nama, 'username' => $username, 'level' => $data['level'], 'status' => 'dilewati', 'pesan' => 'Username sudah ada di database'];
            continue;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $level = $data['level'] === 'super_admin' ? 'super_admin' : 'admin';
        $stmt = $pdo->prepare('INSERT INTO admin (nama_lengkap, username, password, level) VALUES (?, ?, ?, ?)');
        $stmt->execute([$nama, $username, $hash, $level]);
        $hasil[] = ['nama' => $nama, 'username' => $username, 'level' => $level, 'status' => 'berhasil', 'pesan' => 'Akun dibuat'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Setup Banyak Akun Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="login-body">
  <div class="login-wrap" style="max-width:480px;">
    <div class="login-card">
      <div class="login-brand">
        <div class="brand-mark">G</div>
        <div>
          <div class="brand-name">Setup Akun</div>
          <div class="brand-sub">Buat Beberapa Akun Admin Sekaligus</div>
        </div>
      </div>

      <?php if (!$sudahProses): ?>
        <p style="font-size:13px;color:var(--ink-soft);margin-bottom:16px;">
          Akun berikut akan dibuat:
        </p>
        <div class="table-wrap" style="margin-bottom:20px;">
          <table>
            <thead><tr><th>Nama</th><th>Username</th><th>Password</th><th>Level</th></tr></thead>
            <tbody>
              <?php foreach ($daftarAkun as $nama => $d): ?>
                <tr>
                  <td><?= htmlspecialchars($nama) ?></td>
                  <td><span class="item-code"><?= htmlspecialchars($d['username']) ?></span></td>
                  <td><span class="item-code"><?= htmlspecialchars($d['password']) ?></span></td>
                  <td><?= $d['level'] === 'super_admin' ? '<span class="cat-pill" style="background:var(--accent-tint);color:var(--accent);">Super Admin</span>' : '<span class="cat-pill">Admin</span>' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <form method="POST">
          <button type="submit" class="btn btn-primary btn-block">Buat Semua Akun Ini</button>
        </form>
      <?php else: ?>
        <div class="table-wrap" style="margin-bottom:20px;">
          <table>
            <thead><tr><th>Nama</th><th>Username</th><th>Level</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($hasil as $h): ?>
                <tr>
                  <td><?= htmlspecialchars($h['nama']) ?></td>
                  <td><span class="item-code"><?= htmlspecialchars($h['username']) ?></span></td>
                  <td><?= ($h['level'] ?? '') === 'super_admin' ? '<span class="cat-pill" style="background:var(--accent-tint);color:var(--accent);">Super Admin</span>' : '<span class="cat-pill">Admin</span>' ?></td>
                  <td>
                    <?php if ($h['status'] === 'berhasil'): ?>
                      <span class="stock-badge"><span class="stock-dot dot-ok"></span>Berhasil dibuat</span>
                    <?php else: ?>
                      <span class="stock-badge"><span class="stock-dot dot-low"></span><?= htmlspecialchars($h['pesan']) ?></span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="alert alert-success">Selesai. Sekarang hapus file <code>setup/buat_banyak_admin.php</code> ini dari server, lalu semua orang bisa login lewat <code>login.php</code> dengan username &amp; password masing-masing.</div>
        <a href="../login.php" class="btn btn-primary btn-block" style="text-align:center;text-decoration:none;display:block;margin-top:14px;">Ke Halaman Login</a>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
