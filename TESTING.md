# Zoom Integration Testing Guide

## Prerequisites

1. Ensure your `.env` file has the Zoom credentials:
   - `ZOOM_ACCOUNT_ID`
   - `ZOOM_CLIENT_ID`
   - `ZOOM_CLIENT_SECRET`

2. Make sure the database migration has been run:
   ```bash
   php artisan migrate
   ```

3. Build frontend assets (for production):
   ```bash
   npm run build
   ```
   Or run dev server:
   ```bash
   npm run dev
   ```

## Testing Steps

### 1. Test API Endpoints

#### Create a Meeting (API)
```bash
curl -X POST http://localhost:8000/zoom/meetings \
  -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: YOUR_CSRF_TOKEN" \
  -d '{
    "topic": "Test Meeting",
    "description": "Testing Zoom integration",
    "duration": 60,
    "timezone": "UTC"
  }'
```

#### List All Meetings
```bash
curl http://localhost:8000/zoom/meetings
```

#### Get Meeting Details
```bash
curl http://localhost:8000/zoom/meetings/{meeting_id}
```

#### Get Meeting Signature (for SDK)
```bash
curl -X POST http://localhost:8000/zoom/signature \
  -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: YOUR_CSRF_TOKEN" \
  -d '{
    "meeting_number": 123456789,
    "role": 0
  }'
```

### 2. Test Frontend Pages

#### Create Meeting Page
1. Navigate to: `http://localhost:8000/zoom/meetings/create`
2. Fill in the form:
   - Topic: "Test Meeting"
   - Description: "Testing"
   - Duration: 60 minutes
   - Timezone: UTC
3. Click "Create Meeting"
4. You should be redirected to the join page

#### Join Meeting Page
1. Navigate to: `http://localhost:8000/zoom/meetings/{meeting_id}/join`
2. The Zoom SDK should initialize
3. You should see the meeting interface
4. Verify:
   - Chat is disabled (no chat button/panel visible)
   - Recording controls are available (if you're the host)

### 3. Verify Meeting Settings

After creating a meeting, check the Zoom dashboard or use the API to verify:
- Chat is disabled
- Auto-recording is set to "cloud"

### 4. Test OAuth Token Management

The `ZoomService` automatically handles token refresh. To test:

1. Check logs for token requests
2. Create multiple meetings in succession
3. Verify tokens are cached and refreshed automatically

## Quick Test Script

You can use this PHP script to test the integration:

```php
<?php
// test-zoom.php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\ZoomService;

$zoomService = new ZoomService();

try {
    // Test getting access token
    echo "Testing access token...\n";
    $token = $zoomService->getAccessToken();
    echo "✓ Access token obtained: " . substr($token, 0, 20) . "...\n\n";
    
    // Test creating a meeting
    echo "Testing meeting creation...\n";
    $meeting = $zoomService->createMeeting([
        'topic' => 'Test Meeting ' . date('Y-m-d H:i:s'),
        'duration' => 30,
        'type' => 2,
    ]);
    echo "✓ Meeting created: " . $meeting->zoom_meeting_id . "\n";
    echo "  Join URL: " . $meeting->join_url . "\n\n";
    
    // Test getting meeting
    echo "Testing get meeting...\n";
    $meetingData = $zoomService->getMeeting($meeting->zoom_meeting_id);
    echo "✓ Meeting retrieved\n";
    echo "  Topic: " . $meetingData['topic'] . "\n";
    echo "  Chat enabled: " . ($meetingData['settings']['chat'] ? 'Yes' : 'No') . "\n";
    echo "  Auto recording: " . ($meetingData['settings']['auto_recording'] ?? 'None') . "\n\n";
    
    echo "All tests passed! ✓\n";
    
} catch (\Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
```

Run it with:
```bash
php test-zoom.php
```

## Common Issues

### 1. "Failed to obtain access token"
- Check your credentials in `.env`
- Verify the app is activated in Zoom Marketplace
- Check required scopes are enabled

### 2. "Failed to join meeting"
- Ensure HTTPS is enabled (required for Zoom SDK)
- Check browser console for errors
- Verify meeting signature is generated correctly

### 3. Chat still visible
- Check browser console for SDK initialization errors
- Verify `disableChat: true` in zoom-sdk.js
- Check meeting settings in Zoom dashboard

### 4. Recording not working
- Verify your Zoom account has recording enabled
- Check Zoom plan/license supports cloud recording
- Verify `auto_recording: 'cloud'` in meeting settings

## Browser Testing

1. Open browser developer tools (F12)
2. Check Console tab for errors
3. Check Network tab for API calls
4. Verify:
   - Token requests are successful
   - Meeting creation returns 201
   - SDK loads without errors
   - Chat elements are hidden

