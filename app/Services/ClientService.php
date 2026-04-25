<?php

namespace App\Services;

use App\Models\Client;

class ClientService
{
    /**
     * Upsert a client from Facebook user data.
     * Creates the client if new, or updates name if existing.
     */
    public function upsertFromFbUser(array $fbUser): Client
    {
        $fbId = $fbUser['id'] ?? null;
        $name = $fbUser['name'] ?? 'Unknown';

        if (!$fbId) {
            // If no FB user ID, create with just the name
            return Client::create([
                'platform' => 'facebook',
                'name'     => $name,
            ]);
        }

        $client = Client::updateOrCreate(
            ['fb_user_id' => $fbId, 'platform' => 'facebook'],
            ['name' => $name]
        );

        if ($client->wasRecentlyCreated) {
            $client->update(['first_seen_at' => now()]);
        }

        return $client;
    }
}
