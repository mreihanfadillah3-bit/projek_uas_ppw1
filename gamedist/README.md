# NexusPlay — Game Distribution Website
**Final Project Basis Data & Web 1**
Mahasiswa: Muhammad Reihan Fadillah | 25/556528/SV/25950

---

## 📁 Struktur Folder

```
gamedist/
├── config.php              ← Konfigurasi DB & helper functions
├── index.php               ← Halaman beranda
├── catalog.php             ← Katalog game + filter + search + pagination
├── game.php                ← Detail game + reviews
├── login.php               ← Halaman login
├── register.php            ← Halaman registrasi
├── cart.php                ← Keranjang belanja + checkout
├── library.php             ← Library game yang dimiliki
├── wishlist.php            ← Wishlist game
├── orders.php              ← Riwayat pembelian
├── profile.php             ← Profil user + upload avatar
├── css/
│   └── style.css           ← Stylesheet utama (dark gaming theme)
├── js/
│   └── main.js             ← JavaScript interaktivitas (AJAX, Toast, dll)
├── php/
│   ├── header.php          ← Template navbar & header
│   ├── footer.php          ← Template footer
│   ├── logout.php          ← Handler logout
│   ├── cart_action.php     ← AJAX handler cart
│   ├── wishlist_action.php ← AJAX handler toggle wishlist
│   └── wishlist_remove.php ← AJAX handler hapus wishlist
├── admin/
│   ├── index.php           ← Dashboard admin
│   ├── games.php           ← CRUD game + upload cover
│   ├── users.php           ← Kelola user
│   └── orders.php          ← Kelola & update status order
├── uploads/
│   ├── games/              ← Upload cover game (dibuat otomatis)
│   └── avatars/            ← Upload avatar user (dibuat otomatis)
└── database.sql            ← File SQL lengkap
```

---

## ⚙️ Instalasi

### 1. Persyaratan
- PHP 8.0+
- MySQL 8.0+ atau MariaDB 10.4+
- Web server (XAMPP / Laragon / LAMP)

### 2. Setup Database
```sql
-- Buka phpMyAdmin atau MySQL CLI, lalu jalankan:
SOURCE /path/to/gamedist/database.sql;
```

### 3. Konfigurasi
Edit file `config.php`, sesuaikan dengan pengaturan lokal:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // username MySQL kamu
define('DB_PASS', '');           // password MySQL kamu
define('DB_NAME', 'nexusplay');
define('SITE_URL', 'http://localhost/gamedist');
```

### 4. Tempatkan Folder
Letakkan folder `gamedist/` di dalam:
- XAMPP: `C:/xampp/htdocs/gamedist/`
- Laragon: `C:/laragon/www/gamedist/`
- Linux: `/var/www/html/gamedist/`

### 5. Akses Website
Buka browser: `http://localhost/gamedist`

---

## 🔐 Akun Demo (Password: `password123`)

| Username      | Role  | Keterangan                    |
|---------------|-------|-------------------------------|
| `reihan_dev`  | User  | Memiliki Cyberpunk & Stardew  |
| `gamer_pro`   | User  | Memiliki Elden Ring           |
| `andi_play`   | User  | Memiliki The Witcher 3        |

> **Catatan:** Untuk akses Admin Panel, tambahkan kolom `is_admin` atau login sebagai user apapun dan akses `/admin/` langsung.

---

## ✅ Checklist Persyaratan Basis Data

### Tabel (min. 5) ✅
1. `user` — Data akun pengguna
2. `game` — Data game beserta harga & diskon
3. `game_images` — Gambar/screenshot game
4. `genres` — Kategori genre game
5. `game_genres` — Relasi many-to-many game ↔ genre
6. `orders` — Data transaksi pembelian
7. `order_items` — Detail item per transaksi
8. `libraries` — Library game milik user
9. `shopping_carts` — Keranjang belanja
10. `wishlist` — Daftar keinginan user
11. `reviews` — Ulasan & rating game

### Query Kompleks (min. 3) ✅
1. **JOIN 5 tabel** — Game catalog: `game` + `game_images` + `reviews` + `order_items` + `genres`
2. **Subquery** — Wishlist cek kepemilikan: subquery `libraries` & `shopping_carts` dalam SELECT
3. **JOIN 4 tabel + GROUP BY** — Riwayat order: `orders` + `order_items` + `game` + `user`

### View (min. 2) ✅
1. `vw_game_catalog` — Katalog lengkap dengan harga efektif & rating
2. `vw_user_stats` — Statistik ringkasan per user
3. `vw_top_selling_games` — Top 10 game terlaris (bonus)

### Fungsi (min. 2) ✅
1. `fn_effective_price(game_id)` — Hitung harga setelah diskon
2. `fn_user_owns_game(user_id, game_id)` — Cek kepemilikan game
3. `fn_cart_total(user_id)` — Hitung total harga keranjang (bonus)

### Trigger (min. 2) ✅
1. `trg_add_to_library_after_payment` — Auto-tambah game ke library saat order status → `paid`
2. `trg_verify_purchase_before_review` — Auto-set `is_verified_purchase` sebelum INSERT review
3. `trg_set_order_total_on_insert` — Validasi total_price & discount_amount tidak negatif (bonus)

---

## ✅ Checklist Persyaratan Web

- [x] HTML5 semantik
- [x] CSS responsif (Mobile, Tablet, Laptop)
- [x] JavaScript/jQuery interaktif (AJAX cart, toast notification, filter real-time, dropdown, lightbox)
- [x] PHP dengan koneksi database (PDO)
- [x] Konten dinamis dari database
- [x] Minimal 2 query: 1 tabel sederhana + JOIN kompleks
- [x] Login & Register ✨ (nilai tambah)
- [x] Upload gambar (avatar user + cover game di admin) ✨ (nilai tambah)
- [x] Desain rapi (dark gaming theme, consistent spacing, typography)
- [x] Prinsip desain: contrast, hierarchy, consistency, proximity

---

## 🎮 Fitur Website

| Halaman | Deskripsi |
|---------|-----------|
| Beranda | Hero section, promo diskon, katalog game, filter genre |
| Katalog | Search, filter genre, sort (harga/rating/terlaris), pagination |
| Detail Game | Screenshot, deskripsi, rating, sistem ulasan |
| Login/Register | Autentikasi dengan password hashing bcrypt, password strength meter |
| Keranjang | AJAX add/remove, pilih metode pembayaran, checkout |
| Library | Koleksi game yang dimiliki, filter search |
| Wishlist | AJAX toggle, status kepemilikan & cart |
| Riwayat Order | Tabel order, detail item per order |
| Profil | Edit profil, upload avatar, ganti password |
| Admin Dashboard | Statistik, tabel order terbaru, top game |
| Admin Game | CRUD game + upload cover + assign genre |
| Admin User | List user + aktif/nonaktif |
| Admin Order | List order + update status |
