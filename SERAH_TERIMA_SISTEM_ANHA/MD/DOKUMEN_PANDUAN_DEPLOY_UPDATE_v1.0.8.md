# Panduan Persiapan, Upload & Deployment Update ke Shared Hosting (cPanel)
**Sistem**: ANHA Electrical (Backend API `api.anhagroup.com` & Web Admin `anha-laravel-app`)  
**Versi Update**: v1.0.8 (Fix Connection Reset by Peer, Product Search by Code, Security Hardening & Performance Optimization)  
**Tanggal**: 27 November 2026  
**Target Server**: Shared Hosting (cPanel) — PHP 8.2 / 8.3 / 8.4  

---

## 1. Apa Saja yang Harus Disiapkan Sebelum Upload?

Pastikan seluruh hal berikut sudah siap sebelum mulai menyentuh server produksi:

### A. Akses & Lingkungan Server
1. **Login cPanel** dengan akses **File Manager** dan **phpMyAdmin** (plus **Terminal / SSH** jika tersedia di paket hosting).
2. **Versi PHP** pada kedua domain (`api.anhagroup.com` dan `admin.anhagroup.com`) minimal **PHP 8.2** (disarankan 8.2 / 8.3 / 8.4) dengan ekstensi `curl`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` aktif.
3. **Pastikan lokasi folder core di server** (biasanya berada di luar folder publik):
   - Core Backend API: mis. `/home/<username>/anha_backend_core/` (folder publik: `api.anhagroup.com/`)
   - Core Web Admin: mis. `/home/<username>/anha_webadmin_core/` (folder publik: `admin.anhagroup.com/` atau `public_html/`)
4. **Pastikan folder `storage/framework/views`, `storage/framework/cache/data`, `storage/framework/sessions`, dan `storage/logs`** writable (`755` / `775`) di kedua folder core.

### B. Paket File Lokal yang Siap Upload (Root Proyek)
Semua paket berikut sudah diperbarui dan siap diunggah dari folder root proyek:

| Nama File | Isi & Fungsi | Lokasi Extract di cPanel |
|---|---|---|
| `upload_backend_core_v1.0.8.zip` | Patch file Backend API (`app/` & `database/migrations/`) | Extract di folder core Backend (`/home/<username>/anha_backend_core/`) |
| `upload_webadmin_core_v1.0.8.zip` | Patch file Web Admin (`app/`, `bootstrap/app.php`, `resources/views/`) | Extract di folder core Web Admin (`/home/<username>/anha_webadmin_core/`) |
| `migration_performance_indexes.sql` | Script SQL penambahan 15 index database | Import via **phpMyAdmin** (jika tidak menggunakan Terminal `php artisan migrate`) |
| `UPDATE_BE_DAN_WEB_ANHA_v1.0.8.zip` | Arsip lengkap gabungan (Backend + Web Admin + `.htaccess` + SQL + Dokumen ini) | Untuk arsip DevOps / referensi struktur lengkap |

> **Penting:** File `.env`, folder `vendor/`, dan folder `storage/` **TIDAK** dimasukkan ke dalam ZIP update agar kredensial server produksi dan foto upload pengguna tidak tertimpa. (Tidak ada penambahan package Composer baru pada rilis ini, sehingga `vendor/` eksisting di server tetap kompatibel.)

### C. Verifikasi Akun Admin & Backup (WAJIB!)
1. **Cek Password Akun Admin** — mulai v1.0.8, login akun `role = 'admin'` **wajib memakai password yang valid** (`Hash::check`). Buka **phpMyAdmin → tab SQL** dan jalankan:
   ```sql
   SELECT id, name, email, role, is_active,
          IF(password IS NULL OR password = '', 'KOSONG', 'TERISI') AS status_password
   FROM users
   WHERE role = 'admin';
   ```
   Pastikan seluruh akun admin aktif (`is_active = 1`), `status_password = 'TERISI'`, dan Anda mengetahui password aslinya. Jika perlu reset via Terminal cPanel:
   ```bash
   cd /home/<username>/anha_backend_core
   php artisan tinker --execute="App\Models\User::where('email', 'EMAIL_ADMIN_ANDA')->update(['password' => Hash::make('PasswordBaruYangKuat123!')]);"
   ```
2. **Backup Database**: Di **cPanel → phpMyAdmin** → pilih database ANHA → tab **Export** → *Quick (SQL)* → simpan file `.sql` di komputer lokal.
3. **Backup Folder Core**: Di **cPanel → File Manager**, compress (ZIP) folder `app/`, `bootstrap/app.php`, dan `resources/views/` pada masing-masing folder core sebagai cadangan rollback (`backup_be_sebelum_v108.zip` & `backup_web_sebelum_v108.zip`).

---

## 2. Ringkasan Perubahan pada Paket v1.0.8

1. **Perbaikan Total `Connection reset by peer` (Web Admin ↔ API):**
   - `ApiClient` memaksa `HTTP/1.1` + `Connection: close` + `Expect: ''` (mencegah reset koneksi `100-continue` pada LiteSpeed/Cloudflare) + `CURLOPT_FRESH_CONNECT` + `CURLOPT_FORBID_REUSE` + `connectTimeout(5)`.
   - Retry otomatis hingga 3x dengan backoff pada `GET` & `ApiClient::download()` untuk `ConnectionException`, `TransferException`, dan `RequestException` tanpa respons HTTP.
   - Seluruh error jaringan/transfer diubah menjadi `ApiException` (503) agar ditampilkan sebagai alert, bukan halaman error mentah Illuminate.
   - Menambahkan **global exception fallback** di `bootstrap/app.php` + halaman ramah `resources/views/errors/503.blade.php` (dengan tombol **Muat Ulang**), proteksi `PageController` via `ApiClient`, serta melengkapi `backForApiException()` pada `NotificationController`.
   - Kunci cache dropdown kategori/satuan diperbaiki dengan invalidasi otomatis saat ada perubahan data, dan halaman Pelanggan (`CustomerController`) dipindah ke pagination server-side API.
2. **Perbaikan Pencarian Produk Berdasarkan Kode (`kode_barang` & `barcode`):**
   - Pencarian di Web Admin (`/katalog/produk`, autocomplete `/katalog/produk/cari`), API Admin (`/v1/barangs`, `/v1/barang-ritel`, `/v1/barang-grosir`), dan Mobile (`/v1/barang-user-search`, `/v1/barang-user-barcode/{code}`) kini mencari `nama_barang`, `kode_barang`, dan `barcode` dalam grup `where(...)` sehingga filter kategori & status tetap akurat.
   - Mendukung fallback parameter `q`, `search`, `kode_barang`, `kode`, dan memprioritaskan hasil kecocokan persis/awalan kode di urutan teratas.
   - Mengganti `INNER JOIN` satuan/kategori menjadi `LEFT JOIN` agar produk tidak hilang saat satuan/kategori terhapus, serta memperjelas placeholder pencarian di halaman Produk & Reward.
3. **Keamanan Data & Penutupan Kebocoran Data:**
   - Login admin wajib password, token admin dibatasi **12 jam** (pelanggan mobile tetap mendukung `login_code`, token 90 hari), dan logout Web Admin mencabut token di API.
   - Middleware mengecek `is_active` di setiap request; menonaktifkan/menghapus admin otomatis mencabut semua token.
   - Reset password OTP ditambah rate limit, `random_int()`, kedaluwarsa **15 menit**, dan revoke token lama.
   - Menutup kebocoran harga grosir ke akun ritel serta race condition (poin, checkout, stok cancel order) menggunakan `DB::transaction()` + `lockForUpdate()`.
   - Membatasi rate limit API (120 req/menit), validasi mass assignment, dan menghapus eksposur pesan error mentah.
4. **Optimasi Performa & Index Database:**
   - Menghilangkan `SELECT *` di endpoint utama, membatasi batas atas `limit`/`per_page` (maks 100), mengganti dropdown `Limit: Semua` di Web Admin menjadi `100`.
   - Menghilangkan N+1 query, meringkas query Dashboard & Laporan, serta menambahkan **15 index database**.

---

## 3. Langkah-Langkah Upload & Deploy (Urutkan Dengan Tepat!)

### Tahap 1 — Upload Patch Backend API (`api.anhagroup.com`)
1. Buka **cPanel → File Manager**, masuk ke folder core Backend API (`/home/<username>/anha_backend_core/`).
2. Klik **Upload** → unggah file **`upload_backend_core_v1.0.8.zip`**.
3. Klik kanan `upload_backend_core_v1.0.8.zip` → pilih **Extract** ke `/home/<username>/anha_backend_core/` (biarkan menimpa file lama sesuai path-nya).
4. Setelah selesai extract, **hapus file `upload_backend_core_v1.0.8.zip`** dari server.
5. **Hapus file lama yang tidak terpakai / berisiko keamanan di Backend API** (jika masih ada):
   - `/home/<username>/anha_backend_core/app/Http/Controllers/RahasiaController.php`
   - `/home/<username>/api.anhagroup.com/error_log` (atau di `public_html/api/error_log`)
   - `/home/<username>/api.anhagroup.com/storage_old/` (jika sudah tidak dipakai)
   - `/home/<username>/anha_backend_core/storage/app/private/kopma-akprind-firebase-adminsdk-*.json`

---

### Tahap 2 — Upload Patch Web Admin (`anha-laravel-app`)
1. Buka **cPanel → File Manager**, masuk ke folder core Web Admin (`/home/<username>/anha_webadmin_core/`).
2. Klik **Upload** → unggah file **`upload_webadmin_core_v1.0.8.zip`**.
3. Klik kanan `upload_webadmin_core_v1.0.8.zip` → pilih **Extract** ke `/home/<username>/anha_webadmin_core/`.
   - File baru/diperbarui mencakup `app/`, `bootstrap/app.php`, `resources/views/errors/503.blade.php`, dan view admin lainnya.
4. Setelah selesai extract, **hapus file `upload_webadmin_core_v1.0.8.zip`** dari server.

---

### Tahap 3 — Amankan File `.htaccess` di Folder Publik (JANGAN TIMPA TOTAL!)
> **Peringatan cPanel:** File `.htaccess` di cPanel sering berisi blok `# php -- BEGIN cPanel-generated handler` pengatur versi PHP domain Anda. **Jangan menimpa total `.htaccess`**, cukup tambahkan blok proteksi berikut.

