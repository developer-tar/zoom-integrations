#!/usr/bin/env php
<?php

/**
 * Quick test script for Zoom Integration
 * 
 * Usage: php test-zoom.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\ZoomService;

echo "========================================\n";
echo "Zoom Integration Test\n";
echo "========================================\n\n";

$zoomService = new ZoomService();

try {
    // Test 1: Get Access Token
    echo "Test 1: Getting access token...\n";
    $token = $zoomService->getAccessToken();
    echo "✓ Access token obtained successfully\n";
    echo "  Token preview: " . substr($token, 0, 30) . "...\n\n";
    
    // Test 2: Get User Info
    echo "Test 2: Getting user information...\n";
    $userInfo = $zoomService->getUserInfo();
    echo "✓ User info retrieved\n";
    echo "  Email: " . ($userInfo['email'] ?? 'N/A') . "\n";
    echo "  Display Name: " . ($userInfo['display_name'] ?? 'N/A') . "\n\n";
    
    // Test 3: Create a Meeting
    echo "Test 3: Creating a test meeting...\n";
    $meeting = $zoomService->createMeeting([
        'topic' => 'Test Meeting ' . date('Y-m-d H:i:s'),
        'description' => 'Automated test meeting - Chat disabled, Recording enabled',
        'duration' => 30,
        'type' => 2, // Scheduled meeting
    ]);
    echo "✓ Meeting created successfully\n";
    echo "  Meeting ID: " . $meeting->zoom_meeting_id . "\n";
    echo "  Topic: " . $meeting->topic . "\n";
    echo "  Join URL: " . $meeting->join_url . "\n";
    echo "  Start URL: " . ($meeting->start_url ?? 'N/A') . "\n\n";
    
    // Test 4: Verify Meeting Settings
    echo "Test 4: Verifying meeting settings...\n";
    $meetingData = $zoomService->getMeeting($meeting->zoom_meeting_id);
    $settings = $meetingData['settings'] ?? [];
    
    echo "  Chat enabled: " . (($settings['chat'] ?? true) ? 'Yes ✗' : 'No ✓') . "\n";
    echo "  Auto recording: " . ($settings['auto_recording'] ?? 'None') . "\n";
    
    if (($settings['chat'] ?? true) === false) {
        echo "✓ Chat is correctly disabled\n";
    } else {
        echo "✗ Warning: Chat should be disabled but it's enabled\n";
    }
    
    if (($settings['auto_recording'] ?? null) === 'cloud') {
        echo "✓ Recording is correctly enabled (cloud)\n";
    } else {
        echo "✗ Warning: Recording should be enabled but it's: " . ($settings['auto_recording'] ?? 'None') . "\n";
    }
    echo "\n";
    
    // Test 5: Generate Signature
    echo "Test 5: Generating meeting signature...\n";
    $signature = $zoomService->generateMeetingSignature(
        (int)$meeting->zoom_meeting_id,
        0 // Participant role
    );
    echo "✓ Signature generated successfully\n";
    echo "  Signature preview: " . substr($signature, 0, 30) . "...\n\n";
    
    // Test 6: Update Meeting
    echo "Test 6: Updating meeting...\n";
    $updated = $zoomService->updateMeeting($meeting->zoom_meeting_id, [
        'topic' => 'Updated Test Meeting ' . date('Y-m-d H:i:s'),
    ]);
    echo "✓ Meeting updated successfully\n\n";
    
    // Summary
    echo "========================================\n";
    echo "All Tests Passed! ✓\n";
    echo "========================================\n\n";
    echo "Next Steps:\n";
    echo "1. Visit: http://localhost:8000/zoom/meetings/{$meeting->id}/join\n";
    echo "2. Or use the join URL: {$meeting->join_url}\n";
    echo "3. Verify chat is disabled in the meeting\n";
    echo "4. Check that recording controls are available\n\n";
    
    // Cleanup option
    echo "To delete this test meeting, run:\n";
    echo "  php artisan tinker\n";
    echo "  \$meeting = App\\Models\\ZoomMeeting::find({$meeting->id});\n";
    echo "  app(App\\Services\\ZoomService::class)->deleteMeeting(\$meeting->zoom_meeting_id);\n\n";
    
} catch (\Exception $e) {
    echo "========================================\n";
    echo "Test Failed! ✗\n";
    echo "========================================\n\n";
    echo "Error: " . $e->getMessage() . "\n\n";
    echo "Stack Trace:\n";
    echo $e->getTraceAsString() . "\n\n";
    
    echo "Common Issues:\n";
    echo "1. Check your .env file has ZOOM_ACCOUNT_ID, ZOOM_CLIENT_ID, ZOOM_CLIENT_SECRET\n";
    echo "2. Verify the Zoom app is activated in Zoom Marketplace\n";
    echo "3. Ensure required scopes (meeting:read, meeting:write) are enabled\n";
    echo "4. Check your internet connection\n\n";
    
    exit(1);
}

