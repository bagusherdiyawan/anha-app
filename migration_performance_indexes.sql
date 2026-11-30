-- Migrasi Penambahan Index Performa untuk Shared Hosting (phpMyAdmin / MySQL 8 / MariaDB)
-- Jalankan file ini di phpMyAdmin apabila tidak menggunakan `php artisan migrate`.
-- Setiap perintah aman dijalankan satu per satu (lewati jika error Duplicate key name).

ALTER TABLE `barangs`
    ADD INDEX `idx_barangs_kode_barang` (`kode_barang`),
    ADD INDEX `idx_barangs_barcode` (`barcode`),
    ADD INDEX `idx_barangs_kode_kategori` (`kode_kategori`),
    ADD INDEX `idx_barangs_avail_stock` (`is_available`, `stock`),
    ADD INDEX `idx_barangs_nama_barang` (`nama_barang`);

ALTER TABLE `barangs_hrg_ritel`
    ADD INDEX `idx_hrg_ritel_barang_active` (`id_barang`, `is_active`);

ALTER TABLE `barangs_hrg_grosir`
    ADD INDEX `idx_hrg_grosir_barang_active` (`id_barang`, `is_active`);

ALTER TABLE `barangs_foto`
    ADD INDEX `idx_barangs_foto_barang` (`id_barang`);

ALTER TABLE `orders`
    ADD INDEX `idx_orders_user_created` (`user_id`, `created_at`),
    ADD INDEX `idx_orders_status_created` (`status`, `created_at`);

ALTER TABLE `order_items`
    ADD INDEX `idx_order_items_order_id` (`order_id`),
    ADD INDEX `idx_order_items_barang_id` (`barang_id`);

ALTER TABLE `keranjangs`
    ADD INDEX `idx_keranjangs_user_barang` (`user_id`, `barang_id`);

ALTER TABLE `users`
    ADD INDEX `idx_users_role_created` (`role`, `created_at`);

ALTER TABLE `point_transactions`
    ADD INDEX `idx_point_tx_created_type` (`created_at`, `type`);
