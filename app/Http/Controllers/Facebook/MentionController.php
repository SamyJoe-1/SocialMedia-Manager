<?php

namespace App\Http\Controllers\Facebook;

use App\Http\Controllers\Controller;
use App\Models\FbMention;
use Illuminate\Http\Request;

class MentionController extends Controller
{
    public function index(Request $request)
    {
        $mentions = FbMention::query()
            ->when($request->unread_only, fn($q) => $q->unread())
            ->with('client')
            ->latest()
            ->paginate(20);

        return view('facebook.mentions.index', compact('mentions'));
    }

    public function markRead(FbMention $mention)
    {
        $mention->update(['is_read' => true]);
        return back()->with('success', 'Mention marked as read.');
    }
}
