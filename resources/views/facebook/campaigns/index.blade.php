<x-layout title="Ad Campaigns">
<div class="card">
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Campaign</th><th>Status</th><th>Objective</th><th>Budget</th><th>Spend</th><th>Impressions</th><th>Clicks</th><th>CTR</th><th>Synced</th></tr></thead>
            <tbody>
                @forelse($campaigns as $c)
                <tr>
                    <td><a href="{{ route('facebook.campaigns.show', $c) }}">{{ $c->name }}</a></td>
                    <td><span class="badge {{ $c->status==='ACTIVE'?'badge-success':($c->status==='PAUSED'?'badge-warning':'badge-secondary') }}">{{ $c->status }}</span></td>
                    <td class="text-sm">{{ $c->objective ?? '—' }}</td>
                    <td>${{ number_format($c->daily_budget ?? 0, 2) }}/day</td>
                    <td>${{ number_format($c->latestInsight?->spend ?? 0, 2) }}</td>
                    <td>{{ number_format($c->latestInsight?->impressions ?? 0) }}</td>
                    <td>{{ number_format($c->latestInsight?->clicks ?? 0) }}</td>
                    <td>{{ $c->latestInsight?->ctr ? number_format($c->latestInsight->ctr, 2).'%' : '—' }}</td>
                    <td class="text-xs text-muted">{{ $c->last_synced_at?->diffForHumans() ?? 'Never' }}</td>
                </tr>
                @empty
                <tr><td colspan="9"><div class="empty-state"><div class="empty-state-icon">📈</div><div class="empty-state-text">No campaigns</div></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="pagination">{{ $campaigns->links() }}</div>
</x-layout>
