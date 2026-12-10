<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Chat\SendChatMessageRequest;
use App\Models\ChatMessage;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends BaseApiController
{
    /**
     * GET /api/chat/conversations — daftar percakapan saya.
     */
    public function conversations(Request $request): JsonResponse
    {
        $me = $request->user()->id;

        $messages = ChatMessage::query()
            ->with(['sender:id,name,avatar', 'receiver:id,name,avatar', 'product:id,name,slug,images,seller_id'])
            ->where(fn ($q) => $q->where('sender_id', $me)->orWhere('receiver_id', $me))
            ->orderByDesc('created_at')
            ->get();

        $conversations = $messages
            ->groupBy(fn (ChatMessage $m) => $m->product_id.'|'.($m->sender_id === $me ? $m->receiver_id : $m->sender_id))
            ->map(function ($group) use ($me) {
                $latest = $group->first();
                $partner = $latest->sender_id === $me ? $latest->receiver : $latest->sender;

                $unread = $group
                    ->filter(fn (ChatMessage $m) => $m->receiver_id === $me && ! $m->is_read)
                    ->count();

                return [
                    'partner' => $partner ? [
                        'id' => $partner->id,
                        'name' => $partner->name,
                        'avatar' => $partner->avatar ? url('storage/'.$partner->avatar) : null,
                    ] : null,
                    'product' => $latest->product ? [
                        'id' => $latest->product->id,
                        'name' => $latest->product->name,
                        'slug' => $latest->product->slug,
                        'cover_image' => $latest->product->cover_image,
                    ] : null,
                    'last_message' => $latest->message,
                    'last_message_at' => $latest->created_at?->toIso8601String(),
                    'unread_count' => $unread,
                ];
            })
            ->values();

        return $this->ok($conversations, 'Daftar percakapan');
    }

    /**
     * GET /api/chat/messages?product_id=&user_id= — riwayat chat dengan satu user.
     */
    public function messages(Request $request): JsonResponse
    {
        $me = $request->user()->id;

        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'product_id' => ['nullable', 'exists:products,id'],
        ]);

        $query = ChatMessage::query()
            ->with(['sender:id,name,avatar', 'product:id,name,slug'])
            ->where(function ($q) use ($me, $data) {
                $q->where(function ($inner) use ($me, $data) {
                    $inner->where('sender_id', $me)->where('receiver_id', $data['user_id']);
                })->orWhere(function ($inner) use ($me, $data) {
                    $inner->where('sender_id', $data['user_id'])->where('receiver_id', $me);
                });
            });

        if (! empty($data['product_id'])) {
            $query->where('product_id', $data['product_id']);
        }

        // Tandai pesan partner sebagai sudah dibaca
        ChatMessage::query()
            ->where('sender_id', $data['user_id'])
            ->where('receiver_id', $me)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = $query->orderBy('created_at')->paginate($request->integer('per_page', 30));

        $mapped = $messages->getCollection()->map(fn (ChatMessage $m) => $this->messagePayload($m));

        return $this->paginated($messages->setCollection($mapped), 'Riwayat chat');
    }

    /**
     * POST /api/chat/messages — kirim pesan.
     */
    public function send(SendChatMessageRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (! empty($data['product_id'])) {
            Product::findOrFail($data['product_id']);
        }

        $message = ChatMessage::create([
            'product_id' => $data['product_id'] ?? null,
            'sender_id' => $request->user()->id,
            'receiver_id' => $data['receiver_id'],
            'message' => $data['message'],
        ]);

        return $this->created($this->messagePayload($message->load('sender', 'receiver', 'product')), 'Pesan terkirim');
    }

    /* ------------------------------------------------------------------ */

    public function messagePayload(ChatMessage $message): array
    {
        return [
            'id' => $message->id,
            'message' => $message->message,
            'is_read' => $message->is_read,
            'sender' => $message->sender ? [
                'id' => $message->sender->id,
                'name' => $message->sender->name,
                'avatar' => $message->sender->avatar ? url('storage/'.$message->sender->avatar) : null,
            ] : null,
            'receiver' => $message->receiver ? [
                'id' => $message->receiver->id,
                'name' => $message->receiver->name,
                'avatar' => $message->receiver->avatar ? url('storage/'.$message->receiver->avatar) : null,
            ] : null,
            'product' => $message->product ? [
                'id' => $message->product->id,
                'name' => $message->product->name,
                'slug' => $message->product->slug,
            ] : null,
            'created_at' => $message->created_at?->toIso8601String(),
        ];
    }
}
