<?php

namespace App\Http\Controllers\Api\N8n;

use App\Http\Controllers\Controller;
use App\Events\NewPostReceived;
use App\Events\NewCommentReceived;
use App\Events\NewMentionReceived;
use App\Models\FbPost;
use App\Models\FbComment;
use App\Models\FbReaction;
use App\Models\FbMention;
use App\Services\ClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __construct(private ClientService $clientService) {}

    /**
     * Receive a new post event from N8N.
     */
    public function post(Request $request): JsonResponse
    {
        $data = $request->validate([
            'post_id'       => 'nullable|string',
            'page_id'       => 'nullable|string',
            'message'       => 'nullable|string',
            'story'         => 'nullable|string',
            'created_time'  => 'nullable|string',
            'permalink_url' => 'nullable|string',
            'from'          => 'nullable|array',
            'attachments'   => 'nullable',
            'item'          => 'nullable|string',
            'verb'          => 'nullable|string',
        ]);

        $fbPostId = $data['post_id'] ?? $request->input('post_id');
        $pageId   = $data['page_id'] ?? $request->input('sender_id', '');

        if (!$fbPostId) {
            return response()->json(['ok' => true, 'skipped' => 'no post_id']);
        }

        $from   = $data['from'] ?? [];
        $source = ($from['id'] ?? '') === $pageId ? 'page' : 'visitor';

        $post = FbPost::updateOrCreate(
            ['fb_post_id' => $fbPostId],
            [
                'page_id'       => $pageId,
                'source'        => $source,
                'direction'     => 'inbound',
                'message'       => $data['message'] ?? null,
                'story'         => $data['story'] ?? null,
                'permalink_url' => $data['permalink_url'] ?? null,
                'status'        => 'published',
                'published_at'  => isset($data['created_time']) ? \Carbon\Carbon::parse($data['created_time']) : now(),
                'fb_from_id'    => $from['id'] ?? null,
                'fb_from_name'  => $from['name'] ?? null,
            ]
        );

        if (!empty($from['id'])) {
            $this->clientService->upsertFromFbUser($from);
        }

        broadcast(new NewPostReceived($post));

        return response()->json(['ok' => true]);
    }

    /**
     * Receive a new comment event from N8N.
     */
    public function comment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'comment_id'        => 'nullable|string',
            'post_id'           => 'nullable|string',
            'parent_id'         => 'nullable|string',
            'message'           => 'nullable|string',
            'from'              => 'nullable|array',
            'created_time'      => 'nullable|string',
        ]);

        $fbCommentId = $data['comment_id'] ?? $request->input('comment_id');
        $fbPostId    = $data['post_id'] ?? $request->input('post_id');
        $from        = $data['from'] ?? [];
        $message     = $data['message'] ?? '';

        if (!$fbCommentId) {
            return response()->json(['ok' => true, 'skipped' => 'no comment_id']);
        }

        $localPost = FbPost::where('fb_post_id', $fbPostId)->first();

        $comment = FbComment::updateOrCreate(
            ['fb_comment_id' => $fbCommentId],
            [
                'fb_post_id'        => $fbPostId ?? '',
                'local_post_id'     => $localPost?->id,
                'parent_comment_id' => $data['parent_id'] ?? null,
                'message'           => $message,
                'fb_from_id'        => $from['id'] ?? '',
                'fb_from_name'      => $from['name'] ?? 'Unknown',
                'fb_from_picture'   => $from['picture'] ?? null,
                'created_at'        => isset($data['created_time']) ? \Carbon\Carbon::parse($data['created_time']) : now(),
            ]
        );

        if (!empty($from['id'])) {
            $client = $this->clientService->upsertFromFbUser($from);
            $comment->update(['client_id' => $client->id]);
            $client->addInteraction('comment', 'fb_comment', $comment->id, $message, $fbPostId);
        }

        broadcast(new NewCommentReceived($comment));

        return response()->json(['ok' => true]);
    }

    /**
     * Receive a reaction event from N8N.
     */
    public function reaction(Request $request): JsonResponse
    {
        $data = $request->all();
        $fbPostId = $data['post_id'] ?? '';
        $from     = $data['from'] ?? [];
        $type     = strtoupper($data['reaction_type'] ?? 'LIKE');

        if (!$fbPostId || empty($from['id'])) {
            return response()->json(['ok' => true, 'skipped' => true]);
        }

        $localPost = FbPost::where('fb_post_id', $fbPostId)->first();

        $validTypes = ['LIKE', 'LOVE', 'HAHA', 'WOW', 'SAD', 'ANGRY'];
        if (!in_array($type, $validTypes)) {
            $type = 'LIKE';
        }

        FbReaction::updateOrCreate(
            ['fb_post_id' => $fbPostId, 'fb_from_id' => $from['id']],
            [
                'local_post_id' => $localPost?->id,
                'reaction_type' => $type,
                'fb_from_name'  => $from['name'] ?? 'Unknown',
            ]
        );

        return response()->json(['ok' => true]);
    }

    /**
     * Receive a single mention event from N8N webhook.
     */
    public function mention(Request $request): JsonResponse
    {
        $data = $request->all();
        $fbMentionId = $data['fb_mention_id'] ?? $data['post_id'] ?? null;
        $from        = $data['from'] ?? [];
        $message     = $data['message'] ?? null;

        if (!$fbMentionId) {
            return response()->json(['ok' => true, 'skipped' => true]);
        }

        $mention = FbMention::updateOrCreate(
            ['fb_mention_id' => $fbMentionId],
            [
                'mention_type'    => $data['mention_type'] ?? 'post',
                'message'         => $message,
                'permalink_url'   => $data['permalink_url'] ?? null,
                'fb_from_id'      => $from['id'] ?? '',
                'fb_from_name'    => $from['name'] ?? 'Unknown',
                'fb_from_picture' => $from['picture'] ?? null,
            ]
        );

        if (!empty($from['id'])) {
            $client = $this->clientService->upsertFromFbUser($from);
            $mention->update(['client_id' => $client->id]);
            $client->addInteraction('mention', 'fb_mention', $mention->id, $message, null);
        }

        broadcast(new NewMentionReceived($mention));

        return response()->json(['ok' => true]);
    }

    /**
     * Receive batch mentions from N8N scheduled tracker.
     */
    public function mentions(Request $request): JsonResponse
    {
        $items = $request->all();
        if (!is_array($items)) {
            $items = [$items];
        }

        foreach ($items as $item) {
            $fbMentionId = $item['fb_mention_id'] ?? null;
            if (!$fbMentionId) continue;

            $from = $item['from'] ?? [];

            FbMention::updateOrCreate(
                ['fb_mention_id' => $fbMentionId],
                [
                    'mention_type'    => $item['mention_type'] ?? 'post',
                    'message'         => $item['message'] ?? null,
                    'permalink_url'   => $item['permalink_url'] ?? null,
                    'fb_from_id'      => $from['id'] ?? '',
                    'fb_from_name'    => $from['name'] ?? 'Unknown',
                    'fb_from_picture' => $from['picture'] ?? null,
                ]
            );
        }

        return response()->json(['ok' => true]);
    }
}
