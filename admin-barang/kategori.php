<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$pageTitle = 'Kategori';

// Proses tambah / ubah / hapus kategori (form biasa, non-AJAX, untuk variasi teknik)
$notif = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $stmt = $pdo->prepare('INSERT INTO kategori (nama_kategori, keterangan) VALUES (?, ?)');
        $stmt->execute([trim($_POST['nama_kategori']), trim($_POST['keterangan'])]);
        catatLog($pdo, 'Menambah kategori: ' . $_POST['nama_kategori']);
        $notif = 'Kategori berhasil ditambahkan.';
    } elseif ($aksi === 'ubah') {
        $stmt = $pdo->prepare('UPDATE kategori SET nama_kategori = ?, keterangan = ? WHERE id = ?');
        $stmt->execute([trim($_POST['nama_kategori']), trim($_POST['keterangan']), (int)$_POST['id']]);
        catatLog($pdo, 'Mengubah kategori #' . $_POST['id']);
        $notif = 'Kategori berhasil diperbarui.';
    } elseif ($aksi === 'hapus') {
        $stmt = $pdo->prepare('DELETE FROM kategori WHERE id = ?');
        $stmt->execute([(int)$_POST['id']]);
        catatLog($pdo, 'Menghapus kategori #' . $_POST['id']);
        $notif = 'Kategori berhasil dihapus.';
    }
    header('Location: kategori.php?notif=' . urlencode($notif));
    exit;
}

$notif = $_GET['notif'] ?? '';
$kategoriList = $pdo->query('
    SELECT k.*, COUNT(b.id) AS jumlah_barang
    FROM kategori k
    LEFT JOIN barang b ON b.kategori_id = k.id
    GROUP BY k.id
    ORDER BY k.nama_kategori
')->fetchAll();

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="topbar">
  <div>
    <h1 class="page-title">Kategori Barang</h1>
    <p class="page-sub">Kelompokkan barang agar lebih mudah dicari.</p>
  </div>
  <button class="btn btn-primary" onclick="document.getElementById('overlay-kategori').style.display='flex'">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
    Tambah Kategori
  </button>
</div>

<?php if ($notif): ?>
  <div class="alert alert-success"><?= htmlspecialchars($notif) ?></div>
<?php endif; ?>

<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Nama Kategori</th><th>Keterangan</th><th>Jumlah Barang</th><th style="text-align:right;">Aksi</th></tr>
    </thead>
    <tbody>
      <?php if (empty($kategoriList)): ?>
        <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">Belum ada kategori.</td></tr>
      <?php else: foreach ($kategoriList as $k): ?>
        <tr>
          <td><div class="item-name"><?= htmlspecialchars($k['nama_kategori']) ?></div></td>
          <td style="color:var(--ink-soft);"><?= htmlspecialchars($k['keterangan'] ?: '—') ?></td>
          <td><span class="cat-pill"><?= (int)$k['jumlah_barang'] ?> barang</span></td>
          <td>
            <div class="row-actions">
              <button class="icon-btn" title="Ubah" onclick='bukaEditKategori(<?= json_encode($k) ?>)'>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
              </button>
              <form method="POST" onsubmit="return confirm('Hapus kategori ini?');" style="display:inline;">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                <button type="submit" class="icon-btn" title="Hapus">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 012-2h4a2 2 0 012 2v2m3 0-1 14a2 2 0 01-2 2H7a2 2 0 01-2-2L4 6"/></svg>
                </button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<!-- MODAL KATEGORI -->
<div class="overlay" id="overlay-kategori" style="display:none;">
  <div class="modal">
    <h2 id="kategori-modal-title">Tambah Kategori</h2>
    <form method="POST" id="kategori-form">
      <input type="hidden" name="aksi" id="kategori-aksi" value="tambah">
      <input type="hidden" name="id" id="kategori-id">
      <div class="field">
        <label for="kategori-nama">Nama kategori</label>
        <input type="text" name="nama_kategori" id="kategori-nama" required>
      </div>
      <div class="field">
        <label for="kategori-keterangan">Keterangan (opsional)</label>
        <textarea name="keterangan" id="kategori-keterangan" rows="2"></textarea>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" onclick="document.getElementById('overlay-kategori').style.display='none'">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<script>
function bukaEditKategori(k){
  document.getElementById('kategori-modal-title').textContent = 'Ubah Kategori';
  document.getElementById('kategori-aksi').value = 'ubah';
  document.getElementById('kategori-id').value = k.id;
  document.getElementById('kategori-nama').value = k.nama_kategori;
  document.getElementById('kategori-keterangan').value = k.keterangan || '';
  document.getElementById('overlay-kategori').style.display = 'flex';
}
document.getElementById('overlay-kategori').addEventListener('click', function(e){
  if(e.target.id === 'overlay-kategori') e.target.style.display = 'none';
});
</script>

<?php include 'includes/footer.php'; ?>
