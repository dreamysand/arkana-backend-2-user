<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\User;

Broadcast::routes([
    'middleware' => ['auth:sanctum']
]);

/*
|--------------------------------------------------------------------------
| Public Channels
|--------------------------------------------------------------------------
*/

// public categories
Broadcast::channel('categories', function () {
    return true;
});

// public books
Broadcast::channel('books', function () {
    return true;
});

// superadmin users
Broadcast::channel('users.superadmin', function ($user) {
    return $user->role === 'SUPERADMIN';
});

/*
|--------------------------------------------------------------------------
| Private User Channel
|--------------------------------------------------------------------------
*/

// user.{id}
Broadcast::channel('user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

/*
|--------------------------------------------------------------------------
| Seller Channel
|--------------------------------------------------------------------------
*/

// seller.{id}
Broadcast::channel('seller.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id
        && $user->role === 'SELLER';
});

Broadcast::channel('chat.{id}', function ($user, $chatId) {
    return \App\Models\Chat::where('id', $chatId)
        ->where(function ($q) use ($user) {
            $q->where('buyer_id', $user->id)
              ->orWhere('seller_id', $user->id);
        })
        ->exists();
});