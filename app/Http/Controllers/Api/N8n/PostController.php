<?php

namespace App\Http\Controllers\Api\N8n;

use App\Http\Controllers\Controller;
use App\Events\PostStatsUpdated;
use App\Models\FbPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    /**
     * N8N sends updated stats for multiple posts.
     */
    public function updateStats(Request $request): JsonResponse
    {
        $stats = $request->all();
        if (!is_array($stats)) {
            $stats = [$stats];
        }

        foreach ($stats as $stat) {
            if (empty($stat['local_post_id'])) continue;

            FbPost::where('id', $stat['local_post_id'])->update([
                'likes_count'       => $stat['likes_count'] ?? 0,
                'comments_count'    => $stat['comments_count'] ?? 0,
                'shares_count'      => $stat['shares_count'] ?? 0,
                'reactions_count'   => $stat['reactions_count'] ?? 0,
                'stats_refreshed_at' => now(),
            ]);
        }

        broadcast(new PostStatsUpdated());

        return response()->json(['ok' => true]);
    }

    /**
     * N8N reports a post was successfully published.
     */
    public function markPublished(Request $request): JsonResponse
    {
        $request->validate([
            'local_post_id' => 'required|integer',
            'fb_post_id'    => 'required|string',
            'published_at'  => 'nullable|string',
        ]);

        FbPost::where('id', $request->local_post_id)->update([
            'fb_post_id'   => $request->fb_post_id,
            'status'       => 'published',
            'published_at' => $request->published_at ? \Carbon\Carbon::parse($request->published_at) : now(),
        ]);

        return response()->json(['ok' => true]);
    }

    /**
     * N8N reports result of edit/delete action.
     */
    public function actionResult(Request $request): JsonResponse
    {
        $localId = $request->input('local_post_id');
        $action  = $request->input('action');
        $success = $request->input('success', false);

        if ($localId && $success) {
            if ($action === 'delete') {
                FbPost::where('id', $localId)->update(['status' => 'deleted']);
            }
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Return active post IDs for N8N stats tracker.
     */
    public function activePostIds(): JsonResponse
    {
        $posts = FbPost::active()
            ->whereNotNull('fb_post_id')
            ->select('id as local_post_id', 'fb_post_id')
            ->get();

        return response()->json($posts);
    }
}
