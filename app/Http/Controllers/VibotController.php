<?php

namespace App\Http\Controllers;

use App\Models\VibotConversation;
use App\Services\VitaAgentException;
use App\Services\VitaAgentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VibotController extends Controller
{
    public function index(Request $request): View
    {
        $conversationId = $request->integer('conversation');
        $startNewConversation = $request->boolean('new');
        $conversations = $request->user()->vibotConversations()
            ->with('latestMessage')
            ->orderByDesc('is_pinned')
            ->latest('updated_at')
            ->latest('id')
            ->get();
        $activeConversation = $startNewConversation
            ? null
            : ($conversationId > 0
                ? $request->user()->vibotConversations()->findOrFail($conversationId)
                : $conversations->first());

        if ($activeConversation !== null) {
            $activeConversation->load(['messages' => fn ($query) => $query->orderBy('id')]);
        }

        return view('vibot', [
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
        ]);
    }

    public function send(Request $request, VitaAgentService $agent): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:8000'],
            'conversation_id' => ['nullable', 'integer'],
        ]);
        $user = $request->user();
        $message = trim($validated['message']);
        $conversation = isset($validated['conversation_id'])
            ? $user->vibotConversations()->findOrFail($validated['conversation_id'])
            : $user->vibotConversations()->create([
                'title' => Str::limit($message, 40, ''),
            ]);
        $history = $conversation->messages()
            ->latest('id')
            ->limit(20)
            ->get()
            ->reverse()
            ->map(fn ($storedMessage): array => [
                'role' => $storedMessage->role,
                'content' => $storedMessage->content,
            ])
            ->values()
            ->all();
        $userMessage = $conversation->messages()->create([
            'role' => 'user',
            'content' => $message,
        ]);

        try {
            $result = $agent->interact(
                $user,
                $message,
                'chat',
                $history,
                'chat_page',
            );
        } catch (VitaAgentException $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'conversation_id' => $conversation->id,
                'user_message_id' => $userMessage->id,
            ], 502);
        }

        $assistantMessage = $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $result['response'],
            'tool_action_summary' => [
                'tools_called' => $result['tools_called'],
                'refresh' => $result['refresh'],
                'sport_draft_interaction' => $result['sport_draft_interaction'],
                'active_schedule_updated' => $result['active_schedule_updated'],
                'profile_updated' => $result['profile_updated'] ?? false,
            ],
        ]);
        $conversation->touch();

        return response()->json([
            'success' => true,
            'conversation_id' => $conversation->id,
            'conversation_title' => $conversation->title,
            'message' => [
                'id' => $assistantMessage->id,
                'role' => $assistantMessage->role,
                'content' => $assistantMessage->content,
                'tool_action_summary' => $assistantMessage->tool_action_summary,
                'created_at' => $assistantMessage->created_at?->toIso8601String(),
            ],
            'user_message_id' => $userMessage->id,
            'burnout_shield_prompt' => $result['burnout_shield_prompt'],
        ]);
    }

    public function destroy(Request $request, VibotConversation $conversation): JsonResponse|RedirectResponse
    {
        $owned = $request->user()->vibotConversations()->findOrFail($conversation->getKey());
        $owned->delete();
        $message = 'Riwayat percakapan ViBOT dihapus.';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->route('vibot.index')->with('status', $message);
    }

    public function rename(Request $request, VibotConversation $conversation): JsonResponse|RedirectResponse
    {
        $owned = $request->user()->vibotConversations()->findOrFail($conversation->getKey());
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
        ]);
        $owned->update(['title' => trim($validated['title'])]);

        return $this->conversationActionResponse($request, 'Nama percakapan diperbarui.');
    }

    public function togglePin(Request $request, VibotConversation $conversation): JsonResponse|RedirectResponse
    {
        $owned = $request->user()->vibotConversations()->findOrFail($conversation->getKey());
        $owned->update(['is_pinned' => ! $owned->is_pinned]);

        return $this->conversationActionResponse(
            $request,
            $owned->is_pinned ? 'Percakapan disematkan.' : 'Sematan percakapan dilepas.',
        );
    }

    private function conversationActionResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('status', $message);
    }
}
