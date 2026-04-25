<x-layout title="Facebook Posts">
<x-slot:actions>
    <form method="POST" action="{{ route('facebook.posts.refresh-stats') }}" style="display:inline">@csrf<button class="btn btn-outline btn-sm">🔄 Refresh Stats</button></form>
    <a href="{{ route('facebook.posts.create') }}" class="btn btn-primary btn-sm">✏️ New Post</a>
</x-slot:actions>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="flex gap-3 items-center">
            <select name="direction" class="form-control" style="max-width:160px" onchange="this.form.submit()">
                <option value="">All Directions</option>
                <option value="inbound" {{ request('direction')==='inbound'?'selected':'' }}>Inbound</option>
                <option value="outbound" {{ request('direction')==='outbound'?'selected':'' }}>Outbound</option>
            </select>
            <select name="status" class="form-control" style="max-width:160px" onchange="this.form.submit()">
                <option value="">All Status</option>
                @foreach(['published','draft','queued','scheduled','failed','deleted'] as $s)
                <option value="{{ $s }}" {{ request('status')===$s?'selected':'' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <input type="text" name="search" class="form-control" placeholder="Search posts..." value="{{ request('search') }}" style="max-width:260px">
            <button class="btn btn-outline btn-sm">Search</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Content</th><th>Type</th><th>Direction</th><th>Status</th>
                    <th>👍</th><th>💬</th><th>🔄</th><th>Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($posts as $post)
                <tr>
                    <td><a href="{{ route('facebook.posts.show', $post) }}" class="truncate" style="display:block">{{ Str::limit($post->message ?? $post->story ?? '—', 50) }}</a></td>
                    <td><span class="badge badge-info">{{ $post->post_type }}</span></td>
                    <td><span class="badge {{ $post->direction==='outbound'?'badge-success':'badge-secondary' }}">{{ $post->direction }}</span></td>
                    <td><span class="badge badge-{{ $post->status_badge }}">{{ $post->status }}</span></td>
                    <td>{{ $post->likes_count }}</td>
                    <td>{{ $post->comments_count }}</td>
                    <td>{{ $post->shares_count }}</td>
                    <td class="text-xs text-muted">{{ $post->created_at?->format('M d, H:i') }}</td>
                </tr>
                @empty
                <tr><td colspan="8"><div class="empty-state"><div class="empty-state-icon">📝</div><div class="empty-state-text">No posts found</div></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="pagination">{{ $posts->withQueryString()->links() }}</div>
</x-layout>
