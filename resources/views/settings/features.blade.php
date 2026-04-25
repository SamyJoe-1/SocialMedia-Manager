<x-layout title="Feature Settings">
@foreach($features as $platform => $items)
<div class="card mb-4">
    <div class="card-header">
        <h3>{{ ucfirst($platform) }}</h3>
        <span class="badge badge-secondary">{{ $items->where('is_enabled', true)->count() }}/{{ $items->count() }} enabled</span>
    </div>
    <div class="card-body">
        @foreach($items as $feature)
        <div class="flex justify-between items-center" style="padding:12px 0;border-bottom:1px solid var(--border)">
            <div>
                <strong class="text-sm">{{ $feature->name }}</strong>
                <div class="text-xs text-muted">{{ $feature->description }}</div>
                <div class="text-xs text-muted">Key: <code>{{ $feature->key }}</code></div>
            </div>
            <form method="POST" action="{{ route('settings.features.toggle', $feature) }}">@csrf
                <label class="toggle">
                    <input type="checkbox" {{ $feature->is_enabled ? 'checked' : '' }} onchange="this.form.submit()">
                    <span class="toggle-slider"></span>
                </label>
            </form>
        </div>
        @endforeach
    </div>
</div>
@endforeach
</x-layout>
