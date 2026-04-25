<x-layout title="Clients">
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="flex gap-3 items-center">
            <input type="text" name="search" class="form-control" placeholder="Search by name..." value="{{ request('search') }}" style="max-width:240px">
            <select name="platform" class="form-control" style="max-width:160px" onchange="this.form.submit()">
                <option value="">All Platforms</option>
                @foreach(['facebook','instagram','twitter','email'] as $p)
                <option value="{{ $p }}" {{ request('platform')===$p?'selected':'' }}>{{ ucfirst($p) }}</option>
                @endforeach
            </select>
            <label class="flex items-center gap-2 text-sm" style="cursor:pointer">
                <input type="checkbox" name="blocked" value="1" {{ request('blocked')?'checked':'' }} onchange="this.form.submit()" style="accent-color:var(--accent)">
                Blocked only
            </label>
            <button class="btn btn-outline btn-sm">Search</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Name</th><th>Platform</th><th>Interactions</th><th>First Seen</th><th>Last Active</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($clients as $c)
                <tr class="{{ $c->is_blocked ? 'client-blocked' : '' }}">
                    <td><a href="{{ route('clients.show', $c) }}"><strong>{{ $c->name }}</strong></a>
                        @if($c->tags)@foreach($c->tags as $tag)<span class="badge badge-info" style="margin-left:4px;font-size:10px">{{ $tag }}</span>@endforeach @endif
                    </td>
                    <td><span class="badge badge-secondary">{{ $c->platform }}</span></td>
                    <td class="stat-accent" style="font-weight:600">{{ $c->total_interactions }}</td>
                    <td class="text-xs text-muted">{{ $c->first_seen_at?->format('M d, Y') ?? '—' }}</td>
                    <td class="text-xs text-muted">{{ $c->last_interaction_at?->diffForHumans() ?? '—' }}</td>
                    <td>@if($c->is_blocked)<span class="badge badge-danger">blocked</span>@else<span class="badge badge-success">active</span>@endif</td>
                </tr>
                @empty
                <tr><td colspan="6"><div class="empty-state"><div class="empty-state-icon">👥</div><div class="empty-state-text">No clients yet</div></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="pagination">{{ $clients->withQueryString()->links() }}</div>
</x-layout>
