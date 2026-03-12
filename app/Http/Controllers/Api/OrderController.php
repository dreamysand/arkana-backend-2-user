<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Midtrans\Config;
use Midtrans\Snap;

class OrderController extends Controller
{
    public function addOrder(Request $request)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new \Exception('Akun tidak ditemukan.');
            }

            if ($current_user->role !== 'BUYER') {
                throw new \Exception('Anda tidak memiliki akses untuk melakukan operasi ini.');
            }

            $order_id = null;

            $validated = $request->validate([
                'total_amount'                   => 'required|numeric|min:0',
                'cart_items'                     => 'required|array|min:1',
                'cart_items.*.seller_id'         => 'required|exists:users,id',
                'cart_items.*.cart_item_id'      => 'required|exists:cart_items,id',
                'cart_items.*.book_id'           => 'required|exists:books,id',
                'cart_items.*.quantity'          => 'required|integer|min:0',
                'cart_items.*.price_at_purchase' => 'required|numeric|min:0'
            ]);

            $order = Order::create([
                'buyer_id'          => $current_user->id,
                'total_amount'      => $validated['total_amount'],
                'midtrans_order_id' => 'ORDER-' . uniqid(). '-' . time(),
            ]);

            event(new \App\Events\OrderUpdated($order));

            $order_id = $order->id;

            foreach ($validated['cart_items'] as $item) {
                $book_id = $item['book_id'];

                $book = Book::find($book_id);

                if ($book->stock <= 0) {
                    throw new \Exception("Maaf, stok buku telah habis.");
                }

                if ($book->stock <= $item['quantity']) {
                    throw new \Exception("Maaf, stok buku tidak mencukupi.");
                }

                $order_item = OrderItem::create([
                    'order_id'          => $order_id,
                    'seller_id'         => $item['seller_id'],
                    'book_id'           => $book_id,
                    'quantity'          => $item['quantity'],
                    'price_at_purchase' => $item['price_at_purchase']
                ]);

                event(new \App\Events\OrderItemUpdated($order_item));

                $quantity = $item['quantity'];
                $msg = "{$current_user->name} melakukan pemesanan buku {$book->title} sebanyak {$quantity}";
                
                $notification = Notification::create([
                    'user_id' => $item['seller_id'],
                    'title'   => 'Pesanan masuk',
                    'message' => $msg
                ]);

                event(new \App\Events\NotificationSent($notification));

            }

            return response()->json([
                'success' => true,
                'message' => 'Pemesanan berhasil dilakukan.'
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

    public function orderItems()
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            $order_items = OrderItem::where('seller_id', $current_user->id)
                                ->with('book')
                                ->with('order')
                                ->get()
                                ->groupBy('order_id');

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil diambil.',
                'data'    => $order_items 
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

    public function orders()
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            $orders = Order::where('buyer_id', $current_user->id)
                        ->with('orderItems.book.seller')
                        ->get();

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil diambil.',
                'data'    => $orders 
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

    public function updateOrder(Request $request, Order $order)
    {
        try {
            $current_user = Auth::guard('api')->user();
            if (!$current_user) throw new Exception('Akun tidak ditemukan.');

            $validated = $request->validate([
                'status' => 'required|string|max:255'
            ]);

            $notif_msg = "Status pesanan #{$order->id} diperbarui menjadi {$validated['status']}.";

            if ($validated['status'] === "PAID") {
                $notif_msg = "Pembayaran untuk pesanan #{$order->id} berhasil diterima.";
            } else if ($validated['status'] === "CANCELLED") {
                $notif_msg = $order->status === "PAID" 
                    ? "Pesanan #{$order->id} dibatalkan, silakan melanjutkan proses refund." 
                    : "Pesanan #{$order->id} telah dibatalkan.";

                OrderItem::where('order_id', $order->id)->update([
                    'status'           => 'REJECTED',
                    'rejection_reason' => 'Pesanan telah dibatalkan oleh sistem/pengguna.'
                ]);
            }

            $order->update($validated);
            event(new \App\Events\OrderUpdated($order));

            foreach ($order->orderItems as $item) {
                $notification = Notification::create([
                    'user_id' => $item['seller_id'],
                    'title'   => 'Pesanan diperbarui',
                    'message' => $notif_msg
                ]);

                event(new \App\Events\NotificationSent($notification));
            }

            return response()->json([
                'success' => true,
                'message' => 'Berhasil memperbarui status pesanan.'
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

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function updateOrderItem(Request $request, OrderItem $order_item)
    {
        try {
            $current_user = Auth::guard('api')->user();
            if (!$current_user) throw new Exception('Akun tidak ditemukan.');

            $validated = $request->validate([
                'status'           => 'required|string|max:255',
                'receipt_id'       => 'nullable|string|max:255',
                'tracking_link'    => 'nullable|string',
                'rejection_reason' => 'nullable|string'
            ]);

            $book = $order_item->book; 
            $status_text = $validated['status'];
            $notif_msg = "Item '{$book->title}' telah diupdate menjadi {$status_text}.";

            if ($validated['status'] === 'CONFIRMED') {
                if ($order_item->confirmed_at) {
                    return response()->json(['message' => 'Pesanan sudah dikonfirmasi sebelumnya.'], 400);
                }
                
                $book_locked = Book::lockForUpdate()->find($order_item->book_id);
                if ($book_locked->stock < $order_item->quantity) {
                    throw new Exception("Stok buku '{$book->title}' tidak mencukupi.");
                }

                $book_locked->decrement('stock', $order_item->quantity);
                $order_item->confirmed_at = now();
                $notif_msg = "Penjual telah mengonfirmasi pesanan buku: {$book->title}.";

            } elseif ($validated['status'] === 'SHIPPED') {
                if (!$order_item->confirmed_at) {
                    return response()->json(['message' => 'Pesanan belum dikonfirmasi.'], 400);
                }
                $order_item->shipped_at = now();
                $notif_msg = "Buku '{$book->title}' sedang dalam pengiriman. Resi: " . ($validated['receipt_id'] ?? '-');

            } elseif ($validated['status'] === 'DELIVERED') {
                if (!$order_item->shipped_at) {
                    return response()->json(['message' => 'Pesanan belum dikirim.'], 400);
                }
                $order_item->delivered_at = now();
                $notif_msg = "Buku '{$book->title}' telah sampai di tujuan.";
            }

            $order_item->fill($validated);
            $order_item->save();

            event(new \App\Events\OrderItemUpdated($order_item));

            return response()->json([
                'success' => true,
                'message' => 'Status item berhasil diperbarui.',
                'notification' => [
                    'user_id' => $order_item->order->buyer_id,
                    'title'   => 'Update Pengiriman',
                    'message' => $notif_msg
                ]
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

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function generateSnapToken(Order $order)
    {
        try {
            Config::$serverKey = env('MIDTRANS_SERVER_KEY');
            Config::$isProduction = (bool) env('MIDTRANS_IS_PRODUCTION', false);
            Config::$isSanitized = true;
            Config::$is3ds = true;

            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new \Exception('Akun tidak ditemukan.');
            }

            $params = [
                'transaction_details' => [
                    'order_id' => $order->midtrans_order_id,
                    'gross_amount' => (int) $order->total_amount 
                ],
                'customer_details' => [
                    'first_name' => $order->buyer->name,
                    'email' => $order->buyer->email
                ],
                'enabled_payments' => ['qris', 'gopay'] 
            ];

            $snap_token = Snap::getSnapToken($params);

            return response()->json([
                'success' => true,
                'snap_token' => $snap_token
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
                'message' => 'Midtrans Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
