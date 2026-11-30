# Formulir User Acceptance Test (UAT) — Sistem ANHA Electrical
**Versi Sistem**: Backend & Web Admin **v1.0.8** | Mobile App **v1.0.7**  
**Tanggal Pengujian**: ____ / ____ / 2026  
**Penguji (Klien)**: ______________________________  
**Pendamping (Pengembang)**: ______________________________  

> **Petunjuk Pengisian:** Beri tanda centang (`✓`) pada kolom **Lulus** jika fitur berjalan sesuai harapan, atau **Gagal** disertai catatan kendala pada kolom **Catatan**.

---

## A. Pengujian Web Admin (`admin.anhagroup.com`)

| No | Modul | Skenario Pengujian | Hasil yang Diharapkan | Lulus | Gagal | Catatan |
|:---:|:---|:---|:---|:---:|:---:|:---|
| 1 | **Autentikasi** | Login menggunakan email & password admin yang salah. | Sistem menolak login dengan pesan error yang jelas. | `[ ]` | `[ ]` | |
| 2 | **Autentikasi** | Login menggunakan email & password admin yang benar. | Berhasil masuk ke halaman Dashboard & sesi aktif. | `[ ]` | `[ ]` | |
| 3 | **Dashboard** | Buka halaman utama Dashboard & refresh beberapa kali. | Grafik/KPI/ringkasan tampil cepat tanpa error `Connection reset by peer`. | `[ ]` | `[ ]` | |
| 4 | **Katalog — Produk** | Cari produk menggunakan **Nama Barang**. | Daftar produk sesuai kata kunci tampil. | `[ ]` | `[ ]` | |
| 5 | **Katalog — Produk** | Cari produk menggunakan **Kode Barang** dan **Barcode**. | Produk dengan kode/barcode yang dicari tampil di urutan teratas. | `[ ]` | `[ ]` | |
| 6 | **Katalog — Produk** | Kombinasikan pencarian kode dengan filter **Kategori** atau **Status Ritel/Grosir**. | Hasil tetap akurat sesuai filter yang dipilih. | `[ ]` | `[ ]` | |
| 7 | **Katalog — Produk** | Tambah produk baru, edit produk (termasuk foto), ubah status Ritel/Grosir, dan ubah Ketersediaan (Tersedia/Habis). | Data tersimpan di server, foto tampil normal, dan status berubah sesuai aksi. | `[ ]` | `[ ]` | |
| 8 | **Katalog — Kategori & Satuan** | Buka, tambah, dan edit data Kategori serta Satuan. | Data tersimpan dan langsung muncul di dropdown form Produk. | `[ ]` | `[ ]` | |
| 9 | **Transaksi — Pesanan** | Buka daftar Pesanan, lihat detail pesanan, dan ubah status pesanan. | Detail item & total sesuai, status pesanan terbarui. | `[ ]` | `[ ]` | |
| 10 | **Program — Banner & Notifikasi** | Tambah/edit Banner promo dan kirim/kelola Notifikasi. | Banner & notifikasi tersimpan tanpa error. | `[ ]` | `[ ]` | |
| 11 | **Program — Reward & Klaim** | Tambah Reward (cari produk pakai **nama/kode**), aktifkan/nonaktifkan, dan proses status Klaim Hadiah. | Autocomplete produk mencari nama & kode; status klaim berubah. | `[ ]` | `[ ]` | |
| 12 | **Program — Kritik & Saran** | Lihat daftar kritik & saran dan kirim balasan admin. | Balasan tersimpan dan terbaca di aplikasi mobile pelanggan. | `[ ]` | `[ ]` | |
| 13 | **Laporan** | Buka Laporan Penjualan, Laporan Pelanggan, dan Laporan Poin dengan filter tanggal/kata kunci. | Ringkasan dan tabel laporan tampil lengkap. | `[ ]` | `[ ]` | |
| 14 | **Sistem — Pengaturan & Rekening** | Ubah konfigurasi kontak WhatsApp/toko, tambah/toggle Rekening Toko, dan kelola Pengguna/Admin. | Perubahan tersimpan; rekening aktif tampil di aplikasi mobile. | `[ ]` | `[ ]` | |
| 15 | **Logout** | Klik Logout di sidebar kiri bawah. | Sesi keluar dan kembali ke halaman Login. | `[ ]` | `[ ]` | |

