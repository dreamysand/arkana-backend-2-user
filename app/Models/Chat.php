<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Book;
use App\Models\ChatMessage;
use App\Models\User;

class Chat extends Model
{
    protected $fillable = [
        'buyer_id',
        'seller_id',
        'book_id'
    ];

    public function buyer()
    {
        return $this->belongsTo(User::class)->where('role', 'BUYER');
    }

    public function seller()
    {
        return $this->belongsTo(User::class)->where('role', 'SELLER');
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function chatMessages()
    {
        return $this->hasMany(ChatMessage::class);
    }
}
