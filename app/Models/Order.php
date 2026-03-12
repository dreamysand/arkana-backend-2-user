<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\OrderItem;
use App\Models\User;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_id',
        'total_amount',
        'status',
        'midtrans_order_id',
        'paid_at'
    ];

    public function buyer()
    {
        return $this->belongsTo(User::class)->where('role', 'BUYER');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
