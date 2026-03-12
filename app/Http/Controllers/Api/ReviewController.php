<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function getReviewsByBook(Book $book)
    {
        try {
            $book_id = $book->id;

            $reviews = Review::with('user')->where('book_id', $book_id)->get();

            return response()->json([
                'success' => true,
                'data' => $reviews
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

    public function rate(Request $request)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'BUYER') {
                throw new Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            $message = null;
            $validated = $request->validate([
                'book_id' => 'required|exists:books,id',
                'user_id' => 'required|exists:users,id',
                'rating'  => 'required|integer|max:5',
                'comment' => 'required|string'
            ]);

            $is_user_already_bought = Order::where('buyer_id', $current_user->id)
                                        ->whereIn('status', ['PAID', 'COMPLETED'])
                                        ->whereHas('orderItems', function ($q) use ($validated) {
                                            $q->where('book_id', $validated['book_id']);
                                        })
                                        ->exists();

            if (!$is_user_already_bought) {
                throw new Exception('User belum pernah melakukan pembelian.');
            }

            $is_user_already_rated = Review::where('user_id', $current_user->id)
                                            ->where('book_id', $validated['book_id'])
                                            ->exists();

            if ($is_user_already_rated) {
                $message = "Ulasan diperbarui.";

                $updated_review = Review::where('user_id', $current_user->id)
                            ->where('book_id', $validated['book_id'])
                            ->update($validated);
            } else {
                $message = "Ulasan ditambahkan.";

                $review = Review::create($validated);
            }

            return response()->json([
                'success' => true,
                'message' => $message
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

    public function checkEligibility(Book $book)
    {
        try {
             $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'BUYER') {
                throw new Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            $can_review = false;

            $is_user_already_bought = Order::where('buyer_id', $current_user->id)
                                        ->whereIn('status', ['PAID', 'COMPLETED'])
                                        ->whereHas('orderItems', function ($q) use ($book) {
                                            $q->where('book_id', $book->id);
                                        })
                                        ->exists();

            if ($is_user_already_bought) {
                $can_review = true;
            }

            return response()->json([
                'success' => true,
                'can_review' => $can_review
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
