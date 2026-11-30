# Panduan Penggunaan Web Admin (User Manual)
**Sistem**: ANHA Electrical Web Admin Dashboard  
**URL Akses**: `https://admin.anhagroup.com`  
**Diperuntukkan Bagi**: Tim Admin & Operasional Toko ANHA Electrical  

---

## 1. Login & Keluar (Logout)
1. Buka `https://admin.anhagroup.com/login`.
2. Masukkan **Email** dan **Password** akun admin Anda, lalu klik **Masuk**.
   - *Catatan:* Sejak versi v1.0.8, akun admin **wajib** login dengan password yang valid. Sesi login admin berlaku selama **12 jam** demi keamanan.
3. Untuk mengubah nama atau password pribadi, klik **nama/avatar profil Anda** di bagian kiri bawah sidebar.
4. Setelah selesai bekerja, klik tombol **Logout** di kiri bawah sidebar.

---

## 2. Menu UTAMA — Dashboard
- Menampilkan ringkasan performa toko: statistik pesanan, pendapatan, grafik transaksi, serta daftar pesanan terbaru.
- Jika muncul pesan *"Koneksi ke server sedang terganggu"*, cukup klik tombol **Muat Ulang** / refresh browser beberapa saat kemudian.

---

## 3. Menu KATALOG

### 3.1 Produk (`/katalog/produk`)
Digunakan untuk mengelola seluruh daftar barang listrik yang tampil di aplikasi mobile.
- **Mencari Produk:** Ketik **Nama Barang**, **Kode Barang**, atau **Barcode** di kolom *Cari*, lalu pilih filter **Status Ritel**, **Status Grosir**, **Kategori**, atau **Limit** (maksimal 100 per halaman), kemudian klik **Terapkan**.
- **Tambah Produk:** Klik **Tambah Produk** → isi Nama Barang, Kode Barang (maks 6 karakter), Barcode (opsional), Kategori, Satuan, Harga Ritel, Harga Grosir, Rating (0–5), Stok, Deskripsi, serta centang status aktif Ritel/Grosir/Ketersediaan → upload foto produk (JPG/PNG/WEBP) → klik **Simpan**.
- **Edit Produk:** Klik **Edit** pada baris produk. Foto lama yang tidak ingin dihapus tetap dipertahankan otomatis; Anda dapat menambah foto baru atau menghapus foto yang ada.
- **Aksi Cepat di Tabel:**
  - **Tandai Habis / Tersedia:** Mengubah status ketersediaan barang tanpa membuka form edit.
  - **Aktifkan / Matikan Ritel & Grosir:** Mengatur apakah barang tampil untuk pelanggan Ritel dan/atau Grosir.
  - **Hapus:** Menghapus produk dari katalog.

### 3.2 Kategori (`/katalog/kategori`)
- Mengelola kategori barang (Kode, Nama, Deskripsi, Foto icon, status **Landing** untuk tampil di beranda mobile, dan **Status Aktif**).

### 3.3 Satuan (`/katalog/satuan`)
- Mengelola daftar satuan produk (misalnya `Pcs`, `Meter`, `Roll`, `Box`, `Set`).

---

## 4. Menu TRANSAKSI — Pesanan (`/transaksi/pesanan`)
Digunakan untuk memantau dan memproses pesanan yang masuk dari aplikasi mobile.
1. Filter pesanan berdasarkan kata kunci (nomor invoice / nama pelanggan) atau status pesanan.
2. Klik **Detail** pada salah satu pesanan untuk melihat daftar item barang, total tagihan, metode pembayaran, alamat pengiriman, serta catatan pelanggan.
3. Ubah status pesanan sesuai progres pengiriman (misalnya dari diproses → dikirim → selesai). Jika pesanan dibatalkan, sistem otomatis mengembalikan stok produk.

---

## 5. Menu PROGRAM

### 5.1 Banner (`/program/banner`)
- Mengelola gambar banner promo yang muncul di carousel beranda aplikasi mobile.

### 5.2 Notifikasi (`/program/notifikasi`)
- Mengirim dan mengelola *push notification* ke pelanggan (Judul, Kategori, Pesan, Tautan aksi, dan Gambar opsional).

### 5.3 Program Reward (`/program/program-reward`)
- Membuat katalog hadiah penukaran poin pelanggan:
  1. Klik **Tambah Reward**.
  2. Pada kolom **Pilih barang**, ketik **nama atau kode produk**, lalu pilih produk dari daftar saran.
  3. Isi **Poin dibutuhkan**, **Stok** hadiah, dan centang **Aktif**, lalu klik **Simpan**.

### 5.4 Klaim Hadiah (`/program/klaim-hadiah`)
- Memantau penukaran poin oleh pelanggan beserta **Kode Klaim** uniknya.
- Saat pelanggan datang ke toko atau hadiah dikirim, ubah status klaim menjadi **Sudah Diambil / Selesai**.

### 5.5 Kritik & Saran (`/program/kritik-saran`)
- Membaca masukan beserta foto lampiran dari pelanggan dan mengirimkan **Balasan Admin** yang langsung tampil di aplikasi mobile pelanggan.

---

## 6. Menu LAPORAN
1. **Laporan Penjualan (`/laporan/penjualan`):** Ringkasan omzet, total pesanan, rata-rata nilai pesanan, pesanan batal, serta daftar transaksi sesuai rentang tanggal.
2. **Laporan Pelanggan (`/laporan/pelanggan`):** Total pelanggan, pendaftar bulan ini, pelanggan aktif 30 hari terakhir, dan total belanja per pelanggan.
3. **Laporan Poin (`/laporan/poin`):** Rekap poin didapat (*earn*), poin ditukar (*redeem*), penyesuaian (*adjustment*), dan riwayat transaksi poin.

---

## 7. Menu SISTEM

### 7.1 Pengaturan (`/sistem/pengaturan`)
- Mengatur konfigurasi global aplikasi seperti nomor WhatsApp CS, template pesan WhatsApp, nomor telepon toko, email kontak, serta mengelola daftar akun **Admin** (tambah admin baru, aktif/nonaktifkan, atau hapus).
- Tersedia tombol **Bersihkan Cache** jika perubahan pengaturan perlu langsung disegarkan.

### 7.2 Rekening Toko (`/sistem/rekening`)
- Mengatur daftar rekening bank, QRIS, atau metode pembayaran yang ditampilkan ke pelanggan di aplikasi mobile.
- Gunakan tombol toggle aktif/nonaktif untuk menampilkan atau menyembunyikan metode pembayaran tertentu dengan cepat.

### 7.3 Pengguna (`/sistem/pengguna`)
- Mengelola data akun pelanggan (**Ritel** maupun **Grosir**) serta **Kode Login** yang digunakan pelanggan untuk masuk ke aplikasi mobile.
- Admin dapat membuat user baru, mengedit data/kode akses, melihat detail poin/riwayat pengguna, atau menonaktifkan akun jika diperlukan.
