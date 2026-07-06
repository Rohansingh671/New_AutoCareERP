<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ChatController extends Controller
{
    /**
     * Display the chat interface
     */
    public function index()
    {
        $user = auth()->user();
        $companyId = $user->company_id;

        // Get all users from the same company (excluding current user)
        $companyUsers = User::where('company_id', $companyId)
            ->where('id', '!=', $user->id)
            ->where('is_active', true)
            ->select('id', 'name', 'avatar', 'email')
            ->orderBy('name')
            ->get();

        // Get existing conversations with latest message and unread count
        $conversations = Conversation::where('company_id', $companyId)
            ->where(function ($query) use ($user) {
                $query->where('user_one_id', $user->id)
                    ->orWhere('user_two_id', $user->id);
            })
            ->with(['userOne:id,name,avatar', 'userTwo:id,name,avatar', 'latestMessage'])
            ->get()
            ->map(function ($conversation) use ($user) {
                $otherUser = $conversation->getOtherUser($user);
                return [
                    'id' => $conversation->id,
                    'other_user' => $otherUser,
                    'latest_message' => $conversation->latestMessage->first(),
                    'unread_count' => $conversation->unreadCountFor($user),
                ];
            })
            ->sortByDesc(function ($conv) {
                return $conv['latest_message']?->created_at ?? now()->subYears(10);
            })
            ->values();

        return view('chat', compact('companyUsers', 'conversations'));
    }

    /**
     * Get or create a conversation with a user and return messages
     */
    public function show(User $recipient): JsonResponse
    {
        $user = auth()->user();

        // Ensure recipient is from same company
        if ($recipient->company_id !== $user->company_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $conversation = Conversation::findOrCreateBetween($user, $recipient, $user->company_id);

        // Mark messages as read
        $conversation->messages()
            ->where('sender_id', $recipient->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        // Get messages
        $messages = $conversation->messages()
            ->with('sender:id,name,avatar')
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'conversation_id' => $conversation->id,
            'recipient' => [
                'id' => $recipient->id,
                'name' => $recipient->name,
                'avatar' => $recipient->avatar,
            ],
            'messages' => $messages,
        ]);
    }

    /**
     * Send a message
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'recipient_id' => 'required|exists:users,id',
            'body' => 'required|string|max:5000',
        ]);

        $user = auth()->user();
        $recipient = User::findOrFail($request->recipient_id);

        // Ensure recipient is from same company
        if ($recipient->company_id !== $user->company_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $conversation = Conversation::findOrCreateBetween($user, $recipient, $user->company_id);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'body' => $request->body,
        ]);

        $message->load('sender:id,name,avatar');

        return response()->json([
            'message' => $message,
            'conversation_id' => $conversation->id,
        ]);
    }

    /**
     * Get new messages for a conversation (for polling)
     */
    public function getMessages(Conversation $conversation, Request $request): JsonResponse
    {
        $user = auth()->user();

        // Ensure user is part of this conversation
        if ($conversation->user_one_id !== $user->id && $conversation->user_two_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $lastMessageId = $request->query('after', 0);

        // Get new messages
        $messages = $conversation->messages()
            ->where('id', '>', $lastMessageId)
            ->with('sender:id,name,avatar')
            ->orderBy('created_at', 'asc')
            ->get();

        // Mark received messages as read
        $otherUserId = $conversation->user_one_id === $user->id 
            ? $conversation->user_two_id 
            : $conversation->user_one_id;

        $conversation->messages()
            ->where('sender_id', $otherUserId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'messages' => $messages,
        ]);
    }

    /**
     * Get unread counts for sidebar badge
     */
    public function unreadCounts(): JsonResponse
    {
        $user = auth()->user();
        
        $totalUnread = $user->unreadMessagesCount();

        // Get per-conversation unread counts
        $conversations = Conversation::where('company_id', $user->company_id)
            ->where(function ($query) use ($user) {
                $query->where('user_one_id', $user->id)
                    ->orWhere('user_two_id', $user->id);
            })
            ->get()
            ->mapWithKeys(function ($conversation) use ($user) {
                return [$conversation->id => $conversation->unreadCountFor($user)];
            });

        return response()->json([
            'total' => $totalUnread,
            'conversations' => $conversations,
        ]);
    }
}