---

## B. Pengujian Aplikasi Mobile Android (`com.electrical.anha_mobile`)

| No | Modul | Skenario Pengujian | Hasil yang Diharapkan | Lulus | Gagal | Catatan |
|:---:|:---|:---|:---|:---:|:---:|:---|
| 1 | **Login Pelanggan** | Login menggunakan **Kode Login** akun ritel yang dibuat di Web Admin. | Berhasil masuk ke halaman Beranda (*Home*). | `[ ]` | `[ ]` | |
| 2 | **Beranda & Kategori** | Cek tampilan Banner, Kategori, dan Produk Terbaru di Beranda. | Gambar dan harga tampil sesuai role akun (ritel tidak melihat harga grosir). | `[ ]` | `[ ]` | |
| 3 | **Pencarian & Barcode** | Cari produk berdasarkan **nama**, **kode barang**, serta scan **barcode**. | Produk ditemukan dengan harga dan stok yang sesuai. | `[ ]` | `[ ]` | |
| 4 | **Alamat (Peta OSM)** | Tambah alamat pengiriman baru dan geser pin lokasi pada peta OpenStreetMap. | Alamat dan koordinat tersimpan sebagai alamat pengiriman. | `[ ]` | `[ ]` | |
| 5 | **Keranjang & Voucher** | Tambah produk ke keranjang, ubah jumlah (`+`/`-`), dan uji kode voucher valid/tidak valid. | Subtotal akurat; voucher tidak valid ditolak oleh server. | `[ ]` | `[ ]` | |
| 6 | **Checkout COD & Poin** | Lakukan checkout pesanan COD sampai layar *Pesanan Berhasil*. | Nomor invoice terbentuk dan estimasi perolehan poin tampil benar. | `[ ]` | `[ ]` | |
| 7 | **Riwayat & Tracking Pesanan** | Buka tab Pesanan, cek detail status pesanan, dan konfirmasi penerimaan barang. | Status pesanan sinkron dengan Web Admin. | `[ ]` | `[ ]` | |
| 8 | **Poin & Klaim Hadiah** | Cek saldo poin, tukar reward, dan lihat kode klaim / riwayat penukaran. | Saldo poin berkurang dan kode klaim muncul untuk ditukar di toko. | `[ ]` | `[ ]` | |
| 9 | **Profil, Notifikasi & Feedback** | Edit profil, cek daftar notifikasi, kirim kritik & saran, dan klik tombol WhatsApp CS. | Data tersimpan, notifikasi terbaca, dan WA mengarah ke nomor toko. | `[ ]` | `[ ]` | |

---

## C. Keamanan & Stabilitas Server

| No | Pengecekan | Hasil yang Diharapkan | Lulus | Gagal | Catatan |
|:---:|:---|:---|:---:|:---:|:---|
| 1 | Akses langsung `https://api.anhagroup.com/.env` dan `/error_log` di browser. | Mengembalikan **403 Forbidden** atau **404 Not Found** (tidak bisa diunduh). | `[ ]` | `[ ]` | |
| 2 | Akses halaman Web Admin saat beban normal maupun refresh berulang. | Tidak muncul halaman error mentah `Connection reset by peer`. | `[ ]` | `[ ]` | |

---

## D. Keputusan Akhir UAT

- `[ ]` **DITERIMA SEPENUHNYA** — Seluruh fungsi utama berjalan sesuai kebutuhan dan sistem siap digunakan di produksi.
- `[ ]` **DITERIMA DENGAN CATATAN** — Minor bug pada kolom catatan akan diselesaikan dalam masa garansi.
- `[ ]` **DITOLAK / PERLU PERBAIKAN ULANG** — Terdapat kendala mayor (sebutkan pada catatan).

| **Disetujui Oleh (Klien)** | **Diverifikasi Oleh (Pengembang)** |
|---|---|
| <br><br><br> | <br><br><br> |
| **( ________________________ )** | **( ________________________ )** |
| Tanggal: ____ / ____ / 2026 | Tanggal: ____ / ____ / 2026 |
