<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User; 
use App\Models\Book; 
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;


class UserManagementController extends Controller
{
    public function getUsers()
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new \Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role === 'SUPERADMIN') {
                $users = User::where('id', '!=', $current_user->id)
                                ->get();
            } else if ($current_user->role === 'SELLER') {
                $users = User::where('id', '!=', $current_user->id)
                                ->where('role', 'SELLER')
                                ->get();
            } else {
                throw new \Exception('Anda tidak memiliki akses untuk mengambil data ini.');
            }

            return response()->json([
                'success' => true,
                'data'    => $users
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

    public function updateProfile(Request $request, User $user)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            if ($current_user->id !== $user->id) {
                throw new Exception('Anda tidak memiliki akses untuk memperbarui data ini.');
            }

            $validated = $request->validate([
                'name'          => 'required|string|max:255',
                'nik'           => 'required|string|max:255',
                'email'         => 'required|email',
                'phone_number'  => ['nullable', 'regex:/^(0\d{8,14}|\+?[1-9]\d{7,14})$/'],
                'address'       => 'required|string|max:255',
                'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5096'
            ]);

            $is_email_exist = User::where('email', $request->email)
                                    ->where('id', '!=', $user->id)
                                    ->exists();

            $is_phone_number_exist = User::where('phone_number', $request->phone_number)
                                    ->where('id', '!=', $user->id)
                                    ->exists();

            if ($is_email_exist) {
                throw new Exception('Email sudah terdaftar.');
            }

            if ($is_phone_number_exist) {
                throw new Exception('Nomor telepon sudah terdaftar.');
            }

            if ($request->hasFile('profile_image')) {

                if ($user->profile_image && Storage::disk('private')->exists($user->profile_image)) {
                    Storage::disk('private')->delete($user->profile_image);
                }

                $path = $request->file('profile_image')->store('users', 'private');
                $validated['profile_image'] = $path;
            }

            $user->update($validated);

            event(new \App\Events\ProfileUpdated($user));
            event(new \App\Events\SuperadminUserUpdated($user));

            return response()->json([
                'success' => true,
                'message' => 'Akun berhasil diperbarui',
                'data' => $user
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
                'mmessage' => $e->getMessage(),
            ], 500);
        }
    }
}
