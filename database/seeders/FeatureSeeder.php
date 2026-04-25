<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FeatureSeeder extends Seeder
{
    public function run(): void
    {
        $features = [
            ['key' => 'facebook_feed',      'platform' => 'facebook',  'name' => 'Facebook Feed',       'description' => 'Receive and view posts on your Facebook page', 'is_enabled' => true],
            ['key' => 'facebook_stats',     'platform' => 'facebook',  'name' => 'Facebook Stats',      'description' => 'Track likes, comments, shares counts per post', 'is_enabled' => true],
            ['key' => 'facebook_comments',  'platform' => 'facebook',  'name' => 'Facebook Comments',   'description' => 'View, reply to, and react to comments', 'is_enabled' => true],
            ['key' => 'facebook_publish',   'platform' => 'facebook',  'name' => 'Facebook Publish',    'description' => 'Create and schedule new posts on Facebook', 'is_enabled' => true],
            ['key' => 'facebook_mentions',  'platform' => 'facebook',  'name' => 'Facebook Mentions',   'description' => 'Track when others mention or tag your page', 'is_enabled' => true],
            ['key' => 'facebook_campaigns', 'platform' => 'facebook',  'name' => 'Facebook Campaigns',  'description' => 'View and monitor ad campaign performance', 'is_enabled' => true],
            ['key' => 'instagram_feed',     'platform' => 'instagram', 'name' => 'Instagram Feed',      'description' => 'Receive and view Instagram posts', 'is_enabled' => false],
            ['key' => 'instagram_comments', 'platform' => 'instagram', 'name' => 'Instagram Comments',  'description' => 'View and reply to Instagram comments', 'is_enabled' => false],
            ['key' => 'instagram_publish',  'platform' => 'instagram', 'name' => 'Instagram Publish',   'description' => 'Publish photos/reels to Instagram', 'is_enabled' => false],
            ['key' => 'instagram_mentions', 'platform' => 'instagram', 'name' => 'Instagram Mentions',  'description' => 'Track Instagram mentions and tags', 'is_enabled' => false],
            ['key' => 'twitter_feed',       'platform' => 'twitter',   'name' => 'Twitter/X Feed',      'description' => 'View Twitter mentions and replies', 'is_enabled' => false],
            ['key' => 'twitter_publish',    'platform' => 'twitter',   'name' => 'Twitter/X Publish',   'description' => 'Publish tweets and threads', 'is_enabled' => false],
            ['key' => 'linkedin_feed',      'platform' => 'linkedin',  'name' => 'LinkedIn Feed',       'description' => 'View LinkedIn page activity', 'is_enabled' => false],
            ['key' => 'linkedin_publish',   'platform' => 'linkedin',  'name' => 'LinkedIn Publish',    'description' => 'Publish to LinkedIn page', 'is_enabled' => false],
            ['key' => 'email_inbox',        'platform' => 'email',     'name' => 'Email Inbox',         'description' => 'View and manage Gmail/Outlook inbox', 'is_enabled' => false],
            ['key' => 'email_send',         'platform' => 'email',     'name' => 'Email Send',          'description' => 'Send and reply to emails', 'is_enabled' => false],
        ];

        foreach ($features as $feature) {
            DB::table('features')->updateOrInsert(
                ['key' => $feature['key']],
                array_merge($feature, ['created_at' => now(), 'updated_at' => now()])
            );
        }
    }
}
