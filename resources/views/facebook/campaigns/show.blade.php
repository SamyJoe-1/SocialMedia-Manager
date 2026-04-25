<x-layout title="{{ $campaign->name }}">
<x-slot:actions><a href="{{ route('facebook.campaigns.index') }}" class="btn btn-outline btn-sm">← Back</a></x-slot:actions>

<div class="stats-grid mb-6">
    <div class="stat-card"><div class="stat-label">Status</div><div class="stat-value" style="font-size:18px"><span class="badge {{ $campaign->status==='ACTIVE'?'badge-success':'badge-warning' }}">{{ $campaign->status }}</span></div></div>
    <div class="stat-card"><div class="stat-label">Objective</div><div class="stat-value" style="font-size:16px">{{ $campaign->objective ?? '—' }}</div></div>
    <div class="stat-card"><div class="stat-label">Daily Budget</div><div class="stat-value stat-accent">${{ number_format($campaign->daily_budget ?? 0, 2) }}</div></div>
    <div class="stat-card"><div class="stat-label">Lifetime Budget</div><div class="stat-value stat-success">${{ number_format($campaign->lifetime_budget ?? 0, 2) }}</div></div>
    <div class="stat-card"><div class="stat-label">Budget Remaining</div><div class="stat-value stat-warning">${{ number_format($campaign->budget_remaining ?? 0, 2) }}</div></div>
</div>

<div class="card">
    <div class="card-header"><h3>Insight History</h3></div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Period</th><th>Impressions</th><th>Clicks</th><th>Reach</th><th>Spend</th><th>CPC</th><th>CPM</th><th>CTR</th><th>Frequency</th></tr></thead>
            <tbody>
                @forelse($campaign->insights as $i)
                <tr>
                    <td class="text-sm">{{ $i->date_start->format('M d') }} – {{ $i->date_stop->format('M d, Y') }}</td>
                    <td>{{ number_format($i->impressions) }}</td>
                    <td>{{ number_format($i->clicks) }}</td>
                    <td>{{ number_format($i->reach) }}</td>
                    <td>${{ number_format($i->spend, 2) }}</td>
                    <td>{{ $i->cpc ? '$'.number_format($i->cpc, 4) : '—' }}</td>
                    <td>{{ $i->cpm ? '$'.number_format($i->cpm, 4) : '—' }}</td>
                    <td>{{ $i->ctr ? number_format($i->ctr, 2).'%' : '—' }}</td>
                    <td>{{ $i->frequency ? number_format($i->frequency, 2) : '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="9"><div class="empty-state"><div class="empty-state-text">No insights data yet</div></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</x-layout>
