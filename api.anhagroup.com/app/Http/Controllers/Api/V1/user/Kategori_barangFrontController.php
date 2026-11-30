<?php

namespace App\Http\Controllers\Api\V1\user;

use App\Http\Controllers\Controller;
use App\Http\Resources\KategoriBarangResource;
use App\Models\Barang;
use App\Models\Kategori_barang;
use App\Traits\ApiResponse;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Kategori_barangFrontController extends Controller
{
    use ApiResponse;

    /**
     * Hitung jumlah produk aktif per kategori dalam 1 query GROUP BY (hilangkan N+1).
     *
     * @param  array<int, string>  $kodeKategoris
     * @return array<string, int>
     */
    private function productCountsByCategory(array $kodeKategoris, ?string $role): array
    {
        if (empty($kodeKategoris)) {
            return [];
        }

        $query = Barang::query()
            ->whereIn('barangs.kode_kategori', $kodeKategoris)
            ->select('barangs.kode_kategori', DB::raw('COUNT(*) as total'))
            ->groupBy('barangs.kode_kategori');

        if ($role === 'grosir') {
            $query->join('barangs_hrg_grosir', 'barangs_hrg_grosir.id_barang', '=', 'barangs.id')
                  ->where('barangs_hrg_grosir.is_active', 1);
        } else {
            $query->join('barangs_hrg_ritel', 'barangs_hrg_ritel.id_barang', '=', 'barangs.id')
                  ->where('barangs_hrg_ritel.is_active', 1);
        }

        return $query->pluck('total', 'barangs.kode_kategori')->map(fn ($v) => (int) $v)->all();
    }

    public function index(Request $request)
    {
        try {
            $search = trim((string) $request->query('search', $request->query('q', '')));
            $limit = min(max((int) $request->input('limit', $request->input('per_page', 100)), 1), 100);

            $kategoris = Kategori_barang::select(
                'id',
                'kode',
                'nama',
                'foto'
            )
            ->where('status_active', '1')
            ->when($search !== '', function ($query) use ($search) {
                $escaped = addcslashes($search, '%_\\');
                $query->where('nama', 'like', '%' . $escaped . '%');
            })
            ->orderBy('nama', 'asc')
            ->paginate($limit);

            $counts = $this->productCountsByCategory(
                $kategoris->getCollection()->pluck('kode')->filter()->values()->all(),
                $request->user()?->role
            );

            $kategoris->getCollection()->transform(function ($item) use ($counts) {
                return [
                    'id' => $item->id,
                    'kode' => $item->kode,
                    'name' => $item->nama,
                    'slug' => Str::slug($item->nama),
                    'icon' => $item->foto,
                    'jumlah_produk' => $counts[$item->kode] ?? 0,
                ];
            });

            if ($kategoris->count() > 0) {
                return KategoriBarangResource::collection($kategoris);
            } else {
                return $this->errorResponse(
                    'kategori barang gagal ditemukan',
                    404,
                    ['identifier' => 'kategori barang gagal ditemukan']
                );
            }
        } catch (Exception $e) {
            return $this->errorResponse(
                'Terjadi kesalahan menghubungkan ke server',
                500,
                ['identifier' => 'Terjadi kesalahan menghubungkan ke server']
            );
        }
    }

    public function landing(Request $request)
    {
        try {
            $kategoris = Kategori_barang::select('id', 'kode', 'nama', 'foto')
                ->where('status_active', '1')
                ->where('landing', 1)
                ->orderBy('nama', 'asc')
                ->get();

            $counts = $this->productCountsByCategory(
                $kategoris->pluck('kode')->filter()->values()->all(),
                $request->user()?->role
            );

            $items = $kategoris->map(function ($item) use ($counts) {
                return [
                    'id' => $item->id,
                    'kode' => $item->kode,
                    'name' => $item->nama,
                    'slug' => Str::slug($item->nama),
                    'icon' => $item->foto,
                    'jumlah_produk' => $counts[$item->kode] ?? 0,
                ];
            });

            if ($items->isNotEmpty()) {
                return $this->successResponse(
                    $items,
                    'kategori barang berhasil ditemukan'
                );
            } else {
                return $this->errorResponse(
                    'kategori barang gagal ditemukan',
                    404,
                    ['identifier' => 'kategori barang gagal ditemukan']
                );
            }
        } catch (Exception $e) {
            return $this->errorResponse(
                'Terjadi kesalahan menghubungkan ke server',
                500,
                ['identifier' => 'Terjadi kesalahan menghubungkan ke server']
            );
        }
    }
}
