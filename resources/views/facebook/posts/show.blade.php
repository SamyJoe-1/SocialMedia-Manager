<x-layout title="Post Detail">
<x-slot:actions>
    @if($post->permalink_url)<a href="{{ $post->permalink_url }}" target="_blank" class="btn btn-outline btn-sm">🔗 View on FB</a>@endif
    @if($post->direction === 'outbound' && $post->fb_post_id)
    <form method="POST" action="{{ route('facebook.posts.destroy', $post) }}" style="display:inline" onsubmit="return confirm('Delete this post?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">🗑 Delete</button></form>
    @endif
</x-slot:actions>

<div class="grid-2 mb-6">
    <div class="card">
        <div class="card-header"><h3>Post Content</h3></div>
        <div class="card-body">
            <div class="flex gap-3 mb-4">
                <span class="badge badge-{{ $post->status_badge }}">{{ $post->status }}</span>
                <span class="badge badge-info">{{ $post->post_type }}</span>
                <span class="badge {{ $post->direction==='outbound'?'badge-success':'badge-secondary' }}">{{ $post->direction }}</span>
            </div>
            <div style="font-size:15px;line-height:1.7;white-space:pre-wrap;">{{ $post->message ?? $post->story ?? 'No text content' }}</div>
            @if($post->media_urls)
            <div class="mt-4"><strong class="text-sm">Media:</strong>
                @foreach($post->media_urls as $url)<div class="text-xs text-muted">{{ $url }}</div>@endforeach
            </div>@endif
            @if($post->link_url)<div class="mt-4"><strong class="text-sm">Link:</strong> <a href="{{ $post->link_url }}" target="_blank">{{ $post->link_url }}</a></div>@endif
            @if($post->direction === 'outbound' && $post->fb_post_id)
            <form method="POST" action="{{ route('facebook.posts.update', $post) }}" class="mt-4">@csrf
                <div class="form-group"><label class="form-label">Edit Message</label><textarea name="message" class="form-control">{{ $post->message }}</textarea></div>
                <button class="btn btn-primary btn-sm">Save Edit</button>
            </form>@endif
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3>Stats</h3></div>
        <div class="card-body">
            <div class="stats-grid" style="grid-template-columns:1fr 1fr;">
                <div class="stat-card"><div class="stat-label">Likes</div><div class="stat-value stat-accent">{{ $post->likes_count }}</div></div>
                <div class="stat-card"><div class="stat-label">Comments</div><div class="stat-value stat-success">{{ $post->comments_count }}</div></div>
                <div class="stat-card"><div class="stat-label">Shares</div><div class="stat-value stat-warning">{{ $post->shares_count }}</div></div>
                <div class="stat-card"><div class="stat-label">Reactions</div><div class="stat-value stat-danger">{{ $post->reactions_count }}</div></div>
            </div>
            <div class="text-xs text-muted">Last refreshed: {{ $post->stats_refreshed_at?->diffForHumans() ?? 'Never' }}</div>
            <div class="text-xs text-muted">Published: {{ $post->published_at?->format('M d Y, H:i') ?? '—' }}</div>
            @if($post->fb_from_name)<div class="text-xs text-muted">From: {{ $post->fb_from_name }}</div>@endif
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3>Comments ({{ $post->comments->count() }})</h3></div>
    <div class="card-body">
        @forelse($post->comments as $comment)
        <div style="padding:14px 0;border-bottom:1px solid var(--border);{{ $comment->client?->is_blocked ? 'border-left:3px solid var(--danger);padding-left:12px;' : '' }}">
            <div class="flex justify-between items-center mb-2">
                <div class="flex gap-2 items-center">
                    <strong>{{ $comment->fb_from_name }}</strong>
                    @if($comment->is_replied)<span class="badge badge-success">replied</span>@endif
                    @if($comment->client)<a href="{{ route('clients.show', $comment->client) }}" class="text-xs">👤 Profile</a>@endif
                </div>
                <span class="text-xs text-muted">{{ $comment->created_at?->diffForHumans() }}</span>
            </div>
            <p class="text-sm" style="margin-bottom:10px">{{ $comment->message }}</p>
            <div class="flex gap-2">
                <form method="POST" action="{{ route('facebook.comments.reply', $comment) }}" class="flex gap-2" style="flex:1">@csrf
                    <input type="text" name="message" class="form-control" placeholder="Reply..." style="padding:6px 10px;font-size:13px">
                    <button class="btn btn-primary btn-xs">Reply</button>
                </form>
                <div class="flex gap-2">
                    @foreach(['LIKE'=>'👍','LOVE'=>'❤️','HAHA'=>'😂','WOW'=>'😮','SAD'=>'😢','ANGRY'=>'😡'] as $type => $emoji)
                    <form method="POST" action="{{ route('facebook.comments.react', $comment) }}" style="display:inline">@csrf<input type="hidden" name="reaction_type" value="{{ $type }}"><button class="reaction-btn" title="{{ $type }}">{{ $emoji }}</button></form>
                    @endforeach
                </div>
            </div>
            @if($comment->replies->count())
            <div style="margin-left:24px;margin-top:10px;border-left:2px solid var(--border);padding-left:12px">
                @foreach($comment->replies as $reply)
                <div style="padding:8px 0"><strong class="text-sm">{{ $reply->fb_from_name }}</strong> <span class="text-xs text-muted">{{ $reply->created_at?->diffForHumans() }}</span><p class="text-sm">{{ $reply->message }}</p></div>
                @endforeach
            </div>@endif
        </div>
        @empty
        <div class="empty-state"><div class="empty-state-icon">💬</div><div class="empty-state-text">No comments</div></div>
        @endforelse
    </div>
</div>
</x-layout>
