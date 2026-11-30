<?php

namespace App\Http\Controllers\Api\V1\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class OrderAdminController extends Controller
{
    public function __construct(private readonly OrderService $orderService)
    {
    }

    public function index(Request $request)
    {
        try {
            $limit = min(max((int) $request->get('limit', $request->get('per_page', 15)), 1), 100);
            $search = trim((string) $request->get('search', $request->get('q', '')));
            $status = $request->get('status');

            $query = Order::select(
                'id',
                'user_id',
                'invoice',
                'total',
                'status',
                'alamat_pengiriman',
                'estimated_points',
                'metode_pembayaran_id',
                'voucher_id',
                'discount_amount',
                'shipping_cost',
                'created_at'
            )
                ->with([
                    'user:id,name,email,phone,role',
                    'metode_pembayaran:id,nama,nomor,type',
                ])
                ->orderBy('created_at', 'desc');

            if ($search !== '') {
                $escaped = addcslashes($search, '%_\\');
                $query->where(function ($q) use ($escaped) {
                    $q->where('invoice', 'LIKE', "%{$escaped}%")
                      ->orWhereHas('user', function ($uq) use ($escaped) {
                          $uq->where('name', 'LIKE', "%{$escaped}%")
                             ->orWhere('phone', 'LIKE', "%{$escaped}%");
                      });
                });
            }

            if ($status && $status !== 'all') {
                $query->where('status', $status);
            }

            $orders = $query->paginate($limit);

            return response()->json([
                'success' => true,
                'data' => $orders,
            ]);
        } catch (\Exception $e) {
            Log::error('OrderAdminController::index gagal', ['exception' => $e]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data pesanan',
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $order = Order::select(
                'id',
                'user_id',
                'invoice',
                'total',
                'status',
                'alamat_pengiriman',
                'estimated_points',
                'metode_pembayaran_id',
                'voucher_id',
                'discount_amount',
                'shipping_cost',
                'created_at'
            )
                ->with([
                    'user:id,name,email,phone,role',
                    'orderItems:id,order_id,barang_id,qty,harga,subtotal',
                    'orderItems.barang:id,nama_barang,kode_barang,satuan,stock',
                    'alamat_pengiriman:id,label,recipient_name,phone,address,district,city,province,postal_code,notes',
                    'metode_pembayaran:id,nama,nomor,type,keterangan',
                    'voucher:id,code,discount_value,discount_type,max_discount',
                ])
                ->find($id);

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pesanan tidak ditemukan',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $order,
            ]);
        } catch (\Exception $e) {
            Log::error('OrderAdminController::show gagal', ['exception' => $e]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil detail pesanan',
            ], 500);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'status' => 'required|in:pending,paid,confirmed,processed,delivering,completed,cancelled',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $newStatus = $request->input('status');

            $result = DB::transaction(function () use ($id, $newStatus) {
                $order = Order::with('orderItems:id,order_id,barang_id,qty')
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->first();

                if (!$order) {
                    return ['status' => 404, 'message' => 'Data pesanan tidak ditemukan'];
                }

                $originalStatus = $order->status;

                // Pesanan yang sudah dibatalkan tidak boleh dibuka kembali (mencegah duplikasi stok)
                if ($originalStatus === 'cancelled' && $newStatus !== 'cancelled') {
                    return ['status' => 422, 'message' => 'Pesanan yang sudah dibatalkan tidak dapat diubah statusnya kembali.'];
                }

                $order->status = $newStatus;
                $order->save();

                // Kembalikan stok barang & voucher saat order dibatalkan (hanya sekali, di dalam lock)
                if ($newStatus === 'cancelled' && $originalStatus !== 'cancelled') {
                    $this->orderService->restoreStock($order);
                    $this->orderService->restoreVoucher($order);
                }

                // Award / clawback loyalty points secara idempoten
                if ($newStatus === 'completed') {
                    $this->orderService->awardPoints($order);
                } elseif ($newStatus === 'cancelled') {
                    $this->orderService->clawbackPoints($order);
                }

                return ['status' => 200, 'order' => $order];
            });

            if ($result['status'] !== 200) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], $result['status']);
            }

            return response()->json([
                'success' => true,
                'message' => 'Status pesanan berhasil diperbarui',
                'data' => $result['order'],
            ]);
        } catch (\Exception $e) {
            Log::error('OrderAdminController::updateStatus gagal', ['exception' => $e]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui status pesanan',
            ], 500);
        }
    }
}
