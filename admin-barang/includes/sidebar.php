<?php $current = basename($_SERVER['PHP_SELF']); ?>
<aside class="sidebar">
  <div class="brand">
    <div class="brand-mark">G</div>
    <div>
      <div class="brand-name">Gudang</div>
      <div class="brand-sub">Panel Admin</div>
    </div>
  </div>

  <nav>
    <a href="index.php" class="nav-item <?= $current === 'index.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
      Dashboard
    </a>
    <a href="produk.php" class="nav-item <?= $current === 'produk.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/></svg>
      Data Barang
    </a>
    <a href="kategori.php" class="nav-item <?= $current === 'kategori.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg>
      Kategori
    </a>
    <a href="transaksi.php" class="nav-item <?= $current === 'transaksi.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg>
      Transaksi Penjualan
    </a>
    <a href="laporan.php" class="nav-item <?= $current === 'laporan.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 14l4-4 3 3 5-6"/></svg>
      Laporan
    </a>
    <?php if (function_exists('isSuperAdmin') && isSuperAdmin()): ?>
    <a href="admin_user.php" class="nav-item <?= $current === 'admin_user.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      Akun Admin
    </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-foot">
    Masuk sebagai<br>
    <strong style="color:#fff;"><?= htmlspecialchars($_SESSION['admin_nama'] ?? '') ?></strong>
    <a href="logout.php" class="logout-link">Keluar</a>
  </div>
</aside>
<main class="main">
