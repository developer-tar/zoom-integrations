<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Create Zoom Meeting - {{ config('app.name', 'Laravel') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h1 class="text-2xl font-bold mb-6">Create New Zoom Meeting</h1>
            
            <form id="create-meeting-form" class="space-y-4">
                <div>
                    <label for="topic" class="block text-sm font-medium text-gray-700 mb-1">
                        Meeting Topic <span class="text-red-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="topic" 
                        name="topic" 
                        required
                        maxlength="200"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Enter meeting topic"
                    >
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">
                        Description
                    </label>
                    <textarea 
                        id="description" 
                        name="description" 
                        rows="4"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Enter meeting description"
                    ></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="start_time" class="block text-sm font-medium text-gray-700 mb-1">
                            Start Time
                        </label>
                        <input 
                            type="datetime-local" 
                            id="start_time" 
                            name="start_time"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                    </div>

                    <div>
                        <label for="duration" class="block text-sm font-medium text-gray-700 mb-1">
                            Duration (minutes)
                        </label>
                        <input 
                            type="number" 
                            id="duration" 
                            name="duration" 
                            min="1" 
                            max="240"
                            value="60"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                    </div>
                </div>

                <div>
                    <label for="timezone" class="block text-sm font-medium text-gray-700 mb-1">
                        Timezone
                    </label>
                    <select 
                        id="timezone" 
                        name="timezone"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="UTC">UTC</option>
                        <option value="America/New_York">Eastern Time</option>
                        <option value="America/Chicago">Central Time</option>
                        <option value="America/Denver">Mountain Time</option>
                        <option value="America/Los_Angeles">Pacific Time</option>
                    </select>
                </div>

                <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
                    <p class="text-sm text-blue-800">
                        <strong>Note:</strong> Chat will be disabled and recording will be enabled for this meeting.
                    </p>
                </div>

                <div class="flex gap-4">
                    <button 
                        type="submit" 
                        class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        Create Meeting
                    </button>
                    <a 
                        href="/" 
                        class="px-4 py-2 border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-500"
                    >
                        Cancel
                    </a>
                </div>
            </form>

            <div id="message" class="mt-4 hidden"></div>
        </div>
    </div>

    <script>
        document.getElementById('create-meeting-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData);
            
            const submitButton = e.target.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            submitButton.textContent = 'Creating...';
            
            try {
                const response = await fetch('/zoom/meetings', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    const messageDiv = document.getElementById('message');
                    messageDiv.className = 'mt-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded';
                    messageDiv.textContent = 'Meeting created successfully! Redirecting...';
                    messageDiv.classList.remove('hidden');
                    
                    setTimeout(() => {
                        window.location.href = `/zoom/meetings/${result.meeting.id}/join`;
                    }, 2000);
                } else {
                    throw new Error(result.message || 'Failed to create meeting');
                }
            } catch (error) {
                const messageDiv = document.getElementById('message');
                messageDiv.className = 'mt-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded';
                messageDiv.textContent = 'Error: ' + error.message;
                messageDiv.classList.remove('hidden');
                
                submitButton.disabled = false;
                submitButton.textContent = 'Create Meeting';
            }
        });
    </script>
</body>
</html>

