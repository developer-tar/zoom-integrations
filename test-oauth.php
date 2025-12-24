#!/usr/bin/env php
<?php

/**
 * Test Zoom OAuth Token Request
 * This helps debug the "invalid_client" error
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Http;

$accountId = env('ZOOM_ACCOUNT_ID');
$clientId = env('ZOOM_CLIENT_ID');
$clientSecret = env('ZOOM_CLIENT_SECRET');
$tokenUrl = 'https://zoom.us/oauth/token';

echo "========================================\n";
echo "Zoom OAuth Token Request Test\n";
echo "========================================\n\n";

echo "Account ID: " . substr($accountId, 0, 20) . "...\n";
echo "Client ID: " . substr($clientId, 0, 20) . "...\n";
echo "Client Secret: " . substr($clientSecret, 0, 20) . "...\n\n";

// Test 1: Form data in body
echo "Test 1: Sending account_id in request body...\n";
try {
    $response = Http::asForm()
        ->withBasicAuth($clientId, $clientSecret)
        ->post($tokenUrl, [
            'grant_type' => 'account_credentials',
            'account_id' => $accountId,
        ]);
    
    echo "Status: " . $response->status() . "\n";
    echo "Response: " . $response->body() . "\n\n";
    
    if ($response->successful()) {
        $data = $response->json();
        echo "✓ SUCCESS! Access Token: " . substr($data['access_token'] ?? 'N/A', 0, 30) . "...\n";
        exit(0);
    }
} catch (\Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n\n";
}

// Test 2: account_id in URL query string
echo "Test 2: Sending account_id in URL query string...\n";
try {
    $url = $tokenUrl . '?grant_type=account_credentials&account_id=' . urlencode($accountId);
    $response = Http::asForm()
        ->withBasicAuth($clientId, $clientSecret)
        ->post($url);
    
    echo "Status: " . $response->status() . "\n";
    echo "Response: " . $response->body() . "\n\n";
    
    if ($response->successful()) {
        $data = $response->json();
        echo "✓ SUCCESS! Access Token: " . substr($data['access_token'] ?? 'N/A', 0, 30) . "...\n";
        exit(0);
    }
} catch (\Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n\n";
}

// Test 3: JSON format
echo "Test 3: Sending as JSON...\n";
try {
    $response = Http::withHeaders(['Content-Type' => 'application/json'])
        ->withBasicAuth($clientId, $clientSecret)
        ->post($tokenUrl, [
            'grant_type' => 'account_credentials',
            'account_id' => $accountId,
        ]);
    
    echo "Status: " . $response->status() . "\n";
    echo "Response: " . $response->body() . "\n\n";
} catch (\Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n\n";
}

echo "========================================\n";
echo "Troubleshooting:\n";
echo "========================================\n";
echo "If all tests fail with 'invalid_client':\n";
echo "1. Verify the app is ACTIVATED in Zoom Marketplace\n";
echo "2. Check that it's a Server-to-Server OAuth app (not OAuth App)\n";
echo "3. Ensure required scopes are enabled (meeting:read, meeting:write)\n";
echo "4. Verify credentials match the app in Zoom Marketplace\n";
echo "5. Check if the app has been deactivated or credentials changed\n\n";

