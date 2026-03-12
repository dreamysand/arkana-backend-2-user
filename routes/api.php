<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\MidtransController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\SellerController;
use App\Http\Controllers\Api\UserManagementController;

Route::middleware(['auth:sanctum'])->prefix('user')->group(function ()
{
	Route::post('/logout', [AuthController::class, 'logout']);

	Route::delete('/delete-seller/{seller}', [UserManagementController::class, 'deleteSeller']);
	Route::get('/get-seller/{seller}', [UserManagementController::class, 'getSeller']);
	Route::get('/get-users', [UserManagementController::class, 'getUsers']);
	Route::post('/add-seller', [UserManagementController::class, 'addSeller']);
	Route::put('/update-seller/{seller}', [UserManagementController::class, 'updateSeller']);
});

Route::prefix('user')->group(function ()
{
	Route::post('/login', [AuthController::class, 'login']);
	Route::post('/register', [AuthController::class, 'register']);
	Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
	Route::post('/reset-password-process', [AuthController::class, 'resetPasswordProcess']);
	Route::post('/reset-password-request', [AuthController::class, 'resetPasswordRequest']);
	Route::post('/reset-password-validate', [AuthController::class, 'resetPasswordValidate']);
});

Route::get('/user/avatar/{path}', function ($path) {
    $fullPath = 'users/' . $path; 

    if (!Storage::disk('private')->exists($fullPath)) {
        Log::error("File tidak ditemukan di disk private: " . $fullPath);
        abort(404);
    }

    return Storage::disk('private')->response($fullPath);
});

Route::middleware(['auth:sanctum'])->prefix('books')->group(function ()
{
	Route::delete('/delete-book/{book}', [BookController::class, 'deleteBook']);
	Route::get('/get-seller-books', [BookController::class, 'getSellerBooks']);
	Route::post('/add-book', [BookController::class, 'addBook']);
	Route::put('/update-book/{book}', [BookController::class, 'updateBook']);
	Route::put('/update-book-stock/{book}', [BookController::class, 'updateBookStock']);
});

Route::prefix('books')->group(function ()
{
	Route::get('/get-book/{book}', [BookController::class, 'getBook']);
	Route::get('/', [BookController::class, 'index']);
});

Route::get('/books/cover/{path}', function ($path) {
    $fullPath = 'books/' . $path;

    if (!Storage::disk('private')->exists($fullPath)) {
        abort(404);
    }

    return Storage::disk('private')->response($fullPath);
});

Route::middleware(['auth:sanctum'])->prefix('carts')->group(function ()
{
	Route::delete('/delete-book-from-cart/{cart_item}', [CartController::class, 'deleteBookFromCart']);
	Route::get('/', [CartController::class, 'carts']);
	Route::post('/add-to-cart', [CartController::class, 'addToCart']);
	Route::post('/check-item', [CartController::class, 'checkItem']);
	Route::post('/clear-cart/{cart}', [CartController::class, 'clearCart']);
	Route::put('/update-cart-quantity/{cart_item}', [CartController::class, 'updateCartQuantity']);
});

Route::middleware(['auth:sanctum'])->prefix('categories')->group(function ()
{
	Route::delete('/delete-category/{category}', [CategoryController::class, 'deleteCategory']);
	Route::get('/get-category/{category}', [CategoryController::class, 'getCategory']);
	Route::post('/add-category', [CategoryController::class, 'addCategory']);
	Route::put('/update-category/{category}', [CategoryController::class, 'updateCategory']);
});

Route::prefix('categories')->group(function ()
{
	Route::get('/', [CategoryController::class, 'index']);
});

Route::middleware(['auth:sanctum'])->prefix('chats')->group(function ()
{
	Route::delete('/delete-chat-messages', [ChatController::class, 'deleteChatMessages']);
	Route::get('/', [ChatController::class, 'chats']);
	Route::get('/get-messages/{chat}', [ChatController::class, 'getChatMessages']);
	Route::post('/find-or-create-chat', [ChatController::class, 'findOrCreateChat']);
	Route::post('/send-message', [ChatController::class, 'sendMessage']);
	Route::put('/edit-chat-message/{chat_message}', [ChatController::class, 'editChatMessage']);
	Route::put('/read-messages', [ChatController::class, 'readMessages']);
});

Route::post('/webhooks/midtrans', [MidtransController::class, 'handleWebhook']);

Route::middleware(['auth:sanctum'])->prefix('notifications')->group(function ()
{
	Route::delete('/delete-notification/{cart_item}', [NotificationController::class, 'deleteNotification']);
	Route::get('/', [NotificationController::class, 'notifications']);
	Route::post('/clear-notifications', [NotificationController::class, 'clearNotifications']);
	Route::post('/read/{notification}', [NotificationController::class, 'readNotification']);
	Route::post('/read-all', [NotificationController::class, 'readAllNotifications']);
	Route::post('/send', [NotificationController::class, 'sendNotification']);
});

Route::middleware(['auth:sanctum'])->prefix('orders')->group(function ()
{
	Route::get('/order-items', [OrderController::class, 'orderItems']);
	Route::get('/', [OrderController::class, 'orders']);
	Route::post('/add', [OrderController::class, 'addOrder']);
	Route::post('/generate-snap-token/{order}', [OrderController::class, 'generateSnapToken']);
	Route::put('/update-order/{order}', [OrderController::class, 'updateOrder']);
	Route::put('/update-order-item/{order_item}', [OrderController::class, 'updateOrderItem']);
});

Route::put('user/profile-update/{user}', [UserManagementController::class, 'updateProfile'])->middleware(['auth:sanctum']);

Route::middleware(['auth:sanctum'])->prefix('reviews')->group(function ()
{
	Route::post('/rate', [ReviewController::class, 'rate']);
});

Route::prefix('reviews')->group(function ()
{
	Route::get('/get-reviews-by-book/{book}', [ReviewController::class, 'getReviewsByBook']);
	Route::get('/check-eligibility/{book}', [ReviewController::class, 'checkEligibility']);
});

Route::middleware(['auth:sanctum'])->prefix('sellers')->group(function ()
{
	Route::get('/dashboard', [SellerController::class, 'dashboard']);
	Route::get('/get-reports', [SellerController::class, 'getReports']);
});