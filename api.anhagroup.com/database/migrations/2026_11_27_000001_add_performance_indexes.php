<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function indexExists(string $table, string $indexName): bool
    {
        $database = DB::getDatabaseName();
        $result = DB::select(
            'SELECT 1 FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ? LIMIT 1',
            [$database, $table, $indexName]
        );

        return !empty($result);
    }

    private function addIndexIfMissing(string $table, array|string $columns, string $indexName): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        $columnList = is_array($columns) ? $columns : [$columns];
        foreach ($columnList as $column) {
            if (!Schema::hasColumn($table, $column)) {
                return;
            }
        }

        if ($this->indexExists($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columnList, $indexName) {
            $blueprint->index($columnList, $indexName);
        });
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (!Schema::hasTable($table) || !$this->indexExists($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName) {
            $blueprint->dropIndex($indexName);
        });
    }

    public function up(): void
    {
        // barangs: pencarian kode, barcode, kategori, stok/ketersediaan, nama
        $this->addIndexIfMissing('barangs', 'kode_barang', 'idx_barangs_kode_barang');
        $this->addIndexIfMissing('barangs', 'barcode', 'idx_barangs_barcode');
        $this->addIndexIfMissing('barangs', 'kode_kategori', 'idx_barangs_kode_kategori');
        $this->addIndexIfMissing('barangs', ['is_available', 'stock'], 'idx_barangs_avail_stock');
        $this->addIndexIfMissing('barangs', 'nama_barang', 'idx_barangs_nama_barang');

        // harga & foto produk
        $this->addIndexIfMissing('barangs_hrg_ritel', ['id_barang', 'is_active'], 'idx_hrg_ritel_barang_active');
        $this->addIndexIfMissing('barangs_hrg_grosir', ['id_barang', 'is_active'], 'idx_hrg_grosir_barang_active');
        $this->addIndexIfMissing('barangs_foto', 'id_barang', 'idx_barangs_foto_barang');

        // orders & order_items: dashboard, laporan penjualan, riwayat user
        $this->addIndexIfMissing('orders', ['user_id', 'created_at'], 'idx_orders_user_created');
        $this->addIndexIfMissing('orders', ['status', 'created_at'], 'idx_orders_status_created');
        $this->addIndexIfMissing('order_items', 'order_id', 'idx_order_items_order_id');
        $this->addIndexIfMissing('order_items', 'barang_id', 'idx_order_items_barang_id');

        // keranjangs, users, point_transactions
        $this->addIndexIfMissing('keranjangs', ['user_id', 'barang_id'], 'idx_keranjangs_user_barang');
        $this->addIndexIfMissing('users', ['role', 'created_at'], 'idx_users_role_created');
        $this->addIndexIfMissing('point_transactions', ['created_at', 'type'], 'idx_point_tx_created_type');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('barangs', 'idx_barangs_kode_barang');
        $this->dropIndexIfExists('barangs', 'idx_barangs_barcode');
        $this->dropIndexIfExists('barangs', 'idx_barangs_kode_kategori');
        $this->dropIndexIfExists('barangs', 'idx_barangs_avail_stock');
        $this->dropIndexIfExists('barangs', 'idx_barangs_nama_barang');

        $this->dropIndexIfExists('barangs_hrg_ritel', 'idx_hrg_ritel_barang_active');
        $this->dropIndexIfExists('barangs_hrg_grosir', 'idx_hrg_grosir_barang_active');
        $this->dropIndexIfExists('barangs_foto', 'idx_barangs_foto_barang');

        $this->dropIndexIfExists('orders', 'idx_orders_user_created');
        $this->dropIndexIfExists('orders', 'idx_orders_status_created');
        $this->dropIndexIfExists('order_items', 'idx_order_items_order_id');
        $this->dropIndexIfExists('order_items', 'idx_order_items_barang_id');

        $this->dropIndexIfExists('keranjangs', 'idx_keranjangs_user_barang');
        $this->dropIndexIfExists('users', 'idx_users_role_created');
        $this->dropIndexIfExists('point_transactions', 'idx_point_tx_created_type');
    }
};
