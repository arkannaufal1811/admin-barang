<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

if (!isSuperAdmin()) {
    http_response_code(403);
    die('Akses ditolak. Hanya super admin yang dapat mengelola akun admin.');
}

$pageTitle = 'Akun Admin';
$notif = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $nama = trim($_POST['nama_lengkap']);
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $level = $_POST['level'] === 'super_admin' ? 'super_admin' : 'admin';

        $cek = $pdo->prepare('SELECT id FROM admin WHERE username = ?');
        $cek->execute([$username]);
        if ($cek->fetch()) {
            $notif = 'Username sudah digunakan.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO admin (nama_lengkap, username, password, level) VALUES (?, ?, ?, ?)');
            $stmt->execute([$nama, $username, $hash, $level]);
            catatLog($pdo, 'Menambah akun admin: ' . $username);
            $notif = 'Akun admin berhasil ditambahkan.';
        }
    } elseif ($aksi === 'hapus') {
        $id = (int)$_POST['id'];
        if ($id === (int)$_SESSION['admin_id']) {
            $notif = 'Anda tidak bisa menghapus akun sendiri.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM admin WHERE id = ?');
            $stmt->execute([$id]);
            catatLog($pdo, 'Menghapus akun admin #' . $id);
            $notif = 'Akun admin berhasil dihapus.';
        }
    }
    header('Location: admin_user.php?notif=' . urlencode($notif));
    exit;
}

$notif = $_GET['notif'] ?? '';
$adminList = $pdo->query('SELECT id, nama_lengkap, username, level, created_at FROM admin ORDER BY created_at')->fetchAll();

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="topbar">
  <div>
    <h1 class="page-title">Akun Admin</h1>
    <p class="page-sub">Kelola pengguna yang dapat mengakses panel ini.</p>
  </div>
  <button class="btn btn-primary" onclick="document.getElementById('overlay-admin').style.display='flex'">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
    Tambah Admin
  </button>
</div>

<?php if ($notif): ?>
  <div class="alert alert-success"><?= htmlspecialchars($notif) ?></div>
<?php endif; ?>

<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Nama</th><th>Username</th><th>Level</th><th style="text-align:right;">Aksi</th></tr>
    </thead>
    <tbody>
      <?php foreach ($adminList as $a): ?>
        <tr>
          <td><div class="item-name"><?= htmlspecialchars($a['nama_lengkap']) ?></div></td>
          <td><span class="item-code"><?= htmlspecialchars($a['username']) ?></span></td>
          <td><span class="cat-pill"><?= $a['level'] === 'super_admin' ? 'Super Admin' : 'Admin' ?></span></td>
          <td>
            <div class="row-actions">
              <form method="POST" onsubmit="return confirm('Hapus akun ini?');" style="display:inline;">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                <button type="submit" class="icon-btn" title="Hapus" <?= (int)$a['id'] === (int)$_SESSION['admin_id'] ? 'disabled' : '' ?>>
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 012-2h4a2 2 0 012 2v2m3 0-1 14a2 2 0 01-2 2H7a2 2 0 01-2-2L4 6"/></svg>
                </button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="overlay" id="overlay-admin" style="display:none;">
  <div class="modal">
    <h2>Tambah Akun Admin</h2>
    <form method="POST">
      <input type="hidden" name="aksi" value="tambah">
      <div class="field">
        <label for="a-nama">Nama lengkap</label>
        <input type="text" id="a-nama" name="nama_lengkap" required>
      </div>
      <div class="field">
        <label for="a-username">Username</label>
        <input type="text" id="a-username" name="username" required>
      </div>
      <div class="field">
        <label for="a-password">Password</label>
        <input type="password" id="a-password" name="password" required minlength="6">
      </div>
      <div class="field">
        <label for="a-level">Level akses</label>
        <select id="a-level" name="level">
          <option value="admin">Admin</option>
          <option value="super_admin">Super Admin</option>
        </select>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" onclick="document.getElementById('overlay-admin').style.display='none'">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<script>
document.getElementById('overlay-admin').addEventListener('click', function(e){
  if(e.target.id === 'overlay-admin') e.target.style.display = 'none';
});
</script>

<?php include 'includes/footer.php'; ?>
