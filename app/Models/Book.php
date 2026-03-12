<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Chat;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'seller_id',
        'category_id',
        'title',
        'author',
        'isbn',
        'price',
        'fund',
        'stock',
        'description',
        'cover_image',
        'total_sales',
    ];

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function chats()
    {
        return $this->hasMany(Chat::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function seller()
    {
        return $this->belongsTo(User::class)->where('role', 'SELLER');
    }
}
