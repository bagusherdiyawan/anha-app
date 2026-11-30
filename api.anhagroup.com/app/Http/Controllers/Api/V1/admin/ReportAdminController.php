<?php

namespace App\Http\Controllers\Api\V1\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportAdminController extends Controller
{
    private function resolvePerPage(Request $request, int $default = 15, int $max = 100): int
    {
        $raw = $request->get('per_page', $request->get('limit', $default));
        if ($raw === 'all') {
            return $max;
        }

        $parsed = (int) $raw;

        return $parsed > 0 ? min($parsed, $max) : $default;
    }

    /**
     * Laporan Penjualan
     */
    public function sales(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate   = $request->get('end_date', Carbon::now()->toDateString());
        $groupBy   = $request->get('group_by', 'day'); // day | month
        $perPage   = $this->resolvePerPage($request, 15);

        $dateFormat = $groupBy === 'month' ? '%Y-%m' : '%Y-%m-%d';
        $range = [$startDate . ' 00:00:00', $endDate . ' 23:59:59'];

        // 1 query conditional aggregation menggantikan 2 full scan orders
        $summary = DB::table('orders')
            ->whereBetween('created_at', $range)
            ->selectRaw("
                SUM(CASE WHEN status != 'cancelled' THEN 1 ELSE 0 END) as total_orders,
                COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total ELSE 0 END), 0) as total_revenue,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count
            ")
            ->first();

        $totalOrders = (int) ($summary->total_orders ?? 0);
        $totalRevenue = (int) ($summary->total_revenue ?? 0);
        $cancelledCount = (int) ($summary->cancelled_count ?? 0);

