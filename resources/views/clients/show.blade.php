<x-layout title="Client: {{ $client->name }}">
<x-slot:actions><a href="{{ route('clients.index') }}" class="btn btn-outline btn-sm">← Back</a></x-slot:actions>

<div class="grid-2 mb-6">
    <div class="card">
        <div class="card-header"><h3>Profile</h3></div>
        <div class="card-body">
            <div class="flex gap-3 items-center mb-4">
                @if($client->profile_picture)<img src="{{ $client->profile_picture }}" style="width:48px;height:48px;border-radius:50%;object-fit:cover">@else<div style="width:48px;height:48px;border-radius:50%;background:var(--accent-bg);display:flex;align-items:center;justify-content:center;font-size:20px">👤</div>@endif
                <div>
                    <h3>{{ $client->name }}</h3>
                    <div class="text-xs text-muted">{{ $client->platform }} · {{ $client->fb_user_id ?? 'No FB ID' }}</div>
                </div>
            </div>
            <div class="stats-grid" style="grid-template-columns:1fr 1fr 1fr;">
                <div class="stat-card"><div class="stat-label">Interactions</div><div class="stat-value stat-accent">{{ $client->total_interactions }}</div></div>
                <div class="stat-card"><div class="stat-label">First Seen</div><div class="stat-value" style="font-size:14px">{{ $client->first_seen_at?->format('M d, Y') ?? '—' }}</div></div>
                <div class="stat-card"><div class="stat-label">Last Active</div><div class="stat-value" style="font-size:14px">{{ $client->last_interaction_at?->diffForHumans() ?? '—' }}</div></div>
            </div>
            <div class="flex gap-2 mt-4">
                <form method="POST" action="{{ route('clients.block', $client) }}">@csrf
                    <button class="btn {{ $client->is_blocked ? 'btn-success' : 'btn-danger' }} btn-sm">{{ $client->is_blocked ? '✅ Unblock' : '🚫 Block' }}</button>
                </form>
            </div>
        </div>
    </div>

    <div>
        <div class="card mb-4">
            <div class="card-header"><h3>Notes</h3></div>
            <div class="card-body">
                <form method="POST" action="{{ route('clients.notes', $client) }}">@csrf
                    <textarea name="notes" class="form-control" rows="3" placeholder="Private notes...">{{ $client->notes }}</textarea>
                    <button class="btn btn-primary btn-sm mt-4">Save Notes</button>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3>Tags</h3></div>
            <div class="card-body">
                <form method="POST" action="{{ route('clients.tags', $client) }}">@csrf
                    <input type="text" name="tags_raw" class="form-control" placeholder="vip, regular, hot-lead" value="{{ $client->tags ? implode(', ', $client->tags) : '' }}">
                    <div class="text-xs text-muted" style="margin-top:4px">Comma-separated tags</div>
                    <button class="btn btn-primary btn-sm mt-4" onclick="
                        const raw=this.form.querySelector('[name=tags_raw]').value;
                        raw.split(',').map(t=>t.trim()).filter(Boolean).forEach(t=>{const i=document.createElement('input');i.type='hidden';i.name='tags[]';i.value=t;this.form.appendChild(i)});
                    ">Save Tags</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3>Interaction History</h3></div>
    <div class="card-body">
        @forelse($client->interactions as $i)
        <div style="padding:10px 0;border-bottom:1px solid var(--border)">
            <div class="flex justify-between items-center">
                <div class="flex gap-2 items-center">
                    <span class="badge badge-info">{{ $i->interaction_type }}</span>
                    @if($i->reference_type)<span class="text-xs text-muted">{{ $i->reference_type }} #{{ $i->reference_id }}</span>@endif
                </div>
                <span class="text-xs text-muted">{{ $i->created_at?->diffForHumans() }}</span>
            </div>
            @if($i->content)<p class="text-sm" style="margin-top:4px">{{ Str::limit($i->content, 150) }}</p>@endif
        </div>
        @empty
        <div class="empty-state"><div class="empty-state-text">No interactions recorded</div></div>
        @endforelse
    </div>
</div>
</x-layout>