1. Edit `.htaccess` pada folder publik **Backend API** (`api.anhagroup.com/.htaccess`) dan **Web Admin** (`admin.anhagroup.com/.htaccess`).
2. Tambahkan blok berikut tepat di bawah `Options -MultiViews -Indexes` (di dalam `<IfModule mod_rewrite.c>`):
   ```apache
   # Blokir akses publik ke file sensitif (log, ini, env, sql, backup)
   <FilesMatch "(^\.|error_log|\.log$|\.ini$|\.env|\.sql$|\.bak$|\.zip$)">
       <IfModule mod_authz_core.c>
           Require all denied
       </IfModule>
       <IfModule !mod_authz_core.c>
           Order allow,deny
           Deny from all
       </IfModule>
   </FilesMatch>
   ```
3. Simpan perubahan (**Save Changes**).

---

### Tahap 4 — Periksa & Sesuaikan `.env` Produksi di cPanel
Aktifkan *Show Hidden Files (dotfiles)* di menu Settings kanan atas File Manager, lalu cek `.env` pada **kedua** folder core:

#### Wajib di `anha_backend_core/.env` (Backend API):
```env
APP_ENV=production
APP_DEBUG=false
LOG_LEVEL=error

CACHE_STORE=file
SESSION_DRIVER=file
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
```

