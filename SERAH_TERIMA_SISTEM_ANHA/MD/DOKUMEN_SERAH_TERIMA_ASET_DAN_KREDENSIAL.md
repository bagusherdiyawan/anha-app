# Daftar Serah Terima Aset & Kredensial — Sistem ANHA Electrical
**Tanggal Serah Terima**: ____ / ____ / 2026  
**Diserahkan Oleh**: ______________________________  
**Diterima Oleh**: ______________________________  

> [!CAUTION]
> **DOKUMEN RAHASIA!** Jangan pernah mengunggah dokumen yang sudah terisi kredensial asli ke repository Git publik, grup chat umum, atau folder publik server. Simpan secara terenkripsi dan **segera ganti seluruh password/kunci akses** setelah serah terima selesai.

---

## 1. Akses Hosting, Domain & Server (cPanel)

| Item | Keterangan / Nilai | Status Serah Terima |
|---|---|---|
| **Provider Hosting & Domain** | *(Contoh: Niagahoster / DomaiNesia / dll)* | `[ ]` |
| **URL Login Billing / Member Area** | | `[ ]` |
| **Email / Username Billing** | | `[ ]` |
| **URL Login cPanel** | `https://________:2083` | `[ ]` |
| **Username cPanel** | | `[ ]` |
| **Password cPanel** | *(Diserahkan terpisah / ganti setelah terima)* | `[ ]` |
| **Lokasi Core Backend API** | `/home/________/anha_backend_core/` | `[ ]` |
| **Lokasi Publik Backend API** | `/home/________/api.anhagroup.com/` | `[ ]` |
| **Lokasi Core Web Admin** | `/home/________/anha_webadmin_core/` | `[ ]` |
| **Lokasi Publik Web Admin** | `/home/________/admin.anhagroup.com/` | `[ ]` |

---

## 2. Akses Database Produksi (MySQL / phpMyAdmin)

| Item | Keterangan / Nilai | Status Serah Terima |
|---|---|---|
| **Host Database** | `localhost` *(atau host MySQL server)* | `[ ]` |
| **Nama Database** | | `[ ]` |
| **Username Database** | | `[ ]` |
| **Password Database** | *(Sesuai `.env` backend produksi)* | `[ ]` |
| **File Backup SQL Awal** | `backup_db_anha_____.sql` | `[ ]` |

---

## 3. Akses Akun Super Admin Web (`admin.anhagroup.com`)

| Item | Keterangan / Nilai | Status Serah Terima |
|---|---|---|
| **URL Web Admin** | `https://admin.anhagroup.com/login` | `[ ]` |
| **Email Admin Utama** | | `[ ]` |
| **Password Awal** | *(Wajib diganti setelah login pertama melalui menu Profil / Pengaturan)* | `[ ]` |

---

## 4. Akses Google Play Console & Signing Keystore Android

> [!IMPORTANT]
> **File Keystore (`.jks`) dan passwordnya bersifat KRUSIAL.** Jika hilang dan tidak menggunakan Play App Signing reset, aplikasi di Play Store tidak dapat diperbarui. Simpan minimal di 2 lokasi cadangan yang aman.

| Item | Keterangan / Nilai | Status Serah Terima |
|---|---|---|
| **Email Akun Google Play Console** | | `[ ]` |
| **Package Name (Application ID)** | `com.electrical.anha_mobile` | `[ ]` |
| **Nama File Keystore (`.jks`)** | *(Contoh: `upload-keystore.jks`)* | `[ ]` |
| **Keystore Alias** | | `[ ]` |
| **Keystore Password & Key Password** | *(Diserahkan terpisah)* | `[ ]` |
| **File Rilis Terbaru** | `app-release-v1.0.7.aab` & `app-release-v1.0.7.apk` | `[ ]` |

---

## 5. Akses Firebase (Push Notification / FCM)

| Item | Keterangan / Nilai | Status Serah Terima |
|---|---|---|
| **Email Pemilik Project Firebase** | | `[ ]` |
| **Nama Project Firebase** | | `[ ]` |
| **File `google-services.json` (Android)** | Lokasi di `anha_mobile/android/app/google-services.json` | `[ ]` |
| **File Service Account JSON (Backend)** | Lokasi di `storage/app/private/firebase-adminsdk-*.json` | `[ ]` |

---

## 6. Source Code & Repository

| Item | Keterangan / Nilai | Status Serah Terima |
|---|---|---|
| **URL Repository Git** | | `[ ]` |
| **Branch Utama** | `main` | `[ ]` |
| **Arsip Source Code Offline** | `anha-laravel-app`, `api.anhagroup.com`, `anha_mobile` | `[ ]` |
| **Paket Patch Deployment v1.0.8** | `UPDATE_BE_DAN_WEB_ANHA_v1.0.8.zip` | `[ ]` |

---

## 7. Checklist Keamanan Pasca Serah Terima (Untuk Klien)

- [ ] Mengganti password cPanel & akun billing hosting/domain.
- [ ] Mengganti password akun Admin Web melalui `admin.anhagroup.com`.
- [ ] Memastikan akses Google Play Console dan Firebase sudah dialihkan ke email resmi pemilik bisnis.
- [ ] Menyimpan file Keystore (`.jks`) + password + backup database awal di tempat aman.

| **Diserahkan Oleh** | **Diterima Oleh** |
|---|---|
| <br><br> | <br><br> |
| **( ________________________ )** | **( ________________________ )** |
