<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\FbPost;
use App\Models\FbComment;
use App\Models\FbMention;
use App\Models\Client;
use App\Models\ActionLog;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_posts'      => FbPost::count(),
            'published_posts'  => FbPost::published()->count(),
            'total_comments'   => FbComment::count(),
            'unreplied'        => FbComment::unreplied()->count(),
            'unread_mentions'  => FbMention::unread()->count(),
            'total_clients'    => Client::count(),
            'pending_actions'  => ActionLog::where('status', 'pending')->count(),
        ];

        $recentPosts    = FbPost::latest()->limit(5)->get();
        $recentComments = FbComment::with('client')->latest()->limit(10)->get();
        $recentMentions = FbMention::latest()->limit(5)->get();

        return view('dashboard.index', compact('stats', 'recentPosts', 'recentComments', 'recentMentions'));
    }
}
