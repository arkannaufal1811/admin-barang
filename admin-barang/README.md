# Admin Barang — Panel Manajemen Barang

Aplikasi web admin untuk mengelola data barang/produk, kategori, dan akun admin.
Dibangun dengan **PHP native + MySQL (PDO)**, **JavaScript (fetch/AJAX)**, dan **CSS** murni — tanpa framework, supaya mudah dipelajari dan dijalankan di hosting biasa maupun lokal (XAMPP/Laragon).

## Fitur

- Login admin dengan sesi (session) & password ter-enkripsi (bcrypt via `password_hash`)
- Dashboard: total barang, total kategori, nilai persediaan, stok menipis/habis, omzet & transaksi hari ini
- Data Barang: tambah / ubah / hapus barang **tanpa reload halaman** (AJAX ke `api/produk.php`), lengkap dengan **upload foto produk**
- Pencarian & filter (kategori, status stok) secara real-time
- Kategori: CRUD kategori barang
- **Transaksi Penjualan (kasir sederhana)**: pilih barang, atur qty, checkout — stok otomatis berkurang dan tercatat ke database
- **Laporan Penjualan**: filter rentang tanggal, ringkasan omzet, barang terlaris, daftar transaksi
- **Export ke Excel**: data barang (`export_barang.php`) dan laporan penjualan (`export_penjualan.php`) dalam format CSV yang terbuka rapi di Excel
- **Export ke PDF**: halaman cetak (`cetak_laporan.php`) yang bisa disimpan sebagai PDF lewat dialog *Print → Save as PDF* di browser
- Manajemen akun admin (khusus **super admin**) dengan 2 level akses
- Log aktivitas admin (tabel `log_aktivitas`)
- Proteksi dasar: prepared statement (PDO) untuk mencegah SQL Injection, `htmlspecialchars()` untuk mencegah XSS, validasi tipe & ukuran file saat upload gambar

## Struktur folder

```
admin-barang/
├── database.sql            # skema + data awal
├── config/
│   └── database.php        # koneksi PDO — ubah kredensial di sini
├── includes/
│   ├── auth.php            # penjaga sesi login
│   ├── auth_helpers.php    # fungsi bantu (log aktivitas, cek super admin)
│   ├── header.php
│   ├── sidebar.php
│   └── footer.php
├── assets/
│   ├── css/style.css
│   └── js/
│       ├── main.js         # util umum (toast, format rupiah)
│       └── produk.js       # AJAX CRUD halaman barang
├── api/
│   ├── produk.php          # endpoint JSON CRUD barang
│   ├── kategori.php        # endpoint JSON daftar kategori
│   ├── transaksi.php       # endpoint proses transaksi penjualan
│   └── upload_gambar.php   # endpoint upload foto produk
├── setup/
│   └── buat_admin.php      # jalankan sekali untuk membuat akun admin pertama
├── uploads/
│   └── barang/              # folder penyimpanan foto produk
├── login.php
├── logout.php
├── index.php                # dashboard
├── produk.php
├── kategori.php
├── transaksi.php            # kasir / input transaksi penjualan
├── laporan.php               # laporan penjualan + filter tanggal
├── export_barang.php         # export data barang ke CSV/Excel
├── export_penjualan.php      # export laporan penjualan ke CSV/Excel
├── cetak_laporan.php         # tampilan cetak laporan (Save as PDF)
└── admin_user.php           # kelola akun admin (super admin)
```

> **Catatan folder upload**: pastikan folder `uploads/barang/` dapat ditulis oleh web server
> (permission 755 atau 775 di Linux/hosting). Kode akan otomatis membuat folder ini jika belum ada.

## Cara instalasi (lokal, pakai XAMPP/Laragon)

1. **Install XAMPP** (atau Laragon) — pastikan Apache & MySQL aktif.
2. Salin folder `admin-barang` ke dalam folder `htdocs` (XAMPP) atau `www` (Laragon).
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), buat database baru bernama
   `db_admin_barang`, lalu import file `database.sql`.
   *(Atau: buka tab SQL di phpMyAdmin dan tempel isi `database.sql`, lalu jalankan.)*
4. Buka `config/database.php` dan sesuaikan jika perlu:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'db_admin_barang');
   define('DB_USER', 'root');
   define('DB_PASS', '');   // isi sesuai password MySQL Anda
   ```
5. **Akun admin sudah otomatis tersedia** begitu `database.sql` di-import — tidak perlu bikin akun manual lagi. Daftar akunnya:

   | Nama | Username | Password | Level |
   |---|---|---|---|
   | Gilang | gilang | gilang123 | Admin |
   | Arkan | arkan | arkan123 | Super Admin |
   | Dian | dian | dian123 | Admin |
   | Fifi | fifi | fifi123 | Admin |
   | Husein | husein | husein123 | Admin |
   | Salma | salma | salma123 | Admin |

   Langsung login pakai salah satu akun ini di `http://localhost/admin-barang/login.php`.

   Kalau mau tambah akun baru di luar daftar ini, ada dua cara:
   - Lewat menu **Akun Admin** di panel (login dulu sebagai Arkan/super admin)
   - Atau jalankan `setup/buat_admin.php` / `setup/buat_banyak_admin.php` sekali lewat browser, lalu hapus filenya

## Cara deploy ke hosting

1. Upload seluruh isi folder `admin-barang` ke `public_html` (atau subfolder) lewat FTP/File Manager.
2. Buat database MySQL baru dari cPanel, lalu import `database.sql` lewat phpMyAdmin.
3. Update `config/database.php` dengan kredensial database dari hosting (host, nama db, user, password — biasanya diberi oleh panel hosting, bukan `root`/kosong).
4. Akun admin (Gilang, Arkan, dkk) sudah otomatis ada dari `database.sql` — langsung bisa login.
5. Buka `namadomain.com/login.php` dan masuk dengan salah satu akun di tabel atas.

## Catatan keamanan

- Password disimpan ter-hash (bcrypt), tidak pernah dalam bentuk teks biasa.
- Semua query database memakai *prepared statement* (PDO) untuk mencegah SQL Injection.
- Semua output ke HTML memakai `htmlspecialchars()` untuk mencegah XSS.
- Selalu **hapus `setup/buat_admin.php`** setelah dipakai di server produksi.
- Untuk produksi, aktifkan HTTPS agar sesi login dan data terkirim terenkripsi.
