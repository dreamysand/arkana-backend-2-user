<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chat;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function chats()
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            $user_type = ($current_user->role !== 'SUPERADMIN' && $current_user->role === "BUYER") ? "buyer_id" : "seller_id";

            $chats = Chat::with('chatMessages')
                        ->with('book')
                        ->where($user_type, $current_user->id)
                        ->get();

            return response()->json([
                'success' => true,
                'data' => $chats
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
                'message' => 'Gagal mengambil data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function deleteChatMessages(Request $request)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            $validated = $request->validate([
                'messages'                   => 'required|array|min:1',
                'messages.*.chat_message_id' => 'required|exists:chat_messages,id'
            ]);

            foreach ($validated['messages'] as $message) {
                $chat_message = ChatMessage::where('id', $message['chat_message_id'])->delete();

                event(new \App\Events\MessageDeleted($chat_message));
            }

            return response()->json([
                'success' => true,
                'message' => 'Pesan berhasil dihapus.'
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
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function editChatMessage(Request $request, ChatMessage $chat_message)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            $validated = $request->validate([
                'message' => 'required|string'
            ]);

            $chat_message->update([
                'message' => $request->message,
                'edited_at' => now()
            ]);

            event(new \App\Events\MessageEdited($chat_message));

            return response()->json([
                'success' => true,
                'message' => 'Pesan berhasil diperbarui.'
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
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function findOrCreateChat(Request $request)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            $chat = Chat::firstOrCreate(
                [
                    'buyer_id'  => $current_user->id,
                    'seller_id' => $request->seller_id,
                    'book_id'   => $request->book_id,
                ]
            );

            $chat_found = Chat::with(['buyer', 'seller', 'book'])->find($chat->id);
            
            if (!$chat_found) {
                throw new Exception('Chat tidak ditemukan.');
            }

            event(new \App\Events\ChatCreated($chat));

            return response()->json([
                'success' => true,
                'message' => 'Pesan berhasil diperbarui.'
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
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getChatMessages(Chat $chat)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            $chat_messages = ChatMessage::where('chat_id', $chat->id)->get();

            return response()->json([
                'success' => true,
                'data' => $chat_messages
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

    public function readMessages(Request $request)
    {
        try {
            $current_user = Auth::guard('api')->user();

            if (!$current_user) {
                throw new Exception('Akun tidak ditemukan.');
            }

            $readed_messages = ChatMessage::where('chat_id', $request->chat_id)
                                      ->where('receiver_id', $current_user->id)
                                      ->where('is_read', false)
                                      ->update(['is_read' => true]);
            
            event(new \App\Events\MessageReaded($request->chat_id, $current_user->id));

            return response()->json([
                'success' => true,
                'message' => 'Pesan sudah dibaca.'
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
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    public function sendMessage(Request $request)
    {
        try {
            $current_user = Auth::guard('api')->user();
            
            $validated = $request->validate([
                'sender_id'   => 'required|exists:users,id',
                'receiver_id' => 'required|exists:users,id',
                'book_id'     => 'required|exists:books,id',
                'message'     => 'required|string'
            ]);

            $sender_role = $current_user->role;
            $buyer_id = ($sender_role === 'BUYER') ? $validated['sender_id'] : $validated['receiver_id'];
            $seller_id = ($sender_role === 'SELLER') ? $validated['sender_id'] : $validated['receiver_id'];

            $chat = Chat::firstOrCreate([
                'buyer_id'  => $buyer_id,
                'seller_id' => $seller_id,
                'book_id'   => $validated['book_id']
            ]);

            $chat_message = ChatMessage::create([
                'chat_id'     => $chat->id,
                'sender_id'   => $validated['sender_id'],
                'receiver_id' => $validated['receiver_id'],
                'message'     => $validated['message'],
            ]);

            event(new \App\Events\MessageSent($chat_message));

            return response()->json(['success' => true, 'data' => $chat_message], 200);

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
}
