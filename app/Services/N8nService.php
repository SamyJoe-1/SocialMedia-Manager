<?php

namespace App\Services;

use App\Models\FbPost;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class N8nService
{
    /**
     * Trigger N8N to publish a post to Facebook.
     */
    public function triggerPublishPost(FbPost $post, int $actionLogId): void
    {
        $this->call(config('n8n.webhooks.publish_post'), [
            'local_post_id'  => $post->id,
            'message'        => $post->message,
            'post_type'      => $post->post_type,
            'media_urls'     => $post->media_urls ?? [],
            'link_url'       => $post->link_url,
            'scheduled_time' => $post->scheduled_at?->toIso8601String(),
            'action_id'      => $actionLogId,
        ]);
    }

    /**
     * Trigger N8N to edit a post on Facebook.
     */
    public function triggerEditPost(string $fbPostId, int $localId, string $newMessage, int $actionLogId): void
    {
        $this->call(config('n8n.webhooks.edit_post'), [
            'action'        => 'edit',
            'fb_post_id'    => $fbPostId,
            'local_post_id' => $localId,
            'new_message'   => $newMessage,
            'action_id'     => $actionLogId,
        ]);
    }

    /**
     * Trigger N8N to delete a post on Facebook.
     */
    public function triggerDeletePost(string $fbPostId, int $localId, int $actionLogId): void
    {
        $this->call(config('n8n.webhooks.edit_post'), [
            'action'        => 'delete',
            'fb_post_id'    => $fbPostId,
            'local_post_id' => $localId,
            'action_id'     => $actionLogId,
        ]);
    }

    /**
     * Trigger N8N to reply to a single comment.
     */
    public function triggerReplyComment(string $commentId, string $message, int $actionLogId): void
    {
        $this->call(config('n8n.webhooks.reply_comment'), [
            'action'     => 'reply',
            'comment_id' => $commentId,
            'message'    => $message,
            'action_id'  => $actionLogId,
        ]);
    }

    /**
     * Trigger N8N to reply to multiple comments.
     */
    public function triggerBulkReply(array $commentIds, string $message, int $actionLogId): void
    {
        $this->call(config('n8n.webhooks.reply_comment'), [
            'action'       => 'bulk_reply',
            'bulk_targets' => $commentIds,
            'message'      => $message,
            'action_id'    => $actionLogId,
        ]);
    }

    /**
     * Trigger N8N to react to a comment.
     */
    public function triggerReactComment(string $commentId, string $reactionType, int $actionLogId): void
    {
        $this->call(config('n8n.webhooks.reply_comment'), [
            'action'        => 'react',
            'comment_id'    => $commentId,
            'reaction_type' => $reactionType,
            'action_id'     => $actionLogId,
        ]);
    }

    /**
     * Trigger N8N to delete a comment.
     */
    public function triggerDeleteComment(string $commentId, int $actionLogId): void
    {
        $this->call(config('n8n.webhooks.reply_comment'), [
            'action'     => 'delete_comment',
            'comment_id' => $commentId,
            'action_id'  => $actionLogId,
        ]);
    }

    /**
     * Trigger manual stats refresh.
     */
    public function triggerManualStats(): void
    {
        $this->call(config('n8n.webhooks.manual_stats'), []);
    }

    /**
     * Trigger manual mentions refresh.
     */
    public function triggerManualMentions(): void
    {
        $this->call(config('n8n.webhooks.manual_mentions'), []);
    }

    /**
     * Make the HTTP call to N8N. Never throw — log failures instead.
     */
    private function call(string $url, array $body): void
    {
        try {
            Http::withHeaders([
                'X-Webhook-Secret' => config('n8n.secret'),
                'Content-Type'     => 'application/json',
            ])->timeout(10)->post($url, $body);
        } catch (\Throwable $e) {
            Log::error('N8N call failed', [
                'url'   => $url,
                'error' => $e->getMessage(),
                'body'  => $body,
            ]);
        }
    }
}
