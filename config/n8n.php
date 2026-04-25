<?php

$baseUrl = rtrim(env('N8N_BASE_URL', 'http://127.0.0.1:5678'), '/');

return [
    'base_url' => $baseUrl,
    'secret'   => env('N8N_WEBHOOK_SECRET'),
    'internal_token' => env('N8N_INTERNAL_TOKEN'),
    'webhooks' => [
        'publish_post'    => env('N8N_WEBHOOK_PUBLISH_POST', $baseUrl.'/webhook/publish-post'),
        'reply_comment'   => env('N8N_WEBHOOK_REPLY_COMMENT', $baseUrl.'/webhook/reply-comment'),
        'react_comment'   => env('N8N_WEBHOOK_REACT_COMMENT', $baseUrl.'/webhook/reply-comment'),
        'edit_post'       => env('N8N_WEBHOOK_EDIT_POST', $baseUrl.'/webhook/edit-post'),
        'delete_post'     => env('N8N_WEBHOOK_DELETE_POST', $baseUrl.'/webhook/edit-post'),
        'manual_stats'    => env('N8N_WEBHOOK_MANUAL_STATS', $baseUrl.'/webhook/manual-stats-update'),
        'manual_mentions' => env('N8N_WEBHOOK_MANUAL_MENTIONS', $baseUrl.'/webhook/manual-mentions'),
    ],
];
