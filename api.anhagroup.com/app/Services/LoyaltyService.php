<?php

namespace App\Services;

use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\Voucher;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Exception;

class LoyaltyService
{
    /**
     * Redeem a reward for a user.
     *
     * @param User $user
     * @param Reward $reward
     * @return RewardRedemption
     * @throws Exception
     */
    public function redeem(User $user, Reward $reward): RewardRedemption
    {
        return DB::transaction(function () use ($user, $reward) {
            // Kunci baris user & reward agar request paralel tidak bisa double-spend poin/stok
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
            $lockedReward = Reward::where('id', $reward->id)->lockForUpdate()->firstOrFail();

            // 1. Validasi Ketersediaan Reward di dalam lock
            if (!$lockedReward->isAvailable()) {
                throw new Exception('Reward ini sedang tidak tersedia, stok habis, atau periode penukaran telah berakhir.');
            }

            // 2. Hitung & validasi saldo poin di dalam lock
            $currentBalance = (int) PointTransaction::where('user_id', $lockedUser->id)->sum('amount');
            if ($currentBalance < $lockedReward->points_required) {
                throw new Exception('Poin Anda tidak mencukupi untuk menukarkan reward ini.');
            }

            // 3. Kurangi Stok Reward jika terbatas
            if ($lockedReward->isPhysical() && !$lockedReward->hasUnlimitedStock()) {
                $lockedReward->decrement('stock');
            }

            // 4. Generate Kode Klaim untuk Barang Fisik / Voucher
            $claimCode = 'CLAIM-' . strtoupper(Str::random(8)) . '-' . time();

            // 5. Buat Data Reward Redemption
            $redemption = RewardRedemption::create([
                'user_id' => $lockedUser->id,
                'reward_id' => $lockedReward->id,
                'points_spent' => $lockedReward->points_required,
                'claim_code' => $claimCode,
                'status' => 'pending',
                'expires_at' => Carbon::now()->addDays(7),
            ]);

            // 6. Buat Transaksi Point (Deduction)
            $newBalance = $currentBalance - $lockedReward->points_required;
            PointTransaction::create([
                'user_id' => $lockedUser->id,
                'type' => 'redeem',
                'amount' => -$lockedReward->points_required,
                'balance_after' => $newBalance,
                'reference_type' => RewardRedemption::class,
                'reference_id' => $redemption->id,
                'description' => 'Penukaran poin untuk reward: ' . $lockedReward->resolvedName(),
            ]);

            // 7. Jika Reward berupa Voucher / Diskon, Buat Data Voucher
            if ($lockedReward->isVoucher() || $lockedReward->isDirect()) {
                Voucher::create([
                    'user_id' => $lockedUser->id,
                    'reward_redemption_id' => $redemption->id,
                    'code' => 'VCH-' . strtoupper(Str::random(6)) . '-' . random_int(100, 999),
                    'discount_value' => $lockedReward->discount_value ?? 0,
                    'discount_type' => $lockedReward->discount_type ?? 'fixed',
                    'max_discount' => $lockedReward->max_discount,
                    'min_purchase' => 0,
                    'is_used' => false,
                    'expires_at' => Carbon::now()->addDays(30), // Berlaku 30 hari sejak klaim
                ]);
            }

            return $redemption;
        });
    }

    /**
     * Refund points (and reward stock, if applicable) for a redemption that
     * is being cancelled or has expired. Caller is responsible for setting
     * the redemption's new status.
     */
    public function refundRedemption(RewardRedemption $redemption, string $reasonPrefix): void
    {
        DB::transaction(function () use ($redemption, $reasonPrefix) {
            User::where('id', $redemption->user_id)->lockForUpdate()->first();

            // Jaga idempotensi agar 1 redemption tidak pernah di-refund 2x
            $alreadyRefunded = PointTransaction::where('reference_type', RewardRedemption::class)
                ->where('reference_id', $redemption->id)
                ->where('type', 'adjustment')
                ->exists();

            if ($alreadyRefunded) {
                return;
            }

            $reward = Reward::where('id', $redemption->reward_id)->lockForUpdate()->first();

            if ($reward && $reward->isPhysical() && !$reward->hasUnlimitedStock()) {
                $reward->increment('stock');
            }

            $currentBalance = (int) PointTransaction::where('user_id', $redemption->user_id)->sum('amount');
            $newBalance = $currentBalance + $redemption->points_spent;

            PointTransaction::create([
                'user_id' => $redemption->user_id,
                'type' => 'adjustment',
                'amount' => $redemption->points_spent,
                'balance_after' => $newBalance,
                'reference_type' => RewardRedemption::class,
                'reference_id' => $redemption->id,
                'description' => 'Refund poin dari ' . $reasonPrefix . ' #' . ($redemption->claim_code ?? $redemption->id),
            ]);
        });
    }
}
