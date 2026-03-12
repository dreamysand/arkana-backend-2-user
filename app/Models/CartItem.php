<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Book;
use App\Models\Cart;

class CartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'cart_id',
        'book_id',
        'quantity'
    ];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }
}
