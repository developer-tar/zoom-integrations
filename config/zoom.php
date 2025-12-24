<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Zoom Server-to-Server OAuth Configuration
    |--------------------------------------------------------------------------
    |
    | These credentials are used for Server-to-Server OAuth authentication
    | with Zoom API. No user login is required for API calls.
    |
    */

    'account_id' => env('ZOOM_ACCOUNT_ID'),
    'client_id' => env('ZOOM_CLIENT_ID'),
    'client_secret' => env('ZOOM_CLIENT_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Zoom OAuth App Configuration (Optional)
    |--------------------------------------------------------------------------
    |
    | These credentials are used if user login is required.
    | Only needed if implementing OAuth App flow for user authentication.
    |
    */

    'redirect_uri' => env('ZOOM_REDIRECT_URI'),

    /*
    |--------------------------------------------------------------------------
    | Zoom API Configuration
    |--------------------------------------------------------------------------
    |
    | Base URL for Zoom API endpoints
    |
    */

    'api_base_url' => 'https://api.zoom.us/v2',
    'oauth_token_url' => 'https://zoom.us/oauth/token',

    /*
    |--------------------------------------------------------------------------
    | Meeting Default Settings
    |--------------------------------------------------------------------------
    |
    | Default settings for Zoom meetings created through this integration
    |
    */

    'meeting_defaults' => [
        'type' => 2, // Scheduled meeting
        'settings' => [
            'host_video' => true,
            'participant_video' => true,
            'join_before_host' => false,
            'mute_upon_entry' => false,
            'waiting_room' => false,
            'chat' => false, // Chat disabled as per requirements
            'auto_recording' => 'cloud', // Recording enabled as per requirements
            'recording_authentication' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Token Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for caching OAuth access tokens
    |
    */

    'token_cache_key' => 'zoom_access_token',
    'token_cache_ttl' => 3600, // 1 hour (tokens typically expire in 1 hour)

];

