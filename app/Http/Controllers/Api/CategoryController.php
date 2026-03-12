<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CategoryController extends Controller
{
    public function addCategory(Request $request)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new \Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'SELLER') {
                throw new \Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            $validated = $request->validate([
                'category'       => 'required|string|max:255',
            ]);

            $is_category_exist = Category::where('category', $request->category)->exists();

            if ($is_category_exist) {
                throw new \Exception("Kategori sudah ada.");
            }

            $category = Category::create($validated);
            
            event(new \App\Events\CategoryUpdated($category));

            return response()->json([
                'success' => true,
                'message' => 'Kategori berhasil ditambahkan'
            ], 200);
        } catch(\Exception $e) {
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
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function deleteCategory(Category $category)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'SUPERADMIN') {
                throw new Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            $category->delete();

            event(new \App\Events\CategoryUpdated($category));

            return response()->json([
                'success' => true,
                'message' => 'Kategori berhasil dihapus.'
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

    public function getCategory(Category $category)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'SUPERADMIN') {
                throw new Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            return response()->json([
                'success' => true,
                'data' => $category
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

    public function index()
    {
        try {
            $categories = Category::withCount('books')->get();

            return response()->json([
                'success' => true,
                'data' => $categories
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
                'message' => 'Gagal mengambil data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateCategory(Request $request, Category $category)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new \Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'SELLER') {
                throw new \Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            $seller_id = $current_user->id;

            $validated = $request->validate([
                'category'       => 'required|string|max:255',
            ]);

            $is_category_exist = Category::where('category', $request->category)
                                        ->where('id', '!=', $category->id)
                                        ->exists();
            
            if ($is_category_exist) {
                throw new \Exception("Kategori sudah ada.");
            }

            $category->update($validated);

            event(new \App\Events\CategoryUpdated($category));

            return response()->json([
                'success' => true,
                'message' => 'Kategori berhasil diperbarui'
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
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
