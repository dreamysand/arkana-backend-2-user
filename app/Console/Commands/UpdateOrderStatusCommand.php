<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Events\OrderUpdated;
use App\Events\OrderItemUpdated;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;

class UpdateOrderStatusCommand extends Command
{
    protected $signature = 'order:auto-update';
    protected $description = 'Simulasi alur logistik realtime setiap X detik';

    public function handle()
    {
        DB::transaction(function () {
            // STEP 1: CONFIRMED -> SHIPPED
            // Kita ambil datanya dulu satu-satu supaya bisa trigger event per item
            $confirmedItems = OrderItem::where('status', 'CONFIRMED')
                ->whereNotNull('confirmed_at')
                ->get();

            foreach ($confirmedItems as $item) {
                $item->update([
                    'status' => 'SHIPPED',
                    'shipped_at' => now()
                ]);
                event(new OrderItemUpdated($item)); // Trigger untuk UI item
            }

            // STEP 2: SHIPPED -> DELIVERED
            $shippedItems = OrderItem::where('status', 'SHIPPED')
                ->whereNotNull('shipped_at')
                ->get();

            foreach ($shippedItems as $item) {
                $item->update([
                    'status' => 'DELIVERED',
                    'delivered_at' => now()
                ]);
                event(new OrderItemUpdated($item)); // Trigger untuk UI item
            }

            // STEP 3: Logic Penyelesaian Order Induk
            $orders = Order::where('status', 'PAID')->get();

            foreach ($orders as $order) {
                $items = $order->orderItems;
                $totalItems = $items->count();
                
                if ($totalItems === 0) continue;

                $deliveredCount = $items->where('status', 'DELIVERED')->count();
                $rejectedCount = $items->where('status', 'REJECTED')->count();

                // Cek apakah semua item sudah di posisi terminal (Delivered/Rejected)
                if (($deliveredCount + $rejectedCount) === $totalItems) {
                    
                    if ($rejectedCount === $totalItems) {
                        $order->update(['status' => 'CANCELLED']);
                    } else {
                        $order->update(['status' => 'COMPLETED']);
                    }

                    // Trigger event untuk update status Order secara keseluruhan
                    event(new OrderUpdated($order));
                    $this->info("Order #{$order->id} updated to {$order->status}");
                }
            }
        });
    }
}