#### Wajib di `anha_webadmin_core/.env` (Web Admin):
```env
APP_ENV=production
APP_DEBUG=false
LOG_LEVEL=error

ANHA_API_BASE_URL=https://api.anhagroup.com/api/v1
ANHA_ASSET_BASE_URL=https://api.anhagroup.com
ANHA_API_TIMEOUT=30

CACHE_STORE=file
SESSION_DRIVER=file
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
```
*(Menggunakan `file` untuk cache & session mengurangi beban query MySQL di shared hosting secara signifikan.)*

---

### Tahap 5 — Jalankan Penambahan Index Database
Pilih **salah satu** opsi:

#### Opsi A — Via cPanel Terminal / SSH (Direkomendasikan — Idempoten)
```bash
cd /home/<username>/anha_backend_core
php artisan migrate --force
```

#### Opsi B — Via phpMyAdmin (Jika Tidak Ada Terminal)
1. Buka **cPanel → phpMyAdmin** → pilih database produksi ANHA.
2. Klik tab **Import** → pilih file **`migration_performance_indexes.sql`** → klik **Go** (atau paste isinya di tab **SQL**).
   - *Catatan:* Jika muncul pesan `Duplicate key name` pada salah satu tabel, artinya index tersebut sudah ada — lanjutkan menjalankan perintah `ALTER TABLE` sisanya.

