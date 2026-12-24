<?php

namespace App\Http\Controllers;

use App\Models\VibotConversation;
use App\Services\AiQuotaService;
use App\Services\VitaAgentException;
use App\Services\VitaAgentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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

    public function send(Request $request, VitaAgentService $agent, AiQuotaService $quota): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:8000', 'required_without:attachments'],
            'conversation_id' => ['nullable', 'integer'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf,txt,csv,ics'],
        ]);
        $user = $request->user();
        if ($request->hasFile('attachments') && ! $user->canUseVisionUpload()) {
            return response()->json([
                'success' => false,
                'feature_locked' => true,
                'upgrade_url' => route('plans.index'),
                'message' => 'Fitur analisis foto jadwal tersedia di paket Pro & Ultra. Upgrade sekarang untuk mengaktifkannya.',
            ], 403);
        }
        if (! $quota->canUseVibot($user)) {
            $paused = $quota->isAiPaused();

            return response()->json([
                'success' => false,
                'quota_exceeded' => ! $paused,
                'ai_paused' => $paused,
                'message' => $paused
                    ? $quota->pausedMessage()
                    : 'Kuota kredit AI bulan ini sudah habis. Kamu tetap bisa menambah jadwal manual di Aktivitas Harian atau Olahraga, atau upgrade paket untuk kapasitas hingga 10× lipat.',
            ], $paused ? 503 : 429);
        }
        $message = trim((string) ($validated['message'] ?? ''));
        $attachments = [];
        foreach ($request->file('attachments', []) as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            $storedPath = Storage::disk('public')->putFile('vibot-attachments', $file);
            $attachments[] = [
                'name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType() ?: 'application/octet-stream',
                'extension' => $ext,
                'size' => (int) $file->getSize(),
                'storage_path' => $storedPath,
                'url' => Storage::disk('public')->url($storedPath),
                'is_image' => in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true),
            ];
        }

        $titleSource = $message !== '' ? $message : ($attachments[0]['name'] ?? 'Lampiran ViBOT');
        $conversation = isset($validated['conversation_id'])
            ? $user->vibotConversations()->findOrFail($validated['conversation_id'])
            : $user->vibotConversations()->create([
                'title' => Str::limit($titleSource, 40, ''),
            ]);
        $history = $conversation->messages()
            ->latest('id')
            ->limit(6)
            ->get()
            ->reverse()
            ->map(fn ($storedMessage): array => [
                'role' => $storedMessage->role,
                'content' => $storedMessage->content !== '' ? $storedMessage->content : '[Mengirim lampiran]',
            ])
            ->values()
            ->all();
        $userMessage = $conversation->messages()->create([
            'role' => 'user',
            'content' => $message,
            'attachments' => $attachments !== [] ? $attachments : null,
        ]);

        try {
            $result = $agent->interact(
                $user,
                $message,
                'chat',
                $history,
                'chat_page',
                $attachments,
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

        $tokensUsed = array_key_exists('tokens_used', $result)
            ? (int) $result['tokens_used']
            : $quota->estimateTokens($message, (string) $result['response']);
        $apiTokensUsed = array_key_exists('api_tokens_used', $result)
            ? (int) $result['api_tokens_used']
            : $tokensUsed;
        $quota->recordVibotTokens($user, $tokensUsed, $apiTokensUsed);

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
            'user_attachments' => $attachments,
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
