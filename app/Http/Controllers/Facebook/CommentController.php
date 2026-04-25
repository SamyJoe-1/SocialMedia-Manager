<?php

namespace App\Http\Controllers\Facebook;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facebook\ReplyCommentRequest;
use App\Http\Requests\Facebook\BulkReplyRequest;
use App\Models\FbComment;
use App\Models\ActionLog;
use App\Services\N8nService;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function __construct(private N8nService $n8nService) {}

    /**
     * Reply to a single comment.
     */
    public function reply(ReplyCommentRequest $request, FbComment $comment)
    {
        $log = ActionLog::record('reply_comment', 'facebook', [
            'comment_id' => $comment->fb_comment_id,
            'message'    => $request->message,
        ], 'fb_comment', $comment->id);

        $this->n8nService->triggerReplyComment($comment->fb_comment_id, $request->message, $log->id);
        $comment->update(['is_replied' => true]);

        return back()->with('success', 'Reply sent!');
    }

    /**
     * Reply to multiple comments with the same message.
     */
    public function bulkReply(BulkReplyRequest $request)
    {
        $comments = FbComment::whereIn('id', $request->comment_ids)->get();
        $fbIds    = $comments->pluck('fb_comment_id')->toArray();

        $log = ActionLog::record('bulk_reply', 'facebook', [
            'comment_ids' => $fbIds,
            'message'     => $request->message,
        ], 'fb_comment', $comments->first()->id ?? 0);

        $this->n8nService->triggerBulkReply($fbIds, $request->message, $log->id);
        FbComment::whereIn('id', $request->comment_ids)->update(['is_replied' => true]);

        return back()->with('success', count($fbIds) . ' replies sent!');
    }

    /**
     * React to a comment with an emoji.
     */
    public function react(Request $request, FbComment $comment)
    {
        $request->validate([
            'reaction_type' => 'required|in:LIKE,LOVE,HAHA,WOW,SAD,ANGRY',
        ]);

        $log = ActionLog::record('react_comment', 'facebook', [
            'comment_id'    => $comment->fb_comment_id,
            'reaction_type' => $request->reaction_type,
        ], 'fb_comment', $comment->id);

        $this->n8nService->triggerReactComment($comment->fb_comment_id, $request->reaction_type, $log->id);

        return back()->with('success', 'Reaction sent!');
    }

    /**
     * Delete a comment.
     */
    public function destroy(FbComment $comment)
    {
        $log = ActionLog::record('delete_comment', 'facebook', [
            'comment_id' => $comment->fb_comment_id,
        ], 'fb_comment', $comment->id);

        $this->n8nService->triggerDeleteComment($comment->fb_comment_id, $log->id);

        return back()->with('success', 'Comment deletion sent!');
    }
}