---

### Tahap 6 — Bersihkan & Bangun Ulang Cache Laravel (WAJIB!)

#### Jika Ada Terminal / SSH di cPanel:
```bash
# Backend API
cd /home/<username>/anha_backend_core
php artisan optimize:clear
php artisan config:cache
php artisan route:cache

# Web Admin
cd /home/<username>/anha_webadmin_core
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

#### Jika TIDAK Ada Terminal (Via File Manager):
Pada **kedua** folder core (`anha_backend_core` dan `anha_webadmin_core`):
1. Masuk ke `bootstrap/cache/` → **hapus semua file `.php`** (`config.php`, `routes-v7.php`, `packages.php`, `services.php`), **JANGAN** hapus `.gitignore`.
2. Masuk ke `storage/framework/views/` → hapus semua file `.php` hasil kompilasi Blade lama.
3. Masuk ke `storage/framework/cache/data/` → hapus seluruh subfolder cache lama.

---

## 4. Checklist Verifikasi Pasca Upload (Smoke Test)

1. **Login Admin & Keamanan:**
   - Buka `https://admin.anhagroup.com/login`.
   - Coba login dengan password salah → harus **ditolak**.
   - Login dengan email & password admin yang benar → berhasil masuk Dashboard.
2. **Stabilitas Koneksi (Bebas `Connection reset by peer`):**
   - Buka dan refresh beberapa kali menu **Dashboard**, **Katalog → Produk**, **Transaksi → Pelanggan**, dan **Laporan** → tidak boleh muncul halaman error mentah Illuminate `Connection reset by peer`.
   - Coba edit & simpan produk yang sudah memiliki foto → berhasil tanpa error koneksi.
3. **Pencarian Produk Berdasarkan Kode & Nama:**
   - Buka menu **Katalog → Produk**.
   - Cari menggunakan **nama barang**, **kode barang** (persis maupun sebagian), dan **barcode** → ketiganya menampilkan hasil yang tepat, dengan kecocokan persis kode berada di urutan teratas.
   - Uji kombinasi pencarian kode + filter **Kategori** / **Status Ritel** / **Status Grosir**.
   - Cek autocomplete pilih produk di **Program → Program Reward → Tambah/Edit** dengan mengetik kode barang.
4. **Aplikasi Mobile (`anha_mobile`):**
   - Login sebagai pelanggan (`ritel`) menggunakan kode login → tetap berhasil.
   - Uji pencarian produk di mobile dengan **kode barang** dan **nama**, serta scan barcode.
   - Pastikan akun `ritel` tidak menerima harga grosir.
5. **Proteksi File Publik:**
   - Akses `https://api.anhagroup.com/.env` dan `https://api.anhagroup.com/error_log` di browser → harus **403 Forbidden** atau **404 Not Found**.

---

## 5. Rencana Rollback (Jika Terjadi Kendala)

1. Extract kembali file backup `backup_be_sebelum_v108.zip` dan/atau `backup_web_sebelum_v108.zip` ke folder core masing-masing.
2. Hapus cache Laravel (`php artisan optimize:clear` atau hapus file `.php` di `bootstrap/cache/` dan `storage/framework/views/`).
3. Index database pada `migration_performance_indexes.sql` bersifat *non-breaking* (hanya mempercepat query), sehingga aman dibiarkan tetap ada meski kode di-rollback. Jika ingin menghapus index, jalankan `php artisan migrate:rollback --step=1`.
