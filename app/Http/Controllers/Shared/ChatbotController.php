<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\UserSkillListing;
use App\Services\OllamaException;
use App\Services\OllamaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChatbotController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'conversation_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $conversation = null;
        if (isset($validated['conversation_id'])) {
            $conversation = $this->ownedConversations($request)->findOrFail((int) $validated['conversation_id']);
        }

        $query = ['chat' => 'open'];
        if ($request->boolean('new')) {
            $query['new'] = '1';
        } elseif ($conversation) {
            $query['conversation_id'] = $conversation->getKey();
        }

        return redirect()->route('home', $query);
    }

    public function history(Request $request, int $conversation): JsonResponse
    {
        $chat = $this->ownedConversations($request)->find($conversation);
        if (! ($chat instanceof ChatConversation)) {
            return response()->json([
                'success' => false,
                'message' => 'Conversation not found.',
            ], 404);
        }

        $messages = $chat->messages()
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values()
            ->map(fn ($message) => [
                'role' => $message->role,
                'content' => $message->content,
                'created_at' => $message->created_at?->toISOString(),
            ]);

        return response()->json([
            'id' => $chat->getKey(),
            'title' => $chat->getAttribute('title'),
            'messages' => $messages,
        ]);
    }

    public function send(Request $request, OllamaService $ollama): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'conversation_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $conversation = null;
        if (isset($validated['conversation_id'])) {
            $foundConversation = $this->ownedConversations($request)
                ->find((int) $validated['conversation_id']);
            if (! ($foundConversation instanceof ChatConversation)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Conversation not found.',
                ], 404);
            }
            $conversation = $foundConversation;
        }

        $history = [];
        if ($conversation) {
            $history = $conversation->messages()
                ->latest('id')
                ->limit(20)
                ->get()
                ->reverse()
                ->map(fn ($message) => [
                    'role' => $message->role,
                    'content' => $message->content,
                ])
                ->all();
        }

        $catalogListings = UserSkillListing::query()
            ->active()
            ->whereIn('listing_type', [UserSkillListing::TYPE_OFFER, UserSkillListing::TYPE_REQUEST])
            ->whereHas('user', fn (Builder $query) => $query->where('is_active', true))
            ->with(['skill:id,category_id,name,description', 'skill.category:id,name'])
            ->select([
                'id',
                'skill_id',
                'title',
                'description',
                'listing_type',
                'proficiency_level',
                'day_of_week',
                'start_time',
                'end_time',
                'timezone',
            ])
            ->lazyById(100, 'user_skill_listings.id');
        $catalog = [];
        /** @var UserSkillListing $listing */
        foreach ($catalogListings as $listing) {
            $catalog[] = [
                'name' => $listing->title,
                'description' => $listing->description,
                'type' => $listing->listing_type,
                'skill' => [
                    'name' => $listing->skill->name,
                    'description' => $listing->skill->description,
                    'category' => $listing->skill->category?->name,
                ],
                'proficiency_level' => $listing->proficiency_level,
                'schedule' => [
                    'day' => $listing->dayName(),
                    'start_time' => substr($listing->start_time, 0, 5),
                    'end_time' => substr($listing->end_time, 0, 5),
                    'timezone' => $listing->timezone,
                ],
            ];
        }

        try {
            $reply = $ollama->reply($validated['message'], $history, $catalog);
        } catch (OllamaException) {
            return response()->json([
                'success' => false,
                'message' => 'The assistant could not generate a valid response. Please try again later.',
            ], 502);
        }

        $savedConversation = DB::transaction(function () use ($conversation, $request, $validated, $reply) {
            $chat = $conversation ?? ChatConversation::create([
                'user_id' => $request->user()?->getAuthIdentifier(),
                'session_key' => $request->user()
                    ? null
                    : hash('sha256', $request->session()->getId()),
                'title' => mb_substr($validated['message'], 0, 120),
            ]);

            $chat->messages()->create([
                'role' => 'user',
                'content' => $validated['message'],
            ]);
            $chat->messages()->create([
                'role' => 'assistant',
                'content' => $reply,
            ]);
            $chat->touch();

            return $chat->fresh();
        });

        return response()->json([
            'success' => true,
            'reply' => $reply,
            'conversation_id' => $savedConversation->getKey(),
            'title' => $savedConversation->getAttribute('title'),
        ]);
    }

    private function ownedConversations(Request $request): Builder
    {
        if ($request->user()) {
            return ChatConversation::query()
                ->where('user_id', $request->user()->getAuthIdentifier())
                ->whereNull('session_key');
        }

        return ChatConversation::query()
            ->whereNull('user_id')
            ->where('session_key', hash('sha256', $request->session()->getId()));
    }
}
