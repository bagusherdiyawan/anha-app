<?php

namespace App\Http\Controllers\Api\V1\admin;

use App\Http\Controllers\Controller;
use App\Models\RewardRedemption;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class RewardRedemptionAdminController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyaltyService)
    {
    }

    public function index(Request $request)
    {
        try {
            $limit = min(max((int) $request->get('limit', $request->get('per_page', 15)), 1), 100);
            $search = trim((string) $request->get('search', $request->get('q', '')));
            $status = $request->get('status');

            $query = RewardRedemption::select(
                'id',
                'user_id',
                'reward_id',
                'points_spent',
                'claim_code',
                'status',
                'confirmed_by',
                'claimed_at',
                'expires_at',
                'created_at'
            )
                ->with([
                    'user:id,name,email,phone',
                    'reward:id,type,barang_id,name,image,points_required',
                ])
                ->orderBy('created_at', 'desc');

            if ($search !== '') {
                $escaped = addcslashes($search, '%_\\');
                $query->where(function ($q) use ($escaped) {
                    $q->where('claim_code', 'LIKE', "%{$escaped}%")
                      ->orWhereHas('user', function ($uq) use ($escaped) {
                          $uq->where('name', 'LIKE', "%{$escaped}%")
                             ->orWhere('email', 'LIKE', "%{$escaped}%");
                      });
                });
            }

            if ($status && $status !== 'all') {
                $query->where('status', $status);
            }

            $redemptions = $query->paginate($limit);

            // modify image URL for reward
            $redemptions->getCollection()->transform(function ($redemption) {
                if ($redemption->reward && $redemption->reward->image) {
                    $redemption->reward->image_url = url('storage/' . $redemption->reward->image);
                }
                return $redemption;
            });

            return response()->json([
                'success' => true,
                'data' => $redemptions,
            ]);
        } catch (\Exception $e) {
            Log::error('RewardRedemptionAdminController::index gagal', ['exception' => $e]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data klaim hadiah',
            ], 500);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'status' => 'required|in:claimed,cancelled',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $newStatus = $request->input('status');

            $result = DB::transaction(function () use ($id, $newStatus, $request) {
                $redemption = RewardRedemption::where('id', $id)->lockForUpdate()->first();

                if (!$redemption) {
                    return ['status' => 404, 'message' => 'Data klaim tidak ditemukan'];
                }

                if ($redemption->status !== 'pending') {
                    return ['status' => 400, 'message' => 'Hanya klaim berstatus pending yang dapat diubah.'];
                }

                $redemption->status = $newStatus;
                $redemption->confirmed_by = $request->user()->id;

                if ($newStatus === 'claimed') {
                    $redemption->claimed_at = Carbon::now();
                } elseif ($newStatus === 'cancelled') {
                    $this->loyaltyService->refundRedemption($redemption, 'pembatalan klaim hadiah');
                }

                $redemption->save();

                return ['status' => 200, 'redemption' => $redemption];
            });

            if ($result['status'] !== 200) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], $result['status']);
            }

            $redemption = $result['redemption'];
            $redemption->load(['user:id,name,email,phone', 'reward:id,type,barang_id,name,image,points_required']);

            return response()->json([
                'success' => true,
                'message' => 'Status klaim hadiah berhasil diperbarui',
                'data' => $redemption,
            ]);
        } catch (\Exception $e) {
            Log::error('RewardRedemptionAdminController::updateStatus gagal', ['exception' => $e]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui status',
            ], 500);
        }
    }
}
