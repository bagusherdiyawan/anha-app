# Berita Acara Serah Terima (BAST) Pekerjaan Sistem
**Nomor Dokumen**: `BAST/ANHA/____/2026`  
**Tanggal Serah Terima**: ____ November 2026  
**Nama Proyek**: Pengembangan & Pembaruan Sistem Aplikasi ANHA Electrical (Backend API, Web Admin Dashboard, dan Aplikasi Mobile Android)  

---

## 1. Para Pihak

Yang bertanda tangan di bawah ini:

1. **Pihak Pertama (Pengembang / Pelaksana)**  
   - **Nama**: ________________________________________  
   - **Jabatan**: ________________________________________  
   - **Instansi / Tim**: ________________________________________  
   - **Kontak (Email / Telp)**: ________________________________________  

2. **Pihak Kedua (Klien / Penerima)**  
   - **Nama**: ________________________________________  
   - **Jabatan**: ________________________________________  
   - **Perusahaan / Toko**: ANHA Electrical (`anhagroup.com`)  
   - **Kontak (Email / Telp)**: ________________________________________  

---

## 2. Pernyataan Serah Terima

Pihak Pertama menyatakan telah menyelesaikan pekerjaan pengembangan, pembaruan, dan pengujian sistem **ANHA Electrical** serta menyerahkan hasil pekerjaan (*deliverables*) kepada Pihak Kedua. Pihak Kedua menyatakan telah menerima dan memeriksa hasil pekerjaan tersebut dalam kondisi baik dan berfungsi sesuai kesepakatan.

---

## 3. Daftar Hasil Pekerjaan (*Deliverables*) yang Diserahkan

| No | Komponen / Aset | Deskripsi & Versi | Status |
|:---:|:---|:---|:---:|
| 1 | **Backend REST API** | Laravel REST API (`api.anhagroup.com`) — paket rilis **v1.0.8** (keamanan auth admin, optimasi query, index database, pencarian produk kode/nama/barcode, proteksi race condition transaksi & poin). | `[ ] Diterima` |
| 2 | **Web Admin Dashboard** | Laravel Web Admin (`anha-laravel-app`) — paket rilis **v1.0.8** (manajemen katalog, pesanan, program reward, laporan, rekening toko, pengguna, serta perbaikan stabilitas koneksi API & pencarian kode produk). | `[ ] Diterima` |
| 3 | **Aplikasi Mobile Android** | Aplikasi Flutter (`com.electrical.anha_mobile`) — file **AAB / APK** (`app-release-v1.0.7.aab` / `.apk`) beserta source code `anha_mobile/`. | `[ ] Diterima` |
| 4 | **Database & Migrasi** | Struktur database MySQL + script migrasi & optimasi 15 index performa (`migration_performance_indexes.sql`). | `[ ] Diterima` |
| 5 | **Aset & Kredensial** | Daftar akses server/cPanel, database, akun admin awal, Play Console, Firebase, keystore Android, dan repository kode (terlampir pada dokumen terpisah). | `[ ] Diterima` |
| 6 | **Dokumentasi Sistem** | Panduan Deploy Shared Hosting, User Manual Web Admin, User Manual Mobile, Form UAT, Spesifikasi Teknis, dan Changelog Rilis. | `[ ] Diterima` |

---

## 4. Ruang Lingkup Garansi & Maintenance Pasca-Rilis

### A. Masa Garansi (*Warranty Period*)
- Pihak Pertama memberikan masa garansi perbaikan bug (*bug fixing*) selama **30 (tiga puluh) hari kalender** terhitung sejak tanggal BAST ini ditandatangani (berlaku hingga tanggal: `____ / ____ / 2026`).

### B. Yang Termasuk dalam Ruang Lingkup Garansi (Gratis)
1. Perbaikan error/bug fungsi pada fitur yang sudah disepakati dan diserahterimakan (Web Admin, Backend API, dan Aplikasi Mobile sesuai versi rilis).
2. Penyesuaian bug tampilan (*UI glitch*) yang mengganggu alur transaksi atau operasional utama.
3. Konsultasi ringan terkait penggunaan sistem oleh tim admin melalui chat/telepon pada jam kerja.

### C. Yang TIDAK Termasuk dalam Garansi (Di luar Cakupan / Perlu Kesepakatan Baru)
1. Penambahan fitur baru, modul baru, atau perubahan alur bisnis di luar spesifikasi yang telah diserahterimakan.
2. Gangguan yang disebabkan oleh pihak ketiga atau infrastruktur klien, termasuk:
   - *Downtime*, limitasi resource, atau perubahan konfigurasi sepihak pada server shared hosting/cPanel, domain, DNS, atau SSL.
   - Perubahan kebijakan Google Play Store, Firebase, atau API pihak ketiga (mis. WhatsApp/OpenStreetMap).
3. Kerusakan data akibat kelalaian pengguna (misalnya penghapusan data massal oleh admin, kebocoran password admin, atau modifikasi kode/database langsung di server oleh pihak lain tanpa koordinasi).
4. Permintaan build/rilis ulang aplikasi ke Google Play Store akibat perubahan aset toko (logo, nama aplikasi) setelah masa serah terima.

### D. SLA Penanganan Selama Masa Garansi
- **Bug Kritis** *(aplikasi/web tidak dapat diakses atau transaksi/checkout gagal total)*: respon awal maksimal **1×24 jam** pada hari kerja.
- **Bug Minor** *(kendala tampilan atau non-kritis)*: ditangani maksimal **2–3 hari kerja**.

---

## 5. Penutup

Demikian Berita Acara Serah Terima (BAST) ini dibuat dalam rangkap 2 (dua) yang masing-masing mempunyai kekuatan hukum yang sama setelah ditandatangani oleh kedua belah pihak.

| **Pihak Pertama (Pengembang)** | **Pihak Kedua (Klien / Penerima)** |
|---|---|
| <br><br><br> | <br><br><br> |
| **( ________________________ )** | **( ________________________ )** |
| Tanggal: ____ / ____ / 2026 | Tanggal: ____ / ____ / 2026 |
