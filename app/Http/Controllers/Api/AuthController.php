<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User; 
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        try {
            $request->validate([
                'email'    => 'required|email',
                'password' => 'required|string|min:8',
                'role'     => 'required|string',
            ], [
                'email.required'    => 'Tolong isi email anda.',
                'email.email'       => 'Format email tidak sesuai.',
                'password.required' => 'Tolong isi password anda.',
                'password.min'      => 'Password minimal 8 karakter.',
                'role.required'     => 'Role wajib dipilih.',
            ]);

            $user = User::where('role', $request->role)->where('email', $request->email)->first();

            if (!$user) {
                throw new \Exception('User tidak ditemukan.');
            }

            if (!Hash::check($request->password, $user->password)) {
                throw new \Exception('Password salah.');
            }

            $token = $user->createToken('is-login-token')->plainTextToken;

            $user->update([
                'last_login' => now(),
                'is_active' => true
            ]);

            event(new \App\Events\SuperadminUserUpdated($user));

            return response()->json([
                'success' => true,
                'message' => 'Login berhasil',
                'token' => $token,
                'data' => $user,
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Gagal', [
                        'message' => $e->getMessage(),
                        'file'    => $e->getFile(),
                        'line'    => $e->getLine(),
                        'user_id'=> optional(Auth::user())->id
                    ]);

            \Log::error('Gagal', [
                        'request' => $request->all(),
                    ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat login',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function register(Request $request)
    {
        try {
            $request->validate([
                'name'     => 'required|string|max:255',
                'email'    => 'required|email|unique:users,email',
                'password' => 'required|string|min:8|confirmed', 
                'role'     => 'required|string', 
            ], [
                'name.required'      => 'Tolong isi nama anda.',
                'name.max'           => 'Nama melebihi batas maksimal.',
                'email.required'     => 'Tolong isi email anda.',
                'email.email'        => 'Format email tidak sesuai.',
                'password.required'  => 'Tolong isi password anda.',
                'password.min'       => 'Password minimal 8 karakter.',
                'password.confirmed' => 'Password tidak sesuai.',
                'role.required'      => 'Role wajib dipilih.',
            ]);

            $is_email_exist = User::where('email', $request->email)->exists();

            if ($is_email_exist) {
                throw new \Exception('Akun sudah ada.');
            }

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => bcrypt($request->password),
                'role' => $request->role
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Admin berhasil didaftarkan',
                'data' => $user,
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Gagal', [
                        'message' => $e->getMessage(),
                        'file'    => $e->getFile(),
                        'line'    => $e->getLine(),
                        'user_id'=> optional(Auth::user())->id
                    ]);

            \Log::error('Gagal', [
                        'request' => $request->all(),
                    ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat registrasi',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function resetPasswordRequest(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email'
            ], [
                'email.required' => 'Tolong isi email anda.',
                'email.email'    => 'Format email tidak sesuai.',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!$user) {
                throw new \Exception('Akun tidak ditemukan.');
            }

            $otp = rand(100000, 999999);

            $user->update([
                'otp_code' => $otp,
                'otp_expires_at' => Carbon::now()->addMinutes(2)
            ]);

            try {
                Mail::send('emails.reset-password-otp', ['user' => $user, 'otp' => $otp], function ($message) use ($user) {
                    $message->to($user->email)
                        ->subject('Kode Reset Password Anda');
                });
            } catch (\Exception $e) {
                throw new \Exception('Maaf, server gagal mengirim email. Coba lagi nanti.');
            }

            return response()->json([
                'success' => true,
                'message' => 'Kode OTP sudah terkirim ke email anda.',
                'otp_expires_at' => $user->otp_expires_at
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Gagal', [
                        'message' => $e->getMessage(),
                        'file'    => $e->getFile(),
                        'line'    => $e->getLine(),
                        'user_id'=> optional(Auth::user())->id
                    ]);

            \Log::error('Gagal', [
                        'request' => $request->all(),
                    ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function resetPasswordValidate(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'otp'   => 'required|digits:6'
            ], [
                'email.required' => 'Tolong isi email anda.',
                'email.email'    => 'Format email tidak sesuai.',
                'otp.required'   => 'OTP tidak boleh kosong.',
                'otp.digits'     => 'OTP harus terdiri dari 6 digit angka.',
            ]);

            $user = User::where('email', $request->email)->first();

            if (($request->otp_code != $user->otp_code) && (now() > $user->otp_expires_at)) {
                throw new \Exception('Kode tidak valid atau waktu sesi telah berakhir.');
            }

            $user->update([
                'otp_code' => null,
                'otp_expires_at' => null
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Otp berhasil divalidasi'
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Gagal', [
                        'message' => $e->getMessage(),
                        'file'    => $e->getFile(),
                        'line'    => $e->getLine(),
                        'user_id'=> optional(Auth::user())->id
                    ]);

            \Log::error('Gagal', [
                        'request' => $request->all(),
                    ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function resendOtp(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!$user) {
                throw new \Exception('Akun tidak ditemukan.');
            }

            $otp = rand(100000, 999999);

            $user->update([
                'otp_code' => $otp,
                'otp_expires_at' => Carbon::now()->addMinutes(2)
            ]);

            try {
                Mail::send('emails.reset-password-otp', ['user' => $user, 'otp' => $otp], function ($message) use ($user) {
                    $message->to($user->email)
                        ->subject('Kode Reset Password Anda');
                });
            } catch (\Exception $e) {
                throw new \Exception('Maaf, server gagal mengirim email. Coba lagi nanti.');
            }

            return response()->json([
                'success' => true,
                'message' => 'Kode OTP sudah terkirim ke email anda.'
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Gagal', [
                        'message' => $e->getMessage(),
                        'file'    => $e->getFile(),
                        'line'    => $e->getLine(),
                        'user_id'=> optional(Auth::user())->id
                    ]);

            \Log::error('Gagal', [
                        'request' => $request->all(),
                    ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }

    }

    public function resetPasswordProcess(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required|string|min:6|confirmed'
            ]);

            $user =  User::where('email', $request->email)->first();

            if (!$user) {
                throw new \Exception('Akun tidak ditemukan.');
            }

            $user->update([
                'password' => bcrypt($request->password)
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Password berhasil diganti, silahkan login dengan password baru'
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Gagal', [
                        'message' => $e->getMessage(),
                        'file'    => $e->getFile(),
                        'line'    => $e->getLine(),
                        'user_id'=> optional(Auth::user())->id
                    ]);

            \Log::error('Gagal', [
                        'request' => $request->all(),
                    ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);   
        }
    }

    public function logout()
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new \Exception('User tidak ditemukan.');
            }

            $current_user->currentAccessToken()->delete();

            $data_user = User::where('email', $current_user->email)->first();

            if (! $data_user) {
                throw new \Exception('Data user tidak berhasil diambil.');
            }

            $data_user->update([
                'is_active' => false
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Logout berhasil'
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Gagal', [
                        'message' => $e->getMessage(),
                        'file'    => $e->getFile(),
                        'line'    => $e->getLine(),
                        'user_id'=> optional(Auth::user())->id
                    ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
