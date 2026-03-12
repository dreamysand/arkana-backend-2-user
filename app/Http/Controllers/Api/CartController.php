<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function addToCart(Request $request)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'BUYER') {
                throw new Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            $user_id = $current_user->id;
            $cart_id = null;

            $validated = $request->validate([
                'book_id' => 'required|exists:books,id',
            ]);

            $book_id = $validated['book_id'];
            $validated['user_id'] = $user_id;

            $is_book_is_exist = Book::where('id', $book_id)->exists();

            if (!$is_book_is_exist) {
                throw new Exception("Buku yang ada pesan tidak tersedia.");
            }

            $book_stock = Book::where('id', $book_id)->value('stock');

            if ($book_stock <= 0) {
                throw new Exception("Maaf, stok buku telah habis.");
            }

            $is_cart_exist = Cart::where('user_id', $user_id)->exists();

            if (!$is_cart_exist) {
                $cart = Cart::create([
                    'user_id' => $user_id
                ]);

                $cart_id = $cart->id;
            } else {
                $cart = Cart::where('user_id', $user_id)->first();

                $cart_id = $cart->id;
            }

            $is_book_exist_in_cart = CartItem::where('cart_id', $cart_id)->where('book_id', $book_id)->exists();

            if ($is_book_exist_in_cart) {
                $book_in_cart = CartItem::where('cart_id', $cart_id)->where('book_id', $book_id)->first();

                $book_in_cart->update([
                    'quantity' => $book_in_cart->quantity + 1
                ]);
            } else {
                $book_in_cart = CartItem::create([
                    'cart_id'  => $cart_id,
                    'book_id'  => $book_id,
                    'quantity' => 1
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Buku berhasil ditambahkan ke keranjang.'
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

    public function carts()
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'BUYER') {
                throw new Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            $carts = Cart::where('user_id', $current_user->id)
                        ->with(['cartItems.book'])
                        ->get();

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil diambil.',
                'data'    => $carts 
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

    public function checkItem(Request $request)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'BUYER') {
                throw new Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            $validated = $request->validate([
                'cart_items'                => 'required|array|min:1',
                'cart_items.*.cart_item_id' => 'required|exists:cart_items,id'
            ]);

            foreach ($validated['cart_items'] as $item) {
                $cart_item = CartItem::where('id', $item['cart_item_id'])->delete();
            }

            return response()->json([
                'success' => true,
                'message' => 'Buku telah dihapus.'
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

    public function clearCart(Cart $cart)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'BUYER') {
                throw new Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            $cleared_cart = CartItem::where('cart_id', $cart->id)->delete();

            return response()->json([
                'success' => true,
                'message' => 'Keranjang telah dikosongkan.'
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
    
    public function deleteBookFromCart(CartItem $cart_item)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'BUYER') {
                throw new Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            $cart_item->delete();

            return response()->json([
                'success' => true,
                'message' => 'Buku berhasil dihapus dari keranjang.'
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

    public function updateCartQuantity(Request $request, CartItem $cart_item)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'BUYER') {
                throw new Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            $validated = $request->validate([
                'quantity' => 'required|integer|min:0'
            ]);

            $new_quantity = $validated['quantity'];

            $cart_item->update([
                'quantity' => $new_quantity
            ]);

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
