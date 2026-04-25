<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $clients = Client::query()
            ->when($request->platform, fn($q, $v) => $q->where('platform', $v))
            ->when($request->blocked, fn($q) => $q->where('is_blocked', true))
            ->when($request->search, fn($q, $v) => $q->where('name', 'LIKE', "%{$v}%"))
            ->orderByDesc('last_interaction_at')
            ->paginate(30);

        return view('clients.index', compact('clients'));
    }

    public function show(Client $client)
    {
        $client->load(['interactions' => fn($q) => $q->latest('created_at')->limit(100)]);
        return view('clients.show', compact('client'));
    }

    public function updateNotes(Request $request, Client $client)
    {
        $request->validate(['notes' => 'nullable|string|max:5000']);
        $client->update(['notes' => $request->notes]);
        return back()->with('success', 'Notes updated.');
    }

    public function updateTags(Request $request, Client $client)
    {
        $request->validate(['tags' => 'nullable|array', 'tags.*' => 'string|max:50']);
        $client->update(['tags' => $request->tags]);
        return back()->with('success', 'Tags updated.');
    }

    public function toggleBlock(Client $client)
    {
        $client->update(['is_blocked' => !$client->is_blocked]);
        $status = $client->is_blocked ? 'blocked' : 'unblocked';
        return back()->with('success', "Client {$status}.");
    }
}
