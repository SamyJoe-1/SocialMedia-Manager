<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RefreshFbTokenCommand extends Command
{
    protected $signature = 'fb:refresh-token';
    protected $description = 'Reminder to refresh the Facebook Page Access Token (60-day expiry)';

    public function handle(): int
    {
        $this->info('=== Facebook Token Refresh Helper ===');
        $this->newLine();
        $this->warn('Facebook Long-Lived Page Access Tokens expire after ~60 days.');
        $this->info('Steps to refresh:');
        $this->line('1. Go to: https://developers.facebook.com/tools/explorer/');
        $this->line('2. Select your App');
        $this->line('3. Select your Page');
        $this->line('4. Generate a new User Token with required permissions');
        $this->line('5. Exchange for Long-Lived token:');
        $this->line('   GET https://graph.facebook.com/v19.0/oauth/access_token');
        $this->line('   ?grant_type=fb_exchange_token');
        $this->line('   &client_id={APP_ID}');
        $this->line('   &client_secret={APP_SECRET}');
        $this->line('   &fb_exchange_token={SHORT_LIVED_TOKEN}');
        $this->line('6. Get Page Token from the Long-Lived User Token:');
        $this->line('   GET https://graph.facebook.com/v19.0/me/accounts?access_token={LONG_LIVED_USER_TOKEN}');
        $this->line('7. Update FB_PAGE_ACCESS_TOKEN in your N8N environment');
        $this->line('8. Restart N8N container');
        $this->newLine();
        $this->info('Current N8N URL: ' . config('n8n.base_url'));

        return self::SUCCESS;
    }
}
