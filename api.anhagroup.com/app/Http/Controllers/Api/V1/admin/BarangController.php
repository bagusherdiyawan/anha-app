<?php

namespace App\Http\Controllers\Api\V1\admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\BarangFoto;
use App\Models\Barangs_hrg_grosir;
use App\Models\Barangs_hrg_ritel;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BarangController extends Controller
{
    private function resolveLimit(Request $request, int $default = 20, int $max = 100): int
    {
        $raw = $request->query('limit', $request->query('per_page', $default));
        if ($raw === 'all') {
            return $max;
        }

        $parsed = (int) $raw;

        return $parsed > 0 ? min($parsed, $max) : $default;
    }

    private function resolveKeyword(Request $request): ?string
    {
        foreach (['q', 'search', 'kode_barang', 'kode'] as $param) {
            $value = $request->query($param);
            if (is_string($value)) {
                $trimmed = trim($value);
                if ($trimmed !== '') {
                    return $trimmed;
                }
            }
        }

        return null;
    }

    private function applyKeywordFilter($query, ?string $keyword): void
    {
        $trimmed = trim((string) $keyword);
        if ($trimmed === '') {
            return;
        }

        $escaped = addcslashes($trimmed, '%_\\');
        $query->where(function ($q) use ($escaped) {
            $q->where('barangs.nama_barang', 'like', '%' . $escaped . '%')
                ->orWhere('barangs.kode_barang', 'like', '%' . $escaped . '%')
                ->orWhere('barangs.barcode', 'like', '%' . $escaped . '%');
        });

        // Prioritaskan kecocokan persis kode_barang / barcode di urutan teratas
        $query->orderByRaw(
            'CASE WHEN barangs.kode_barang = ? OR barangs.barcode = ? THEN 0 WHEN barangs.kode_barang LIKE ? THEN 1 ELSE 2 END',
            [$trimmed, $trimmed, $escaped . '%']
        );
    }

    private function parseActiveFilter(?string $value): ?int
    {
        if ($value === null || $value === '' || $value === 'all') {
            return null;
        }

        $lower = strtolower(trim($value));
        if (in_array($lower, ['true', '1', 'active', 'aktif'], true)) {
            return 1;
        }
        if (in_array($lower, ['false', '0', 'inactive', 'nonaktif'], true)) {
            return 0;
        }

        return null;
    }

    public function index(Request $request)
    {
        try {
            $limit = $this->resolveLimit($request);
            $keyword = $this->resolveKeyword($request);
            $kategori = $request->query('kategori');
            $statusRitel = $this->parseActiveFilter($request->query('status_active_ritel'));
            $statusGrosir = $this->parseActiveFilter($request->query('status_active_grosir'));

            $barangs = Barang::select(
                'barangs.id',
                'barangs.nama_barang',
                'barangs.kode_barang',
                'barangs.barcode',
                'barangs.satuan',
                'barangs_satuan.nama as satuan_nama',
                'barangs.deskripsi',
                'barangs_hrg_ritel.harga as harga_ritel',
                'barangs_hrg_grosir.harga as harga_grosir',
                'barangs_hrg_ritel.is_active as status_ritel',
                'barangs_hrg_grosir.is_active as status_grosir',
                'barangs.kode_kategori',
                'kategori_barangs.nama as nama_kategori',
                'barangs.rating',
                'barangs.stock',
                'barangs.is_available',
                DB::raw('(select url_foto_barang from barangs_foto where id_barang = barangs.id limit 1) as foto')
            )
                ->leftJoin('barangs_satuan', 'barangs_satuan.id', '=', 'barangs.satuan')
                ->leftJoin('kategori_barangs', 'kategori_barangs.kode', '=', 'barangs.kode_kategori')
                ->leftJoin('barangs_hrg_ritel', 'barangs_hrg_ritel.id_barang', '=', 'barangs.id')
                ->leftJoin('barangs_hrg_grosir', 'barangs_hrg_grosir.id_barang', '=', 'barangs.id');

            $this->applyKeywordFilter($barangs, $keyword);
            $barangs->orderBy('barangs.id', 'desc');

            if (!empty($kategori) && $kategori !== 'all') {
                $barangs->where('barangs.kode_kategori', $kategori);
            }

            if ($statusRitel !== null) {
                $barangs->where('barangs_hrg_ritel.is_active', $statusRitel);
            }

            if ($statusGrosir !== null) {
                $barangs->where('barangs_hrg_grosir.is_active', $statusGrosir);
            }

            return response()->json([
                'success' => true,
                'message' => 'Barang berhasil ditemukan',
                'data' => $barangs->paginate($limit),
            ]);
        } catch (Exception $e) {
            Log::error('BarangController::index gagal', ['exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan menghubungkan ke server',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_barang' => 'required|string|max:255|unique:barangs,nama_barang',
            'kode_barang' => 'required|string|max:6|unique:barangs,kode_barang',
            'barcode' => 'nullable|string|unique:barangs,barcode',
            'kode_kategori' => 'required|string',
            'satuan' => 'nullable|string',
            'harga_ritel' => 'required|numeric',
            'harga_grosir' => 'required|numeric',
            'deskripsi' => 'nullable|string',
            'foto.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'rating' => 'nullable|numeric|max:5|min:0',
            'status_active_ritel' => 'nullable|boolean',
            'status_active_grosir' => 'nullable|boolean',
            'stock' => 'nullable|integer|min:0',
            'is_available' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Format data tidak sesuai ' . $validator->errors()
            ], 400);
        }

        $barang = Barang::create([
            'nama_barang' => $request->nama_barang,
            'kode_barang' => $request->kode_barang,
            'barcode' => $request->barcode,
            'kode_kategori' => $request->kode_kategori,
            'satuan' => $request->satuan,
            'deskripsi' => $request->deskripsi,
            'rating' => $request->rating,
            'stock' => $request->input('stock', 0),
            'is_available' => $request->boolean('is_available', true),
        ]);

        $barang_hrg_ritel = Barangs_hrg_ritel::create([
            'id_barang' => $barang->id,
            'harga' => $request->harga_ritel,
            'is_active' => $request->status_active_ritel ?? true,
        ]);

        $barang_hrg_grosir = Barangs_hrg_grosir::create([
            'id_barang' => $barang->id,
            'harga' => $request->harga_grosir,
            'is_active' => $request->status_active_grosir ?? true,
        ]);

        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $foto) {
                $path = $foto->store('photos_barang', 'public');
                BarangFoto::create([
                    'id_barang' => $barang->id,
                    'url_foto_barang' => $path
                ]);
            }
        }

        try {
            if ($barang) {
                return response()->json([
                    'success' => true,
                    'message' => 'barang berhasil ditambahkan',
                    'data' => ['barang' => Barang::data_barang($barang->id), 'foto' => BarangFoto::getFotoByIdBarang($barang->id)]
                ], 201);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'barang gagal ditambahkan',
                ], 500);
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghubungkan ke server',
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $barang = Barang::data_barang($id);
            if ($barang) {
                return response()->json([
                    'success' => true,
                    'message' => 'Barang berhasil ditemukan',
                    'data' => ['barang' => $barang, 'foto' => BarangFoto::getFotoByIdBarang($barang->id)]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Barang gagal ditemukan',
                ], 404);
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan menghubungkan ke server',
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $barang = Barang::find($id);
        if (!$barang) {
            return response()->json([
                'success' => false,
                'message' => 'Detail barang gagal ditemukan',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama_barang' => 'required|string|max:255',
            'kode_barang' => ['required', 'string', 'max:6', Rule::unique('barangs')->ignore($barang->id)],
            'kode_kategori' => 'required|string',
            'barcode' => ['nullable', 'string', Rule::unique('barangs')->ignore($barang->id)],
            'satuan' => 'nullable|string',
            'deskripsi' => 'nullable|string',
            'foto.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'harga_ritel' => 'required|numeric',
            'harga_grosir' => 'required|numeric',
            'rating' => 'nullable|numeric|max:5|min:0',
            'status_active_ritel' => 'nullable|boolean',
            'status_active_grosir' => 'nullable|boolean',
            'stock' => 'nullable|integer|min:0',
            'is_available' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Format data tidak sesuai ' . $validator->errors()
            ], 400);
        }

        if ($request->hasFile('foto')) {
            BarangFoto::delFotoByIdBarang($barang->id);
            foreach ($request->file('foto') as $foto) {
                $path = $foto->store('photos_barang', 'public');
                BarangFoto::create([
                    'id_barang' => $barang->id,
                    'url_foto_barang' => $path
                ]);
            }
        } elseif ($request->input('clear_foto') == 'ya') {
            BarangFoto::delFotoByIdBarang($barang->id);
        }

        $update = $barang->update([
            'nama_barang' => $request->nama_barang,
            'kode_barang' => $request->kode_barang,
            'barcode' => $request->barcode,
            'kode_kategori' => $request->kode_kategori,
            'satuan' => $request->satuan,
            'deskripsi' => $request->deskripsi,
            'rating' => $request->rating,
            'stock' => $request->input('stock', $barang->stock),
            'is_available' => $request->boolean('is_available', true),
        ]);

        $barang_hrg_ritel = Barangs_hrg_ritel::where('id_barang', $barang->id)->update([
            'harga' => $request->harga_ritel,
            'is_active' => $request->status_active_ritel ?? true,
        ]);

        $barang_hrg_grosir = Barangs_hrg_grosir::where('id_barang', $barang->id)->update([
            'harga' => $request->harga_grosir,
            'is_active' => $request->status_active_grosir ?? true,
        ]);

        try {
            if ($update) {
                return response()->json([
                    'success' => true,
                    'message' => 'Barang berhasil diubah',
                    'data' => ['barang' => Barang::data_barang($barang->id), 'foto' => BarangFoto::getFotoByIdBarang($barang->id)]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Barang gagal diubah',
                ], 404);
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghubungkan ke server',
            ], 500);
        }
    }

    public function update_status(Request $request, $id)
    {
        $barang = Barang::find($id);
        if (!$barang) {
            return response()->json([
                'success' => false,
                'message' => 'Detail barang gagal ditemukan',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'status_active_ritel' => 'required|boolean',
            'status_active_grosir' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Format data tidak sesuai ' . $validator->errors()
            ], 400);
        }

        $updateritel = Barangs_hrg_ritel::where('id_barang', $barang->id)->update([
            'is_active' => $request->status_active_ritel ?? true,
        ]);

        $updategrosir = Barangs_hrg_grosir::where('id_barang', $barang->id)->update([
            'is_active' => $request->status_active_grosir ?? true,
        ]);

        try {
            if ($updateritel && $updategrosir) {
                return response()->json([
                    'success' => true,
                    'message' => 'Status barang berhasil diubah',
                    'data' => Barang::data_barang($barang->id)
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Status barang gagal diubah',
                ], 400);
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghubungkan ke server',
            ], 500);
        }
    }

    public function update_availability(Request $request, $id)
    {
        $barang = Barang::find($id);
        if (!$barang) {
            return response()->json([
                'success' => false,
                'message' => 'Detail barang gagal ditemukan',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'is_available' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Format data tidak sesuai ' . $validator->errors()
            ], 400);
        }

        $barang->update(['is_available' => $request->boolean('is_available')]);

        return response()->json([
            'success' => true,
            'message' => 'Ketersediaan barang berhasil diubah',
            'data' => Barang::data_barang($barang->id)
        ]);
    }

    public function destroy($id)
    {
        $barang = Barang::find($id);
        if (!$barang) {
            return response()->json([
                'success' => false,
                'message' => 'Detail barang gagal ditemukan',
            ], 404);
        }

        try {
            BarangFoto::delFotoByIdBarang($barang->id);

            $delete = $barang->delete();

            if ($delete) {
                return response()->json([
                    'success' => true,
                    'message' => 'Barang berhasil dihapus',
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Barang gagal dihapus',
                ], 500);
            }
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghubungkan ke server',
            ], 500);
        }
    }

    public function getDataRitel(Request $request)
    {
        try {
            $limit = $this->resolveLimit($request);
            $keyword = $this->resolveKeyword($request);
            $kategori = $request->query('kategori');
            $statusActive = $this->parseActiveFilter($request->query('status_active'));

            $barangs = Barang::select(
                'barangs.id',
                'barangs.nama_barang',
                'barangs.kode_barang',
                'barangs.barcode',
                'barangs.satuan',
                'barangs_satuan.nama as satuan_nama',
                'barangs.deskripsi',
                'barangs_hrg_ritel.harga',
                'barangs_hrg_ritel.is_active',
                'barangs.kode_kategori',
                'kategori_barangs.nama as nama_kategori',
                'barangs.rating',
                DB::raw('(select url_foto_barang from barangs_foto where id_barang = barangs.id limit 1) as foto')
            )
                ->leftJoin('barangs_satuan', 'barangs_satuan.id', '=', 'barangs.satuan')
                ->join('barangs_hrg_ritel', 'barangs_hrg_ritel.id_barang', '=', 'barangs.id')
                ->leftJoin('kategori_barangs', 'kategori_barangs.kode', '=', 'barangs.kode_kategori');

            $this->applyKeywordFilter($barangs, $keyword);
            $barangs->orderBy('barangs.id', 'desc');

            if (!empty($kategori) && $kategori !== 'all') {
                $barangs->where('barangs.kode_kategori', $kategori);
            }

            if ($statusActive !== null) {
                $barangs->where('barangs_hrg_ritel.is_active', $statusActive);
            }

            $paginated = $barangs->paginate($limit);

            if ($paginated->isNotEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Barang ritel berhasil ditemukan',
                    'data' => $paginated,
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Barang ritel tidak ditemukan',
            ], 404);
        } catch (Exception $e) {
            Log::error('BarangController::getDataRitel gagal', ['exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan menghubungkan ke server',
            ], 500);
        }
    }

    public function getDataGrosir(Request $request)
    {
        try {
            $limit = $this->resolveLimit($request);
            $keyword = $this->resolveKeyword($request);
            $kategori = $request->query('kategori');
            $statusActive = $this->parseActiveFilter($request->query('status_active'));

            $barangs = Barang::select(
                'barangs.id',
                'barangs.nama_barang',
                'barangs.kode_barang',
                'barangs.barcode',
                'barangs.satuan',
                'barangs_satuan.nama as satuan_nama',
                'barangs.deskripsi',
                'barangs_hrg_grosir.harga',
                'barangs_hrg_grosir.is_active',
                'barangs.kode_kategori',
                'kategori_barangs.nama as nama_kategori',
                'barangs.rating',
                DB::raw('(select url_foto_barang from barangs_foto where id_barang = barangs.id limit 1) as foto')
            )
                ->leftJoin('barangs_satuan', 'barangs_satuan.id', '=', 'barangs.satuan')
                ->join('barangs_hrg_grosir', 'barangs_hrg_grosir.id_barang', '=', 'barangs.id')
                ->leftJoin('kategori_barangs', 'kategori_barangs.kode', '=', 'barangs.kode_kategori');

            $this->applyKeywordFilter($barangs, $keyword);
            $barangs->orderBy('barangs.id', 'desc');

            if (!empty($kategori) && $kategori !== 'all') {
                $barangs->where('barangs.kode_kategori', $kategori);
            }

            if ($statusActive !== null) {
                $barangs->where('barangs_hrg_grosir.is_active', $statusActive);
            }

            $paginated = $barangs->paginate($limit);

            if ($paginated->isNotEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Barang grosir berhasil ditemukan',
                    'data' => $paginated,
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Barang grosir tidak ditemukan',
            ], 404);
        } catch (Exception $e) {
            Log::error('BarangController::getDataGrosir gagal', ['exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan menghubungkan ke server',
            ], 500);
        }
    }
}
