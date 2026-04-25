<?php

namespace App\Http\Controllers\Facebook;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facebook\PublishPostRequest;
use App\Models\FbPost;
use App\Models\ActionLog;
use App\Services\N8nService;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function __construct(private N8nService $n8nService) {}

    /**
     * List all posts.
     */
    public function index(Request $request)
    {
        $posts = FbPost::query()
            ->when($request->direction, fn($q, $v) => $q->where('direction', $v))
            ->when($request->status, fn($q, $v) => $q->where('status', $v))
            ->when($request->search, fn($q, $v) => $q->where('message', 'LIKE', "%{$v}%"))
            ->latest()
            ->paginate(20);

        return view('facebook.posts.index', compact('posts'));
    }

    /**
     * Show the post composer form.
     */
    public function create()
    {
        return view('facebook.posts.composer');
    }

    /**
     * Publish a new post via N8N.
     */
    public function store(PublishPostRequest $request)
    {
        $validated = $request->validated();

        $status = !empty($validated['scheduled_at']) ? 'scheduled' : 'queued';

        $post = FbPost::create([
            'page_id'      => 'pending',
            'source'       => 'page',
            'direction'    => 'outbound',
            'message'      => $validated['message'] ?? '',
            'post_type'    => $validated['post_type'],
            'media_urls'   => $validated['media_urls'] ?? null,
            'link_url'     => $validated['link_url'] ?? null,
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'status'       => $status,
        ]);

        $log = ActionLog::record('publish_post', 'facebook', $validated, 'fb_post', $post->id);
        $this->n8nService->triggerPublishPost($post, $log->id);

        return redirect()->route('facebook.posts.index')->with('success', 'Post queued for publishing!');
    }

    /**
     * Show a single post with its comments.
     */
    public function show(FbPost $post)
    {
        $post->load(['comments' => function ($q) {
            $q->topLevel()->with(['replies', 'client'])->latest();
        }]);

        return view('facebook.posts.show', compact('post'));
    }

    /**
     * Edit a post (message text only — FB API limitation).
     */
    public function update(Request $request, FbPost $post)
    {
        abort_if($post->direction !== 'outbound', 403, 'Cannot edit inbound posts.');
        abort_if(!$post->fb_post_id, 403, 'Post not yet published to Facebook.');

        $request->validate(['message' => 'required|string|max:63206']);

        $log = ActionLog::record('edit_post', 'facebook', [
            'fb_post_id'  => $post->fb_post_id,
            'new_message' => $request->message,
        ], 'fb_post', $post->id);

        $this->n8nService->triggerEditPost($post->fb_post_id, $post->id, $request->message, $log->id);

        $post->update(['message' => $request->message]);

        return redirect()->route('facebook.posts.show', $post)->with('success', 'Post edit sent to Facebook.');
    }

    /**
     * Delete a post.
     */
    public function destroy(FbPost $post)
    {
        abort_if($post->source === 'visitor', 403, 'Cannot delete visitor posts via API.');
        abort_if(!$post->fb_post_id, 403, 'Post not yet published to Facebook.');

        $log = ActionLog::record('delete_post', 'facebook', [
            'fb_post_id' => $post->fb_post_id,
        ], 'fb_post', $post->id);

        $this->n8nService->triggerDeletePost($post->fb_post_id, $post->id, $log->id);

        $post->update(['status' => 'deleted']);

        return redirect()->route('facebook.posts.index')->with('success', 'Post deletion sent to Facebook.');
    }

    /**
     * Trigger manual stats refresh via N8N.
     */
    public function refreshStats()
    {
        $this->n8nService->triggerManualStats();
        return back()->with('success', 'Stats refresh triggered!');
    }
}
