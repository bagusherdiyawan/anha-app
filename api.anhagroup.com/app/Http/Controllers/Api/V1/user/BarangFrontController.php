<?php

namespace App\Http\Controllers\Api\V1\user;

use App\Http\Controllers\Controller;
use App\Http\Resources\BarangResource;
use App\Http\Resources\BarangPerKategoriResource;
use App\Models\Barang;
use App\Models\BarangFoto;
use App\Models\Kategori_barang;
use App\Traits\ApiResponse;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BarangFrontController extends Controller
{
    use ApiResponse;

    public function __construct()
    {
        $this->tglNow = date('Y-m-d');
    }
    private function getHargaColumn($role): string
    {
        return $role === 'grosir' ? 'barangs_hrg_grosir.harga' : 'barangs_hrg_ritel.harga';
    }
    private function getKolHarga($role)
    {
        if ($role == 'ritel') {
            return 'barangs_hrg_ritel.harga as harga';
        } else if ($role == 'grosir') {
            return 'barangs_hrg_grosir.harga as harga';
        }
    }
    private function validasi_role($role)
    {
        if (empty($role) || !in_array($role, ['ritel', 'grosir'], true)) {
            return $this->errorResponse(
                'Role tidak ditemukan',
                404
            );
        }
    }
    private function setHargaJoin($role, $barang)
    {
        if ($role == 'ritel') {
            return $barang->join('barangs_hrg_ritel', 'barangs_hrg_ritel.id_barang', '=', 'barangs.id');
        } else if ($role == 'grosir') {
            return $barang->join('barangs_hrg_grosir', 'barangs_hrg_grosir.id_barang', '=', 'barangs.id');
        }
    }
    private function getStatusAktif($role, $barang)
    {
        if ($role == 'ritel') {
            return $barang->where('barangs_hrg_ritel.is_active', '1');
        } else if ($role == 'grosir') {
            return $barang->where('barangs_hrg_grosir.is_active', '1');
        }
    }

    private function baseProductQuery(string $role)
    {
        $kolharga = $this->getKolHarga($role);
        $barang = Barang::select(
            'barangs.id',
            'kode_barang as code',
            'nama_barang as name',
            DB::raw("
                CONCAT(
                    LOWER(
                        REPLACE(
                            REPLACE(
                                REPLACE(nama_barang, ' ', '-'),
                                '.', ''
                            ),
                            '/', '-'
                        )
                    ),
                    '-',
                    barangs.id
                ) as slug
            "),
            'barcode',
            'satuan',
            $kolharga,
            'deskripsi as description',
            'rating as quality_rating',
            'stock',
            'is_available',
            'kode_kategori',
        )->with([
            'category:id,kode,nama as name',
            'satuanBarang' => fn ($q) => $q->withTrashed()->select('id', 'nama'),
            'fotos:id,id_barang,url_foto_barang',
        ]);

        $barang = $this->setHargaJoin($role, $barang);
        return $this->getStatusAktif($role, $barang);
    }

    public function landing(Request $request)
    {
        $role = $request->user()->role;
        $validasi = $this->validasi_role($role);
        if ($validasi) {
            return $validasi;
        }

        try {
            $barang = $this->baseProductQuery($role)
                ->orderBy('barangs.id', 'desc')
                ->limit(10)
                ->get();

            if ($barang->isNotEmpty()) {
                return [
                    'data' => $barang->map(function ($item) {
                        $satuanNama = $item->resolvedSatuanName();
                        $fotos = $item->fotoUrls();
                        $primary = $fotos[0] ?? null;

                        return [
                            'id' => $item->id,
                            'code' => $item->code,
                            'name' => $item->name,
                            'slug' => $item->slug,
                            'description' => $item->description,
                            'satuan' => $satuanNama,
                            'satuan_nama' => $satuanNama,
                            'category' => [
                                'id' => $item->category?->id,
                                'name' => $item->category?->name,
                            ],
                            'primary_image_url' => $primary,
                            'images' => $primary,
                            'fotos' => $fotos,
                            'retail_price' => (int) $item->harga,
                            'price' => (int) $item->harga,
                            'stock' => (int) $item->stock,
                            'is_available' => (bool) $item->is_available && (int) $item->stock > 0,
                            'quality_rating' => (int) $item->quality_rating,
                        ];
                    }),
                ];
            } else {
                return $this->errorResponse(
                    'Barang gagal ditemukan',
                    404
                );
            }
        } catch (Exception $e) {
            return $this->errorResponse(
                'Terjadi kesalahan menghubungkan ke server',
                500
            );
        }
    }
    public function show(Request $request, $id)
    {
        $role = $request->user()->role;
        $validasi = $this->validasi_role($role);
        if ($validasi) {
            return $validasi;
        }

        try {
            $barang = $this->baseProductQuery($role)
                ->where(['barangs.id' => $id])
                ->first();

            if ($barang) {
                $satuanNama = $barang->resolvedSatuanName();
                $fotos = $barang->fotoUrls();
                $primary = $fotos[0] ?? null;
                $images = $barang->fotos->map(fn ($f) => ['foto_url' => $f->url_foto_barang])->values();

                return [
                    'data' => [
                        'id' => $barang->id,
                        'code' => $barang->code,
                        'name' => $barang->name,
                        'slug' => $barang->slug,
                        'description' => $barang->description,
                        'satuan' => $satuanNama,
                        'satuan_nama' => $satuanNama,
                        'category' => [
                            'id' => $barang->category?->id,
                            'name' => $barang->category?->name ?? $barang->category?->nama,
                        ],
                        'primary_image_url' => $primary,
                        'images' => $images,
                        'fotos' => $fotos,
                        'retail_price' => (int) $barang->harga,
                        'price' => (int) $barang->harga,
                        'stock' => (int) $barang->stock,
                        'is_available' => (bool) $barang->is_available && (int) $barang->stock > 0,
                        'quality_rating' => (int) $barang->quality_rating,
                    ],
                ];
            } else {
                return $this->errorResponse(
                    'Barang gagal ditemukan',
                    404
                );
            }
        } catch (Exception $e) {
            return $this->errorResponse(
                'Terjadi kesalahan menghubungkan ke server',
                500
            );
        }
    }
    public function showByKategoriId($id, Request $request)
    {
        $semua = $request->query('semua');
        $hargaup = $request->query('hargaup');
        $hargadown = $request->query('hargadown');
        $stokready = $request->query('stokready');
        $terlaris = $request->query('terlaris');
        $role = $request->user()->role;

        $validasi = $this->validasi_role($role);
        if ($validasi) {
            return $validasi;
        }

        $hargaColumn = $this->getHargaColumn($role);

        try {
            $barang = $this->baseProductQuery($role);

            $kategoriModel = Kategori_barang::select('id', 'kode')
                ->where('id', $id)
                ->orWhere('kode', $id)
                ->orWhere('nama', 'like', '%' . addcslashes((string) $id, '%_\\') . '%')
                ->first();
            $kodeKategori = $kategoriModel?->kode ?? $id;
            $barang = $barang->where('barangs.kode_kategori', $kodeKategori);

            if ($hargaup == '1') {
                $barang = $barang->orderBy($hargaColumn, 'asc');
            } else if ($hargadown == '1') {
                $barang = $barang->orderBy($hargaColumn, 'desc');
            } else if ($terlaris == '1') {
                $barang = $barang->orderBy('barangs.id', 'desc');
            } else if ($semua == '1') {
                $barang = $barang;
            }

            $limit = min(max((int) $request->query('limit', $request->query('per_page', 50)), 1), 100);

            if ($stokready == '1') {
                $barang = $barang->where('barangs.stock', '>', 0);
            }

            $paginated = $barang->paginate($limit);
            return BarangPerKategoriResource::collection($paginated);
        } catch (Exception $e) {
            return $this->errorResponse(
                'Terjadi kesalahan menghubungkan ke server',
                500
            );
        }
    }
    public function showByBarcode(Request $request, $code)
    {
        $role = $request->user()->role;
        $validasi = $this->validasi_role($role);
        if ($validasi) {
            return $validasi;
        }

        try {
            $priceRel = $role === 'grosir'
                ? 'hargaGrosir:id,id_barang,harga,is_active'
                : 'hargaRitel:id,id_barang,harga,is_active';

            $barang = Barang::select(
                'id',
                'nama_barang',
                'kode_barang',
                'barcode',
                'satuan',
                'deskripsi',
                'kode_kategori',
                'rating',
                'stock',
                'is_available'
            )->with([
                $priceRel,
                'satuanBarang' => fn ($q) => $q->withTrashed()->select('id', 'nama'),
                'fotos:id,id_barang,url_foto_barang',
            ])
                ->where(function ($q) use ($code) {
                    $q->where('barcode', $code)
                        ->orWhere('kode_barang', $code);
                })
                ->where('is_available', 1)
                ->first();

            $activePrice = $barang?->activePriceForRole($role);

            if ($barang && $activePrice !== null) {
                $satuanNama = $barang->resolvedSatuanName();
                $barang->setAttribute('satuan_nama', $satuanNama);
                $barang->setAttribute('satuan', $satuanNama);
                $barang->setAttribute('harga', $activePrice);
                $barang->setAttribute('price', $activePrice);
                $barang->makeHidden(['hargaRitel', 'hargaGrosir']);

                $fotos = $barang->fotos->map(fn ($f) => ['foto_url' => $f->url_foto_barang])->values();

                return $this->successResponse(
                    ['barang' => $barang, 'foto' => $fotos],
                    'Barang berdasarkan barcode berhasil ditemukan'
                );
            } else {
                return $this->errorResponse(
                    'Barang gagal ditemukan',
                    404
                );
            }
        } catch (Exception $e) {
            return $this->errorResponse(
                'Terjadi kesalahan menghubungkan ke server',
                500
            );
        }
    }
    public function search(Request $request)
    {
        try {
            $keyword = trim((string) $request->query('q', ''));
            $kodebarang = trim((string) $request->query('cb', ''));
            $role = $request->user()->role;

            $validasi = $this->validasi_role($role);
            if ($validasi) {
                return $validasi;
            }

            $barangs = $this->baseProductQuery($role);

            if ($keyword !== '') {
                $escaped = addcslashes($keyword, '%_\\');
                $barangs = $barangs->where(function ($q) use ($escaped) {
                    $q->where('barangs.nama_barang', 'like', '%' . $escaped . '%')
                        ->orWhere('barangs.kode_barang', 'like', '%' . $escaped . '%')
                        ->orWhere('barangs.barcode', 'like', '%' . $escaped . '%');
                });
            }
            if ($kodebarang !== '') {
                $barangs = $barangs->where('barangs.kode_barang', $kodebarang);
            }

            $limit = min(max((int) $request->query('limit', $request->query('per_page', 10)), 1), 100);
            $paginated = $barangs->orderBy('barangs.nama_barang', 'asc')->paginate($limit);

            if ($paginated->isNotEmpty()) {
                return BarangResource::collection($paginated);
            } else {
                return $this->errorResponse(
                    'Barang gagal ditemukan',
                    404
                );
            }
        } catch (Exception $e) {
            return $this->errorResponse(
                'Terjadi kesalahan menghubungkan ke server',
                500
            );
        }
    }
}
