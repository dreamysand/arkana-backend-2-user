<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MidtransController extends Controller
{
    public function handleWebhook(Request $request)
    {
        try {
            $serverKey = config('midtrans.server_key');

            $signature = hash(
                'sha512',
                $request->order_id .
                $request->status_code .
                $request->gross_amount .
                $serverKey
            );

            if ($signature !== $request->signature_key) {
                return response()->json([
                    'message' => 'Invalid signature'
                ], 200);
            }

            $order = Order::where('midtrans_order_id', $request->order_id)->first();

            if (!$order) {
                return response()->json([
                    'message' => 'Order not found'
            ], 200);
            }

            if ($order->status === 'PAID') {
                return response()->json([
                    'message' => 'Already processed
                '], 200);
            }

            $message = null;
            $newStatus = $order->status;

            $sellerIds = OrderItem::where('order_id', $order->id)
                                ->pluck('seller_id')
                                ->unique()
                                ->toArray();

            switch ($request->transaction_status) {
                case 'capture':
                case 'settlement':
                    $newStatus = 'PAID';
                    $message   = 'Pembayaran berhasil 🎉';
                    break;

                case 'pending':
                    $newStatus = 'PENDING_PAYMENT';
                    $message   = 'Menunggu pembayaran ⏳';
                    break;

                case 'expire':
                case 'cancel':
                case 'deny':
                    $newStatus = 'CANCELLED';
                    $message   = 'Pembayaran gagal ❌';
                    break;
            }

            $order->update([
                'status' => $newStatus
            ]);

            $targets = array_merge(
                [$order->buyer_id],
                $sellerIds
            );

            event(new \App\Events\MidtransCallback($order->id, $message));

            return response()->json([
                'message' => 'OK'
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
                'message' => 'Handled'
            ], 200);
        }
    }
}