        // Chart data (grouped by day/month)
        $chartData = DB::table('orders')
            ->whereBetween('created_at', $range)
            ->where('status', '!=', 'cancelled')
            ->selectRaw("DATE_FORMAT(created_at, '$dateFormat') as period, COUNT(*) as orders, COALESCE(SUM(total), 0) as revenue")
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        // Recent orders table
        $orders = DB::table('orders')
            ->join('users', 'orders.user_id', '=', 'users.id')
            ->whereBetween('orders.created_at', $range)
            ->select(
                'orders.id',
                'orders.invoice',
                'orders.total',
                'orders.status',
                'orders.created_at',
                'users.name as customer_name',
                'users.email as customer_email'
            )
            ->orderBy('orders.created_at', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total_orders'   => $totalOrders,
                    'total_revenue'  => $totalRevenue,
                    'avg_order'      => $totalOrders > 0 ? round($totalRevenue / $totalOrders) : 0,
                    'cancelled'      => $cancelledCount,
                ],
                'chart'   => $chartData,
                'orders'  => $orders,
            ],
        ]);
    }

    /**
     * Laporan Stok
     */
    public function stock(Request $request)
    {
        $search    = trim((string) $request->get('search', $request->get('q', '')));
        $threshold = max(1, (int) $request->get('threshold', 10));
        $category  = $request->get('category');
        $perPage   = $this->resolvePerPage($request, 20);

        // 1 query conditional aggregation menggantikan 4 full scan barangs
        $summary = DB::table('barangs')
            ->whereNull('deleted_at')
            ->selectRaw(
                'COUNT(*) as total_products,
                SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as out_of_stock,
                SUM(CASE WHEN stock > 0 AND stock <= ? THEN 1 ELSE 0 END) as low_stock,
                COALESCE(SUM(stock), 0) as total_stock',
                [$threshold]
            )
            ->first();

        // Product list
        $query = DB::table('barangs')
            ->whereNull('barangs.deleted_at')
            ->leftJoin('kategori_barangs', 'barangs.kode_kategori', '=', 'kategori_barangs.kode')
            ->select(
                'barangs.id',
                'barangs.kode_barang',
                'barangs.barcode',
                'barangs.nama_barang',
                'barangs.stock',
                'barangs.satuan',
                'kategori_barangs.nama as nama_kategori'
            )
            ->orderBy('barangs.stock', 'asc');

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('barangs.nama_barang', 'LIKE', "%{$escaped}%")
                  ->orWhere('barangs.kode_barang', 'LIKE', "%{$escaped}%")
                  ->orWhere('barangs.barcode', 'LIKE', "%{$escaped}%");
            });
        }

        if ($category && $category !== 'all') {
            $query->where('barangs.kode_kategori', $category);
        }

        $products = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total_products' => (int) ($summary->total_products ?? 0),
                    'out_of_stock'   => (int) ($summary->out_of_stock ?? 0),
                    'low_stock'      => (int) ($summary->low_stock ?? 0),
                    'total_stock'    => (int) ($summary->total_stock ?? 0),
                ],
                'products' => $products,
            ],
        ]);
    }

    /**
     * Laporan Pelanggan
     */
    public function customers(Request $request)
    {
        $search    = trim((string) $request->get('search', $request->get('q', '')));
        $startDate = $request->get('start_date');
        $endDate   = $request->get('end_date');
        $perPage   = $this->resolvePerPage($request, 15);

        $monthStart = Carbon::now()->startOfMonth()->toDateTimeString();
        $monthEnd   = Carbon::now()->endOfMonth()->toDateTimeString();

        // 1 query index-friendly menggantikan 2 query (termasuk whereMonth/whereYear yg mematikan index)
        $userSummary = DB::table('users')
            ->where(function ($q) {
                $q->where('role', '!=', 'admin')->orWhereNull('role');
            })
            ->selectRaw(
                'COUNT(*) as total, SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as this_month',
                [$monthStart, $monthEnd]
            )
            ->first();

        $activeCustomers = DB::table('users')
            ->join('orders', 'users.id', '=', 'orders.user_id')
            ->where(function ($q) {
                $q->where('users.role', '!=', 'admin')->orWhereNull('users.role');
            })
            ->where('orders.created_at', '>=', Carbon::now()->subDays(30))
            ->distinct('users.id')
            ->count('users.id');

        // Customer table
        $query = DB::table('users')
            ->leftJoin('orders', function ($join) {
                $join->on('users.id', '=', 'orders.user_id')
                    ->where('orders.status', '!=', 'cancelled');
            })
            ->where(function ($q) {
                $q->where('users.role', '!=', 'admin')->orWhereNull('users.role');
            })
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'users.phone',
                'users.role',
                'users.created_at',
                DB::raw('COUNT(orders.id) as total_orders'),
                DB::raw('COALESCE(SUM(orders.total), 0) as total_spent')
            )
            ->groupBy('users.id', 'users.name', 'users.email', 'users.phone', 'users.role', 'users.created_at')
            ->orderBy('total_spent', 'desc');

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('users.name', 'LIKE', "%{$escaped}%")
                  ->orWhere('users.email', 'LIKE', "%{$escaped}%")
                  ->orWhere('users.phone', 'LIKE', "%{$escaped}%");
            });
        }

        if ($startDate && $endDate) {
            $query->whereBetween('users.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        }

        $customers = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total'      => (int) ($userSummary->total ?? 0),
                    'this_month' => (int) ($userSummary->this_month ?? 0),
                    'active_30d' => (int) $activeCustomers,
                ],
                'customers' => $customers,
            ],
        ]);
    }

    /**
     * Laporan Poin
     */
    public function points(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate   = $request->get('end_date', Carbon::now()->toDateString());
        $type      = $request->get('type');
        $perPage   = $this->resolvePerPage($request, 15);
        $range     = [$startDate . ' 00:00:00', $endDate . ' 23:59:59'];

        // 1 query conditional aggregation menggantikan 3 full scan point_transactions
        $pointSummary = DB::table('point_transactions')
            ->whereBetween('created_at', $range)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'earn' THEN amount ELSE 0 END), 0) as total_earned,
                COALESCE(SUM(CASE WHEN type = 'redeem' THEN amount ELSE 0 END), 0) as total_redeemed,
                COALESCE(SUM(CASE WHEN type = 'adjustment' THEN amount ELSE 0 END), 0) as total_adjusted
            ")
            ->first();

        $totalEarned   = (int) ($pointSummary->total_earned ?? 0);
        $totalRedeemed = (int) ($pointSummary->total_redeemed ?? 0);
        $totalAdjusted = (int) ($pointSummary->total_adjusted ?? 0);

        // Transactions list
        $query = DB::table('point_transactions')
            ->join('users', 'point_transactions.user_id', '=', 'users.id')
            ->whereBetween('point_transactions.created_at', $range)
            ->select(
                'point_transactions.id',
                'point_transactions.type',
                'point_transactions.amount',
                'point_transactions.balance_after',
                'point_transactions.description',
                'point_transactions.created_at',
                'users.name as user_name',
                'users.email as user_email'
            )
            ->orderBy('point_transactions.created_at', 'desc');

        if ($type && $type !== 'all') {
            $query->where('point_transactions.type', $type);
        }

        $transactions = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total_earned'   => $totalEarned,
                    'total_redeemed' => abs($totalRedeemed),
                    'total_adjusted' => $totalAdjusted,
                    'net_issued'     => $totalEarned + $totalRedeemed + $totalAdjusted,
                ],
                'transactions' => $transactions,
            ],
        ]);
    }
}
