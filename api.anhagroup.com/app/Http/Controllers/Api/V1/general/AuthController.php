<?php

namespace App\Http\Controllers\Api\V1\general;

use App\Http\Controllers\Controller;
use App\Mail\ForgotPasswordMail;
use App\Models\DeviceToken;
use App\Models\User;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Throwable;

class AuthController extends Controller
{
    use ApiResponse;

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login_code' => 'required|string|max:255',
            'password' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(
                'Data tidak valid.',
                422,
                $validator->errors()
            );
        }

        $loginCode = trim((string) $request->input('login_code'));
        $ipKey = 'login-ip:' . $request->ip();
        $codeKey = 'login-code:' . strtolower($loginCode);

        if (RateLimiter::tooManyAttempts($ipKey, 10) || RateLimiter::tooManyAttempts($codeKey, 5)) {
            $seconds = max(RateLimiter::availableIn($ipKey), RateLimiter::availableIn($codeKey));

            return $this->errorResponse(
                "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
                429,
                ['identifier' => 'Terlalu banyak percobaan']
            );
        }

        $user = User::select(
            'id',
            'role',
            'name',
            'email',
            'phone',
            'password',
            'photo_url',
            'is_active',
            'email_verified_at',
            'created_at'
        )->where('email', $loginCode)->first();

        if (!$user) {
            RateLimiter::hit($ipKey, 300);
            RateLimiter::hit($codeKey, 900);

            return $this->errorResponse(
                'Kredensial tidak valid.',
                401,
                ['identifier' => 'Kredensial tidak valid']
            );
        }

        // Admin WAJIB verifikasi password; user lain juga diverifikasi bila password dikirim
        $providedPassword = (string) $request->input('password', '');
        if ($user->role === 'admin') {
            if ($providedPassword === '' || !Hash::check($providedPassword, (string) $user->password)) {
                RateLimiter::hit($ipKey, 300);
                RateLimiter::hit($codeKey, 900);

                return $this->errorResponse(
                    'Email atau password salah.',
                    401,
                    ['identifier' => 'Email atau password salah']
                );
            }
        } elseif ($providedPassword !== '' && !Hash::check($providedPassword, (string) $user->password)) {
            RateLimiter::hit($ipKey, 300);
            RateLimiter::hit($codeKey, 900);

            return $this->errorResponse(
                'Kredensial tidak valid.',
                401,
                ['identifier' => 'Kredensial tidak valid']
            );
        }

        RateLimiter::clear($ipKey);
        RateLimiter::clear($codeKey);

        /** Cek user aktif */
        if (!$user->is_active) {
            return $this->errorResponse(
                'Akun Anda tidak aktif.',
                403,
                ['is_active' => 'Akun Anda telah dinonaktifkan']
            );
        }

        /** Cek OTP / verifikasi email — selain admin wajib verifikasi OTP */
        if ($user->role !== 'admin' && empty($user->email_verified_at)) {
            return $this->errorResponse(
                'Akun belum terverifikasi.',
                403,
                ['email_verified_at' => 'Silakan verifikasi OTP terlebih dahulu']
            );
        }

        // Masa berlaku token: admin 12 jam (lebih aman), pelanggan mobile 90 hari
        $isAdmin = $user->role === 'admin';
        $expiration = $isAdmin ? Carbon::now()->addHours(12) : Carbon::now()->addDays(90);
        $abilities = $isAdmin ? ['admin'] : ['user'];

        $token = $user->createToken(
            $isAdmin ? 'admin_auth_token' : 'auth_token',
            $abilities,
            $expiration
        )->plainTextToken;

        return $this->successResponse([
            'user' => [
                'id' => $user->id,
                'type' => $user->role,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'subscription_number' => $user->subscription_number,
                'company_name' => $user->company_name,
                'photo_url' => $user->photo_url,
                'points' => $isAdmin ? 0 : ($user->points ?? 0),
                'is_active' => (bool) $user->is_active,
                'email_verified_at' => $user->email_verified_at,
                'created_at' => $user->created_at?->format('Y-m-d H:i:s'),
            ],
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Login berhasil.');
    }

    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
        ]);

        $email = strtolower(trim((string) $request->email));
        $ipKey = 'forgot-ip:' . $request->ip();
        $emailKey = 'forgot-email:' . $email;

        if (RateLimiter::tooManyAttempts($ipKey, 5) || RateLimiter::tooManyAttempts($emailKey, 3)) {
            $seconds = max(RateLimiter::availableIn($ipKey), RateLimiter::availableIn($emailKey));

            return $this->errorResponse(
                "Terlalu banyak permintaan OTP. Coba lagi dalam {$seconds} detik.",
                429
            );
        }

        RateLimiter::hit($ipKey, 900);
        RateLimiter::hit($emailKey, 900);

        $user = User::select('id', 'email')->where('email', $email)->first();

        // Hindari user enumeration: tetap balas sukses generik jika email tidak terdaftar
        if ($user) {
            $token = (string) random_int(100000, 999999);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => Hash::make($token),
                    'created_at' => Carbon::now(),
                ]
            );

            try {
                Mail::to($user->email)->send(new ForgotPasswordMail($user->email, $token));
            } catch (Throwable $e) {
                Log::error('Gagal mengirim email OTP forgotPassword', ['exception' => $e]);
            }
        }

        return $this->successResponse(
            null,
            'Jika email terdaftar, OTP reset password telah dikirim.'
        );
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
            'token' => 'required|string|size:6',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $email = strtolower(trim((string) $request->email));
        $ipKey = 'reset-ip:' . $request->ip();
        $emailKey = 'reset-email:' . $email;

        if (RateLimiter::tooManyAttempts($ipKey, 10) || RateLimiter::tooManyAttempts($emailKey, 5)) {
            $seconds = max(RateLimiter::availableIn($ipKey), RateLimiter::availableIn($emailKey));

            return $this->errorResponse(
                "Terlalu banyak percobaan reset password. Coba lagi dalam {$seconds} detik.",
                429
            );
        }

        $reset = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->first();

        if (!$reset || !$reset->created_at || Carbon::parse($reset->created_at)->addMinutes(15)->isPast()) {
            RateLimiter::hit($ipKey, 900);
            RateLimiter::hit($emailKey, 900);

            if ($reset) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
            }

            return $this->errorResponse(
                'OTP tidak valid atau sudah kedaluwarsa.',
                400,
                ['identifier' => 'OTP tidak valid atau sudah kedaluwarsa']
            );
        }

        if (!Hash::check((string) $request->token, $reset->token)) {
            RateLimiter::hit($ipKey, 900);
            RateLimiter::hit($emailKey, 900);

            return $this->errorResponse(
                'OTP tidak valid atau sudah kedaluwarsa.',
                400,
                ['identifier' => 'OTP salah']
            );
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return $this->errorResponse(
                'OTP tidak valid atau sudah kedaluwarsa.',
                400
            );
        }

        $user->password = Hash::make($request->password);
        $user->save();

        // Cabut seluruh token lama agar sesi lama tidak bisa dipakai lagi
        $user->tokens()->delete();

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        RateLimiter::clear($ipKey);
        RateLimiter::clear($emailKey);

        return $this->successResponse(
            null,
            'Password berhasil direset. Silakan login kembali.'
        );
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return $this->errorResponse(
                'Password lama Anda salah',
                422,
                ['identifier' => 'Password lama Anda salah']
            );
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        // Cabut semua token perangkat lain
        $currentTokenId = $user->currentAccessToken()?->id;
        if ($currentTokenId) {
            $user->tokens()->where('id', '!=', $currentTokenId)->delete();
        }

        return $this->successResponse(
            null,
            'Password berhasil diperbarui'
        );
    }

    public function logout(Request $request)
    {
        try {
            $user = $request->user();
            $tokenDeleted = $user->currentAccessToken()->delete();

            if ($tokenDeleted) {
                return $this->successResponse(
                    null,
                    'Logout berhasil. Token Anda telah dicabut'
                );
            } else {
                return $this->errorResponse(
                    'Gagal mencabut token. Token mungkin sudah tidak ada atau ada masalah lain',
                    500
                );
            }
        } catch (Throwable $e) {
            return $this->errorResponse(
                'Terjadi kesalahan saat menghubungkan ke server',
                500
            );
        }
    }

    public function logoutAllDevices(Request $request)
    {
        try {
            $user = $request->user();
            $user->tokens()->delete();
            return $this->successResponse(
                null,
                'Logout dari semua perangkat berhasil. Semua token Anda telah dicabut'
            );
        } catch (QueryException $e) {
            return $this->errorResponse(
                'Terjadi kesalahan pada server. Gagal mencabut token. Silakan coba lagi nanti',
                500
            );
        } catch (Throwable $e) {
            return $this->errorResponse(
                'Terjadi kesalahan saat menghubungkan ke server',
                500
            );
        }
    }

    public function updateDeviceToken(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'platform' => 'required|in:android,ios',
        ]);

        DeviceToken::updateOrCreate(
            ['token' => $request->token],
            ['user_id' => $request->user()->id, 'platform' => $request->platform],
        );

        return response()->json(['message' => 'Device token diperbarui.']);
    }

}
