<?php

namespace App\Http\Controllers\Api\V1\user;

use App\Http\Controllers\Controller;
// use App\Mail\NotifCheckout;
use App\Models\Alamat;
use App\Models\Barang;
use App\Models\Keranjang;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SystemConfig;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use DomainException;
use Throwable;

class CheckoutController extends Controller
{
    private function priceRelationForRole(?string $role): string
    {
        return $role === 'grosir'
            ? 'barang.hargaGrosir:id,id_barang,harga,is_active'
            : 'barang.hargaRitel:id,id_barang,harga,is_active';
    }

    private function syncLoadedCartPrices($keranjangs, ?string $role): void
    {
        foreach ($keranjangs as $item) {
            $latestPrice = $item->barang?->activePriceForRole($role);

            if ($latestPrice !== null && (int) $item->harga !== (int) $latestPrice) {
                $item->harga = $latestPrice;
                $item->subtotal = $latestPrice * $item->qty;
                $item->save();
            }
        }
    }

    private function ordersHasShippingCostColumn(): bool
    {
        return (bool) Cache::remember('schema:orders:has_shipping_cost', 3600, fn () => Schema::hasColumn('orders', 'shipping_cost'));
    }

    /**
     * Cari voucher milik user berdasarkan kode, validasi status & minimum belanja.
     * Melempar DomainException dengan pesan yang jelas kalau tidak valid.
     */
    private function resolveVoucher(Request $request, int $subtotal, bool $forUpdate = false): ?Voucher
    {
        $code = trim((string) $request->voucher_code);
        if ($code === '') {
            return null;
        }

        $query = Voucher::where('user_id', $request->user()->id)
            ->where('code', $code);

        if ($forUpdate) {
            $query->lockForUpdate();
        }

        $voucher = $query->first();

        if (!$voucher || $voucher->is_used) {
            throw new DomainException('Voucher tidak ditemukan atau sudah digunakan.');
        }

        if ($voucher->expires_at && $voucher->expires_at->isPast()) {
            throw new DomainException('Voucher sudah kedaluwarsa.');
        }

        if ($subtotal < $voucher->min_purchase) {
            throw new DomainException('Belanja belum memenuhi minimum Rp' . number_format($voucher->min_purchase, 0, ',', '.') . ' untuk voucher ini.');
        }

        return $voucher;
    }

