<?php

return [
    'base_url' => env('N8N_BASE_URL', 'http://127.0.0.1:5678'),
    'secret'   => env('N8N_WEBHOOK_SECRET'),
    'internal_token' => env('N8N_INTERNAL_TOKEN'),
    'webhooks' => [
        'publish_post'    => env('N8N_WEBHOOK_PUBLISH_POST', 'http://127.0.0.1:5678/webhook/publish-post'),
        'reply_comment'   => env('N8N_WEBHOOK_REPLY_COMMENT', 'http://127.0.0.1:5678/webhook/reply-comment'),
        'react_comment'   => env('N8N_WEBHOOK_REACT_COMMENT', 'http://127.0.0.1:5678/webhook/react-comment'),
        'edit_post'       => env('N8N_WEBHOOK_EDIT_POST', 'http://127.0.0.1:5678/webhook/edit-post'),
        'delete_post'     => env('N8N_WEBHOOK_DELETE_POST', 'http://127.0.0.1:5678/webhook/delete-post'),
        'manual_stats'    => env('N8N_WEBHOOK_MANUAL_STATS', 'http://127.0.0.1:5678/webhook/manual-stats-update'),
        'manual_mentions' => env('N8N_WEBHOOK_MANUAL_MENTIONS', 'http://127.0.0.1:5678/webhook/manual-mentions'),
    ],
];
