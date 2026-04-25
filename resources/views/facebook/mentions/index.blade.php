<x-layout title="Mentions">
<x-slot:actions>
    <a href="{{ route('facebook.mentions.index', ['unread_only' => request('unread_only') ? '' : '1']) }}" class="btn btn-outline btn-sm">
        {{ request('unread_only') ? '📋 Show All' : '🔔 Unread Only' }}
    </a>
</x-slot:actions>
<div class="card">
    <div class="table-wrapper">
        <table>
            <thead><tr><th>From</th><th>Type</th><th>Content</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($mentions as $m)
                <tr>
                    <td><strong>{{ $m->fb_from_name }}</strong>@if($m->client)<br><a href="{{ route('clients.show', $m->client) }}" class="text-xs">View client</a>@endif</td>
                    <td><span class="badge badge-info">{{ $m->mention_type }}</span></td>
                    <td class="truncate">{{ Str::limit($m->message, 60) }}</td>
                    <td>@if($m->is_read)<span class="badge badge-secondary">read</span>@else<span class="badge badge-warning">unread</span>@endif</td>
                    <td class="text-xs text-muted">{{ $m->created_at?->diffForHumans() }}</td>
                    <td>
                        <div class="flex gap-2">
                            @if($m->permalink_url)<a href="{{ $m->permalink_url }}" target="_blank" class="btn btn-outline btn-xs">🔗</a>@endif
                            @if(!$m->is_read)<form method="POST" action="{{ route('facebook.mentions.read', $m) }}">@csrf<button class="btn btn-success btn-xs">✓ Read</button></form>@endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6"><div class="empty-state"><div class="empty-state-icon">🔔</div><div class="empty-state-text">No mentions</div></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="pagination">{{ $mentions->withQueryString()->links() }}</div>
</x-layout>