    private function resolveShippingConfig(): array
    {
        $enabled = filter_var(SystemConfig::get('shipping_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $flatRate = max(0, (int) SystemConfig::get('shipping_flat_rate', 0));
        $effectiveCost = $enabled ? $flatRate : 0;

        return [
            'shipping_enabled' => $enabled,
            'shipping_flat_rate' => $flatRate,
            'shipping_cost' => $effectiveCost,
        ];
    }

    public function ctrl_checkout_pre(Request $request)
    {
        $role = $request->user()->role;

        $keranjang = Keranjang::select('id', 'user_id', 'barang_id', 'qty', 'harga', 'subtotal')
            ->with([
                'barang:id,nama_barang,kode_barang,satuan,deskripsi,rating',
                'barang.satuanBarang' => fn ($q) => $q->withTrashed()->select('id', 'nama'),
                $this->priceRelationForRole($role),
            ])
            ->where('user_id', $request->user()->id)
            ->get();

        $this->syncLoadedCartPrices($keranjang, $role);

        foreach ($keranjang as $item) {
            if ($item->barang) {
                $satuanNama = $item->barang->resolvedSatuanName();
                $item->barang->setAttribute('satuan_nama', $satuanNama);
                $item->barang->setAttribute('satuan', $satuanNama);
                $item->barang->makeHidden(['hargaRitel', 'hargaGrosir']);
            }
        }

        $subtotal_all = (int) $keranjang->sum('subtotal');
        $pointsRate = (int) SystemConfig::points_rate_per_point();
        $total_point = ($keranjang->count() > 0 && $pointsRate > 0) ? intdiv($subtotal_all, $pointsRate) : 0;
        $minimumPurchase = (int) SystemConfig::get('minimum_purchase_amount', 0);
        $shipping = $this->resolveShippingConfig();

        $discount = 0;
        $voucherValid = true;
        $voucherError = null;

        if ($request->filled('voucher_code')) {
            try {
                $voucher = $this->resolveVoucher($request, $subtotal_all);
                $discount = $voucher ? (int) $voucher->calculateDiscount($subtotal_all) : 0;
            } catch (DomainException $e) {
                $voucherValid = false;
                $voucherError = $e->getMessage();
            }
        }

        $totalAfterDiscount = max(0, $subtotal_all - $discount);

        return response()->json([
            'success' => true,
            'message' => 'Persiapan checkout berhasil ditampilkan',
            'total_items' => $keranjang->count(),
            'data' => $keranjang,
            'estimasi_poin' => $total_point,
            'subtotal_barang' => $subtotal_all,
            'minimum_purchase_amount' => $minimumPurchase,
            'is_eligible_checkout' => $subtotal_all >= $minimumPurchase,
            'shipping_enabled' => $shipping['shipping_enabled'],
            'shipping_flat_rate' => $shipping['shipping_flat_rate'],
            'shipping_cost' => $shipping['shipping_cost'],
            'voucher_code' => $request->voucher_code,
            'voucher_valid' => $voucherValid,
            'voucher_error' => $voucherError,
            'discount_amount' => $discount,
            'total_after_discount' => $totalAfterDiscount,
            'grand_total' => $totalAfterDiscount + $shipping['shipping_cost'],
        ]);
    }

    public function ctrl_checkout(Request $request)
    {
        $userId = $request->user()->id;
        $role = $request->user()->role;

        try {
            $order = DB::transaction(function () use ($request, $userId, $role) {
                // Kunci baris keranjang user agar request checkout ganda tidak membuat 2 order
                $keranjang = Keranjang::select('id', 'user_id', 'barang_id', 'qty', 'harga', 'subtotal')
                    ->with([
                        'barang:id,nama_barang,kode_barang,satuan,stock,is_available',
                        $this->priceRelationForRole($role),
                    ])
                    ->where('user_id', $userId)
                    ->orderBy('barang_id')
                    ->lockForUpdate()
                    ->get();

                if ($keranjang->isEmpty()) {
                    throw new DomainException('Keranjang kosong');
                }

                $this->syncLoadedCartPrices($keranjang, $role);

                $subtotal_all = (int) $keranjang->sum('subtotal');
                $pointsRate = (int) SystemConfig::points_rate_per_point();
                $total_point = $pointsRate > 0 ? intdiv($subtotal_all, $pointsRate) : 0;

                $minimumPurchase = (int) SystemConfig::get('minimum_purchase_amount', 0);
                if ($minimumPurchase > 0 && $subtotal_all < $minimumPurchase) {
                    throw new DomainException('Minimal belanja Rp' . number_format($minimumPurchase, 0, ',', '.') . ' untuk bisa checkout.');
                }

                $voucher = $this->resolveVoucher($request, $subtotal_all, true);
                $discount = $voucher ? (int) $voucher->calculateDiscount($subtotal_all) : 0;

                $alamatId = $request->alamat ?: Order::alamatDefault($request);
                if (!$alamatId) {
                    throw new DomainException('Alamat pengiriman belum dipilih. Silakan tambahkan alamat terlebih dahulu.');
                }

                $alamat = Alamat::select('id', 'user_id')->where('id', $alamatId)->where('user_id', $userId)->first();
                if (!$alamat) {
                    throw new DomainException('Alamat pengiriman tidak valid.');
                }

                foreach ($keranjang as $item) {
                    if (!$item->barang || $item->barang->activePriceForRole($role) === null) {
                        $nama = $item->barang?->nama_barang ?? ('#' . $item->barang_id);
                        throw new DomainException("Barang {$nama} tidak aktif atau stok habis. Silakan hapus dari keranjang.");
                    }
                }

                // Kunci baris barang secara berurutan (barang_id ASC) untuk cegah deadlock & overselling
                $lockedBarangs = Barang::select('id', 'nama_barang', 'stock', 'is_available')
                    ->whereIn('id', $keranjang->pluck('barang_id')->all())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($keranjang as $item) {
                    $barang = $lockedBarangs->get($item->barang_id);
                    if (!$barang || !$barang->is_available) {
                        $nama = $item->barang?->nama_barang ?? ('#' . $item->barang_id);
                        throw new DomainException("Barang {$nama} sedang dinonaktifkan oleh toko.");
                    }
                    if ($barang->stock < $item->qty) {
                        throw new DomainException("Stok {$barang->nama_barang} tidak mencukupi.");
                    }
                }

                $shipping = $this->resolveShippingConfig();
                $shippingCost = $shipping['shipping_cost'];
                $grandTotal = max(0, $subtotal_all - $discount) + $shippingCost;

                $orderPayload = [
                    'user_id' => $userId,
                    'invoice' => 'INV-' . time() . random_int(100, 999),
                    'total' => $grandTotal,
                    'status' => 'pending',
                    'alamat_pengiriman' => $alamat->id,
                    'estimated_points' => $total_point,
                    'metode_pembayaran_id' => 1,
                    'voucher_id' => $voucher?->id,
                    'discount_amount' => $discount,
                ];

                if ($this->ordersHasShippingCostColumn()) {
                    $orderPayload['shipping_cost'] = $shippingCost;
                }

                $order = Order::create($orderPayload);

                foreach ($keranjang as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'barang_id' => $item->barang_id,
                        'qty' => $item->qty,
                        'harga' => $item->harga,
                        'subtotal' => $item->subtotal,
                    ]);

                    Barang::where('id', $item->barang_id)->decrement('stock', $item->qty);
                }

                if ($voucher) {
                    $voucher->update([
                        'is_used' => true,
                        'used_at' => now(),
                        'used_in_order_id' => $order->id,
                    ]);
                }

                Keranjang::where('user_id', $userId)->delete();

                return $order;
            });

            $order->load([
                'orderItems:id,order_id,barang_id,qty,harga,subtotal',
                'orderItems.barang:id,nama_barang,kode_barang,satuan,stock,is_available',
                'alamat_pengiriman:id,label,recipient_name,phone,address,district,city,province,postal_code,notes',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Checkout berhasil!',
                'data' => $order,
            ]);
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Checkout gagal: ' . $e->getMessage(),
            ], 400);
        } catch (Throwable $e) {
            Log::error('CheckoutController::ctrl_checkout gagal', ['exception' => $e, 'user_id' => $userId]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses checkout. Silakan coba lagi.',
            ], 500);
        }
    }
}
