<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use App\Services\MediaStorage;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    /** How many messages a thread loads at a time. */
    private const PAGE = 50;

    /* ---------------------------------------------------------------------
     | Finding people
     |--------------------------------------------------------------------- */

    /**
     * Search everybody you can message by name (or e-mail), so any role can
     * start a conversation with any other role.
     */
    public function users(Request $request)
    {
        $me = $request->user();
        $search = trim((string) $request->query('search'));

        $query = User::query()
            ->whereKeyNot($me->id)
            // Accounts still waiting for approval cannot sign in, so there is
            // no point offering them.
            ->where(function ($q) {
                $q->where('approval_status', 'approved')->orWhereNull('approval_status');
            });

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        $users = $query->orderBy('name')->limit(30)->get(['id', 'name', 'email', 'role', 'photo']);

        return response()->json($users->map(fn (User $u) => $this->personPayload($u)));
    }

    /* ---------------------------------------------------------------------
     | Conversations
     |--------------------------------------------------------------------- */

    public function conversations(Request $request)
    {
        $me = $request->user();

        $conversations = Conversation::with([
            'participants:id,name,role,photo',
            'latestMessage.user:id,name,photo',
        ])
            ->whereHas('participants', fn ($q) => $q->whereKey($me->id))
            ->orderByDesc(DB::raw('COALESCE(last_message_at, conversations.created_at)'))
            ->get();

        return response()->json($conversations->map(fn (Conversation $c) => $this->conversationPayload($c, $me)));
    }

    /**
     * Open a chat. Re-using an existing direct conversation means two people
     * always share one thread instead of creating a new one each time.
     */
    public function store(Request $request)
    {
        $me = $request->user();

        $request->validate([
            'type' => 'required|in:direct,group',
            'user_id' => 'required_if:type,direct|nullable|integer|exists:users,id',
            'name' => 'required_if:type,group|nullable|string|max:120',
            'user_ids' => 'required_if:type,group|nullable|array|min:1',
            'user_ids.*' => 'integer|exists:users,id',
        ]);

        if ($request->type === 'direct') {
            if ((int) $request->user_id === $me->id) {
                return response()->json(['message' => 'You cannot start a chat with yourself.'], 422);
            }

            $existing = $this->directConversation((int) $me->id, (int) $request->user_id);
            if ($existing) {
                $existing->load(['participants', 'latestMessage.user']);
                return response()->json($this->conversationPayload($existing, $me));
            }

            $conversation = Conversation::create([
                'type' => 'direct',
                'created_by' => $me->id,
            ]);
            $conversation->participants()->attach([$me->id, (int) $request->user_id]);

            $conversation->load(['participants', 'latestMessage.user']);
            return response()->json($this->conversationPayload($conversation, $me), 201);
        }

        // Group: the creator plus whoever they picked, without duplicates.
        $memberIds = collect($request->user_ids)
            ->map(fn ($id) => (int) $id)
            ->reject(fn ($id) => $id === $me->id)
            ->unique()
            ->values();

        $conversation = Conversation::create([
            'type' => 'group',
            'name' => $request->name,
            'created_by' => $me->id,
        ]);
        $conversation->participants()->attach($memberIds->push($me->id)->all());

        $conversation->load(['participants', 'latestMessage.user']);
        return response()->json($this->conversationPayload($conversation, $me), 201);
    }

    /** Add people to a group you are already part of. */
    public function addParticipants(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        $this->authorizeMember($conversation, $me);

        if ($conversation->type !== 'group') {
            return response()->json(['message' => 'Only group chats can take new members.'], 422);
        }

        $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'integer|exists:users,id',
        ]);

        $existing = $conversation->participants()->pluck('users.id')->all();
        $add = collect($request->user_ids)->map(fn ($id) => (int) $id)->diff($existing)->values();

        if ($add->isEmpty()) {
            return response()->json(['message' => 'Those people are already in this group.'], 422);
        }

        $conversation->participants()->attach($add->all());
        $conversation->load(['participants', 'latestMessage.user']);

        return response()->json($this->conversationPayload($conversation, $me));
    }

    /** Leave a group chat. */
    public function leave(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        $this->authorizeMember($conversation, $me);

        $conversation->participants()->detach($me->id);

        return response()->json(['message' => 'You left the conversation.']);
    }

    /* ---------------------------------------------------------------------
     | Messages
     |--------------------------------------------------------------------- */

    public function messages(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        $this->authorizeMember($conversation, $me);

        $query = $conversation->messages()->with('user:id,name,role,photo');

        // Polling asks only for what it has not seen yet.
        if ($request->filled('after_id')) {
            return response()->json(
                $query->where('id', '>', (int) $request->query('after_id'))
                    ->orderBy('id')
                    ->limit(self::PAGE)
                    ->get()
            );
        }

        // Otherwise hand back the tail of the thread, oldest first.
        $messages = $query->orderByDesc('id')->limit(self::PAGE)->get()->sortBy('id')->values();

        return response()->json($messages);
    }

    /** Send a text message, a photo, or a voice note. */
    public function send(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        $this->authorizeMember($conversation, $me);

        $request->validate([
            'type' => 'required|in:text,image,voice',
            'body' => 'nullable|string|max:5000',
            'duration' => 'nullable|integer|min:0|max:600',
            'attachment' => 'nullable|file|max:15360',
        ]);

        $file = $request->file('attachment');
        $body = trim((string) $request->body);

        if ($request->type === 'text' && $body === '') {
            return response()->json(['message' => 'Please type a message first.'], 422);
        }

        if ($request->type !== 'text' && !$file) {
            return response()->json(['message' => 'The attachment is missing.'], 422);
        }

        if ($request->type === 'image' && $file && !str_starts_with((string) $file->getMimeType(), 'image/')) {
            return response()->json(['message' => 'That file is not an image.'], 422);
        }

        // Browsers record audio-only voice notes as audio/webm, but some report
        // video/webm, so both are accepted as a voice note.
        if ($request->type === 'voice' && $file) {
            $mime = (string) $file->getMimeType();
            if (!str_starts_with($mime, 'audio/') && !str_starts_with($mime, 'video/')) {
                return response()->json(['message' => 'That file is not a voice recording.'], 422);
            }
        }

        $data = [
            'user_id' => $me->id,
            'type' => $request->type,
            'body' => $body !== '' ? $body : null,
        ];

        if ($file) {
            // A picture is stored as WebP, so take the type and size from what
            // was actually stored rather than what the browser reported.
            $stored = MediaStorage::store($file, 'chat');

            $data['attachment_path'] = $stored->url;
            $data['attachment_mime'] = $stored->mime;
            $data['attachment_size'] = $stored->bytes;
            $data['attachment_duration'] = $request->type === 'voice' ? (int) $request->duration : null;
        }

        $message = $conversation->messages()->create($data);
        $conversation->forceFill(['last_message_at' => $message->created_at])->save();

        // Sending counts as reading, so the sender's own badge never goes up.
        $conversation->participants()->updateExistingPivot($me->id, ['last_read_at' => now()]);

        $message->load('user:id,name,role,photo');

        return response()->json($message, 201);
    }

    /** Mark the whole thread read. */
    public function read(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        $this->authorizeMember($conversation, $me);

        $conversation->participants()->updateExistingPivot($me->id, ['last_read_at' => now()]);

        return response()->json(['message' => 'ok']);
    }

    /** Total unread messages, for the sidebar badge. */
    public function unreadCount(Request $request)
    {
        $me = $request->user();

        $total = 0;
        foreach ($this->myConversations($me->id) as $conversation) {
            $total += $this->unreadFor($conversation, $me->id);
        }

        return response()->json(['unread_count' => $total]);
    }

    /* ---------------------------------------------------------------------
     | Helpers
     |--------------------------------------------------------------------- */

    private function myConversations(int $userId)
    {
        return Conversation::with('participants:id,name,role,photo')
            ->whereHas('participants', fn ($q) => $q->whereKey($userId))
            ->get();
    }

    /** 403 unless the user is part of the conversation. */
    private function authorizeMember(Conversation $conversation, User $user): void
    {
        abort_unless($conversation->hasParticipant($user->id), 403, 'You are not part of this conversation.');
    }

    /** The direct thread between two people, if they already have one. */
    private function directConversation(int $a, int $b): ?Conversation
    {
        return Conversation::where('type', 'direct')
            ->whereHas('participants', fn ($q) => $q->whereKey($a))
            ->whereHas('participants', fn ($q) => $q->whereKey($b))
            ->has('participants', '=', 2)
            ->first();
    }

    /** Messages from other people since this member last opened the thread. */
    private function unreadFor(Conversation $conversation, int $userId): int
    {
        $pivot = $conversation->participants->firstWhere('id', $userId);
        $lastRead = $pivot?->pivot?->last_read_at;

        return $conversation->messages()
            ->where('user_id', '!=', $userId)
            ->when($lastRead, fn ($q) => $q->where('created_at', '>', $lastRead))
            ->count();
    }

    /**
     * A ready-to-render conversation: groups use their name, a direct chat is
     * labelled with the other person, so the client never has to work it out.
     */
    private function conversationPayload(Conversation $conversation, User $me): array
    {
        $other = $conversation->participants->firstWhere('id', '!=', $me->id);
        $latest = $conversation->latestMessage;

        return [
            'id' => $conversation->id,
            'type' => $conversation->type,
            'name' => $conversation->name,
            'title' => $conversation->type === 'group'
                ? ($conversation->name ?: 'Group chat')
                : ($other?->name ?? 'Unknown'),
            'avatar' => $conversation->type === 'group' ? null : $other?->photo,
            'participants' => $conversation->participants
                ->map(fn (User $u) => $this->personPayload($u))
                ->values(),
            'last_message' => $latest ? [
                'id' => $latest->id,
                'body' => $latest->body,
                'type' => $latest->type,
                'user_id' => $latest->user_id,
                'user_name' => $latest->user?->name,
                'created_at' => $latest->created_at,
            ] : null,
            'unread_count' => $this->unreadFor($conversation, $me->id),
            'last_message_at' => $conversation->last_message_at,
            'created_at' => $conversation->created_at,
        ];
    }

    private function personPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'photo' => $user->photo,
        ];
    }
}
