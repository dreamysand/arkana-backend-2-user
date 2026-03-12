<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class SellerController extends Controller
{
    public function dashboard()
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'SELLER') {
                throw new Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            $seller_id = $current_user->id;

            $revenue = OrderItem::where('seller_id', $seller_id)
                ->whereIn('status', ['CONFIRMED', 'SHIPPED', 'DELIVERED'])
                ->whereHas('order', function ($q) {
                    $q->whereIn('status', ['PAID', 'COMPLETED']);
                })
                ->sum(DB::raw('price_at_purchase * quantity'));

            $sold_books = OrderItem::where('seller_id', $seller_id)
                ->whereIn('status', ['CONFIRMED', 'SHIPPED', 'DELIVERED'])
                ->sum('quantity');

            $new_orders = OrderItem::where('seller_id', $seller_id)
                ->where('status', 'PENDING_CONFIRMATION')
                ->count();

            $satisfaction = Review::whereHas('book', function ($query) use ($seller_id) {
                    $query->where('seller_id', $seller_id);
                })
                ->avg('rating') ?? 0;

            $chart = OrderItem::select(
                    DB::raw('DATE(delivered_at) as label'),
                    DB::raw('SUM(quantity) as value')
                )
                ->where('seller_id', $seller_id)
                ->where('status', 'DELIVERED')
                ->whereNotNull('delivered_at')
                ->where('delivered_at', '>=', Carbon::now()->subDays(6))
                ->groupBy('label')
                ->orderBy('label')
                ->get();

            return response()->json([
                'success' => true,
                'data'    => [
                    'revenue'      => (int) $revenue,
                    'sold_books'   => (int) $sold_books,
                    'new_orders'   => (int) $new_orders,
                    'satisfaction' => round($satisfaction, 1),
                    'chart'        => $chart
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

    public function getReports(Request $request)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user || $current_user->role !== 'SELLER') {
                throw new Exception('Akses ditolak. Hanya untuk Seller.');
            }

            $type = $request->query('type', 'month');

            $query = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('books', 'books.id', '=', 'order_items.book_id')
                ->where('order_items.seller_id', $current_user->id)
                ->where('orders.status', 'PAID') 
                ->select([
                    'orders.id as order_id',
                    'books.title as book_title',
                    'order_items.quantity',
                    DB::raw('(order_items.quantity * order_items.price_at_purchase) as total_price'),
                    DB::raw('DATE(orders.created_at) as date')
                ]);

            if ($type === 'day') {
                $query->whereDate('orders.created_at', Carbon::today());
            } elseif ($type === 'year') {
                $query->whereYear('orders.created_at', Carbon::now()->year);
            } else {
                $query->whereMonth('orders.created_at', Carbon::now()->month)
                      ->whereYear('orders.created_at', Carbon::now()->year);
            }

            return response()->json([
                'success' => true,
                'data'    => $query->orderBy('date', 'DESC')->get()
            ]);

        } catch (Exception $e) {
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
