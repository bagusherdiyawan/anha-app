<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SatuanBarangResource;
use App\Models\BarangSatuan;
use Illuminate\Http\Request;

class SatuanBarangAdminController extends Controller
{
    /**
     * GET /api/admin/satuan-barang
     */
    public function index(Request $request)
    {
        $search = trim((string) ($request->q ?? $request->search ?? ''));
        $rawPerPage = $request->input('per_page', $request->input('limit', 10));
        $perPage = $rawPerPage === 'all' ? 200 : min(max((int) $rawPerPage ?: 10, 1), 200);

        $query = BarangSatuan::select('id', 'nama', 'created_at', 'updated_at');

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where('nama', 'like', "%{$escaped}%");
        }

        $data = $query->orderBy('nama')->paginate($perPage);

        return SatuanBarangResource::collection($data);
    }

    /**
     * POST /api/admin/satuan-barang
     */
    public function store(Request $request)
    {
    	$request->validate([
    		'nama' => 'required|max:255|unique:barangs_satuan,nama',
    	]);

    	$satuan = BarangSatuan::create([
    		'nama' => $request->nama,
    	]);

    	return response()->json([
    		'success' => true,
    		'message' => 'Satuan barang berhasil ditambahkan.',
    		'data' => new SatuanBarangResource($satuan)
    	], 201);
    }

    /**
     * GET /api/admin/satuan-barang/{id}
     */
    public function show($id)
    {
    	$satuan = BarangSatuan::select('id', 'nama', 'created_at', 'updated_at')->find($id);
    	if (!$satuan) {
    		return response()->json([
    			'success' => false,
    			'message' => 'Data tidak ditemukan.'
    		], 404);
    	}

    	return new SatuanBarangResource($satuan);
    }

    /**
     * PUT /api/admin/satuan-barang/{id}
     */
    public function update(Request $request, $id)
    {
    	$satuan = BarangSatuan::find($id);
    	
    	if (!$satuan) {
    		return response()->json([
    			'success' => false,
    			'message' => 'Data tidak ditemukan.'
    		], 404);
    	}

    	$request->validate([
    		'nama' => 'required|max:255|unique:barangs_satuan,nama,' . $id,
    	]);

    	$satuan->update([
    		'nama' => $request->nama,
    	]);

    	return response()->json([
    		'success' => true,
    		'message' => 'Satuan barang berhasil diupdate.',
    		'data' => new SatuanBarangResource($satuan)
    	]);
    }

    /**
     * DELETE /api/admin/satuan-barang/{id}
     */
    public function destroy($id)
    {
    	$satuan = BarangSatuan::find($id);

    	if (!$satuan) {
    		return response()->json([
    			'success' => false,
    			'message' => 'Data tidak ditemukan.'
    		], 404);
    	}

    	$satuan->delete();

    	return response()->json([
    		'success' => true,
    		'message' => 'Satuan barang berhasil dihapus.'
    	]);
    }
}
