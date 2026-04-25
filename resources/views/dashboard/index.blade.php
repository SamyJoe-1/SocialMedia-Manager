<x-layout title="Dashboard">
<div class="stats-grid">
    <div class="stat-card"><div class="stat-label">Total Posts</div><div class="stat-value stat-accent">{{ $stats['total_posts'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Published</div><div class="stat-value stat-success">{{ $stats['published_posts'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Comments</div><div class="stat-value stat-accent">{{ $stats['total_comments'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Unreplied</div><div class="stat-value stat-warning">{{ $stats['unreplied'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Unread Mentions</div><div class="stat-value stat-danger">{{ $stats['unread_mentions'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Clients</div><div class="stat-value stat-accent">{{ $stats['total_clients'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Pending Actions</div><div class="stat-value stat-warning">{{ $stats['pending_actions'] }}</div></div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h3>Recent Posts</h3></div>
        <div class="card-body">
            @forelse($recentPosts as $post)
            <div style="padding:10px 0;border-bottom:1px solid var(--border);">
                <div class="flex justify-between items-center">
                    <a href="{{ route('facebook.posts.show', $post) }}" class="truncate">{{ Str::limit($post->message ?? $post->story ?? 'No text', 60) }}</a>
                    <span class="badge badge-{{ $post->status_badge }}">{{ $post->status }}</span>
                </div>
                <div class="text-xs text-muted mt-4">{{ $post->created_at?->diffForHumans() }} · 👍 {{ $post->likes_count }} · 💬 {{ $post->comments_count }}</div>
            </div>
            @empty
            <div class="empty-state"><div class="empty-state-text">No posts yet</div></div>
            @endforelse
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>Recent Comments</h3></div>
        <div class="card-body">
            @forelse($recentComments as $comment)
            <div style="padding:10px 0;border-bottom:1px solid var(--border);">
                <div class="flex gap-2 items-center mb-2">
                    <strong class="text-sm">{{ $comment->fb_from_name }}</strong>
                    @if($comment->is_replied)<span class="badge badge-success">replied</span>@endif
                    @if($comment->client?->is_blocked)<span class="badge badge-danger">blocked</span>@endif
                </div>
                <div class="text-sm text-muted truncate">{{ Str::limit($comment->message, 80) }}</div>
                <div class="text-xs text-muted mt-4">{{ $comment->created_at?->diffForHumans() }}</div>
            </div>
            @empty
            <div class="empty-state"><div class="empty-state-text">No comments yet</div></div>
            @endforelse
        </div>
    </div>
</div>
</x-layout>
