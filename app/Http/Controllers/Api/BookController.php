<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    private function bookQuery($query)
    {
        if (request('search')) {
            $search = request('search');

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%$search%")
                  ->orWhere('author', 'like', "%$search%")
                  ->orWhere('isbn', 'like', "%$search%");
            });
        }

        if (request('category_id')) {
            $query->where('category_id', request('category_id'));
        }

        return $query;
    }
    
    public function addBook(Request $request)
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
                'category_id' => 'required|exists:categories,id',
                'title'       => 'required|string|max:255',
                'author'      => 'required|string|max:255',
                'isbn'        => 'required|string|max:255',
                'price'       => 'required|numeric|min:0',
                'fund'        => 'required|numeric|min:0',
                'stock'       => 'required|integer|min:0',
                'description' => 'required|string',
                'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5096',
            ]);

            $validated['seller_id'] = $seller_id;

            $is_book_exist = Book::where('title', $request->title)->where('seller_id', $seller_id)->exists();

            if ($is_book_exist) {
                $book = Book::where('title', $request->title)->first();

                $book->update([
                    'stock' => $book->stock + $request->stock
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Stok buku berhasil diperbarui.'
                ], 200);
            }

            if ($request->hasFile('cover_image')) {
                $path = $request->file('cover_image')->store('books', 'private');

                $validated['cover_image'] = $path;
            }

            $book = Book::create($validated);
            
            event(new \App\Events\BookUpdated($book));

            return response()->json([
                'success' => true,
                'message' => 'Buku berhasil ditambahkan.'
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

    public function deleteBook(Book $book)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new \Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'SELLER') {
                throw new \Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

             if ($book->cover_image && Storage::disk('private')->exists($book->cover_image)) {
                Storage::disk('private')->delete($book->cover_image);
            }

            $book->delete();

            event(new \App\Events\BookUpdated($book));

            return response()->json([
                'success' => true,
                'message' => 'Buku berhasil dihapus'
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

    public function getBook(Book $book)
    {
        try {
            $book->load('seller');

            return response()->json([
                'success' => true,
                'data' => [
                    'book' => $book,
                    'seller' => $book->seller
                ]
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

    public function getSellerBooks()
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

            $books = $this->bookQuery(
                Book::where('seller_id', $current_user->id)
            )
            ->with('category')
            ->withAvg('reviews', 'rating')
            ->get();

            return response()->json([
                'success' => true,
                'data' => $books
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

    public function index()
    {
        try {
            $books = $this->bookQuery(Book::query())
                ->with('category')
                ->withAvg('reviews', 'rating')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $books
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

    public function updateBook(Request $request, Book $book)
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
                'category_id' => 'required|exists:categories,id',
                'title'       => 'required|string|max:255',
                'author'      => 'required|string|max:255',
                'isbn'        => 'required|string|max:255',
                'price'       => 'required|numeric|min:0',
                'fund'        => 'required|numeric|min:0',
                'stock'       => 'required|integer|min:0',
                'description' => 'required|string',
                'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5096',
            ]);

            $is_book_exist = Book::where('title', $request->title)
                                        ->where('seller_id', $seller_id)
                                        ->where('id', '!=', $book->id)
                                        ->exists();
            
            if ($is_book_exist) {
                throw new \Exception("Buku sudah ada.");
            }

            if ($request->hasFile('cover_image')) {
                if ($book->cover_image && Storage::disk('public')->exists($book->cover_image)) {
                    Storage::disk('public')->delete($book->cover_image);
                }

                $path = $request->file('cover_image')->store('books', 'private');
                $validated['cover_image'] = $path;
            }

            $book->update($validated);

            event(new \App\Events\BookUpdated($book));

            return response()->json([
                'success' => true,
                'message' => 'Buku berhasil diperbarui'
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

    public function updateBookStock(Request $request, Book $book)
    {
        try {
            $validated = $request->validate([
                'stock' => 'required|integer|min:0'
            ]);

            $new_stock = $validated['stock'];

            $book->update([
                'stock' => $new_stock
            ]);

            event(new \App\Events\BookUpdated($book));
            
            return response()->json([
                'success' => true,
                'message' => 'Kuantitas buku berhasil diperbarui.'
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
