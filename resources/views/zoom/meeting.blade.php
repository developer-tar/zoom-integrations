<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Join Zoom Meeting - {{ $meeting->topic ?? 'Meeting' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        #zmmtg-root {
            width: 100%;
            height: 100vh;
        }
        .zoom-container {
            width: 100%;
            height: 100vh;
            position: relative;
        }
        .meeting-info {
            position: absolute;
            top: 10px;
            left: 10px;
            z-index: 1000;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 10px;
            border-radius: 5px;
            font-size: 12px;
        }
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            z-index: 9999;
        }
        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin-bottom: 20px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div id="loading-overlay" class="loading-overlay">
        <div class="spinner"></div>
        <p>Loading Zoom Meeting...</p>
        <p id="loading-message" class="text-sm mt-2">Initializing SDK</p>
    </div>

    <div class="zoom-container">
        <div class="meeting-info">
            <strong>Meeting:</strong> {{ $meeting->topic ?? 'Zoom Meeting' }}<br>
            <strong>Meeting ID:</strong> {{ $meeting->zoom_meeting_id }}<br>
            <small>Chat is disabled | Recording is enabled</small>
        </div>
        <div id="zmmtg-root"></div>
    </div>

    @vite('resources/js/zoom-sdk.js')
    <script type="module">
        // Import zoom SDK functions
        import { joinZoomMeeting, getMeetingSignature } from '/resources/js/zoom-sdk.js';

        const meetingData = @json($meeting);
        const meetingNumber = parseInt(meetingData.zoom_meeting_id);
        
        // Get user info (you can customize this)
        const userName = '{{ Auth::check() ? Auth::user()->name : "Guest User" }}';
        const userEmail = '{{ Auth::check() ? Auth::user()->email : "guest@example.com" }}';
        const passWord = meetingData.password || '';

        async function initializeMeeting() {
            try {
                const loadingMessage = document.getElementById('loading-message');
                loadingMessage.textContent = 'Getting meeting signature...';

                // Get signature from backend
                const { signature, sdkKey } = await getMeetingSignature(meetingNumber, 0);

                loadingMessage.textContent = 'Joining meeting...';

                // Join the meeting
                await joinZoomMeeting({
                    meetingNumber: meetingNumber,
                    userName: userName,
                    userEmail: userEmail,
                    passWord: passWord,
                    role: 0
                }, signature, sdkKey);

                // Hide loading overlay after a delay
                setTimeout(() => {
                    const overlay = document.getElementById('loading-overlay');
                    if (overlay) {
                        overlay.style.display = 'none';
                    }
                }, 3000);

            } catch (error) {
                console.error('Error initializing meeting:', error);
                const loadingMessage = document.getElementById('loading-message');
                loadingMessage.textContent = 'Error: ' + error.message;
                loadingMessage.style.color = '#ff6b6b';
                
                setTimeout(() => {
                    alert('Failed to join meeting: ' + error.message);
                    window.location.href = '/';
                }, 3000);
            }
        }

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', () => {
            initializeMeeting();
        });

        // Handle page unload
        window.addEventListener('beforeunload', () => {
            // SDK will handle leaving the meeting
        });
    </script>
</body>
</html>

