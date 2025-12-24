<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Models\ZoomMeeting;

class ZoomService
{
    protected string $accountId;
    protected string $clientId;
    protected string $clientSecret;
    protected string $apiBaseUrl;
    protected string $oauthTokenUrl;

    public function __construct()
    {
        $this->accountId = config('zoom.account_id');
        $this->clientId = config('zoom.client_id');
        $this->clientSecret = config('zoom.client_secret');
        $this->apiBaseUrl = config('zoom.api_base_url');
        $this->oauthTokenUrl = config('zoom.oauth_token_url');
    }

    /**
     * Get access token using Server-to-Server OAuth
     */
    public function getAccessToken(): string
    {
        $cacheKey = config('zoom.token_cache_key');
        
        // Try to get token from cache
        $token = Cache::get($cacheKey);
        
        if ($token) {
            return $token;
        }

        // Request new token
        try {
            // For Server-to-Server OAuth, send as form data
            $response = Http::asForm()
                ->withBasicAuth($this->clientId, $this->clientSecret)
                ->post($this->oauthTokenUrl, [
                    'grant_type' => 'account_credentials',
                    'account_id' => $this->accountId,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                
                if (!isset($data['access_token'])) {
                    Log::error('Zoom OAuth response missing access_token', ['response' => $data]);
                    throw new \Exception('Invalid response from Zoom: missing access_token');
                }
                
                $accessToken = $data['access_token'];
                $expiresIn = $data['expires_in'] ?? config('zoom.token_cache_ttl');
                
                // Cache the token (subtract 60 seconds for safety margin)
                Cache::put($cacheKey, $accessToken, now()->addSeconds($expiresIn - 60));
                
                return $accessToken;
            }

            // Log detailed error information
            $errorBody = $response->body();
            $statusCode = $response->status();
            
            Log::error('Zoom OAuth token request failed', [
                'status' => $statusCode,
                'response' => $errorBody,
                'client_id' => substr($this->clientId, 0, 10) . '...',
                'account_id' => substr($this->accountId, 0, 10) . '...',
            ]);

            throw new \Exception("Failed to obtain access token (HTTP {$statusCode}): {$errorBody}");
        } catch (\Exception $e) {
            Log::error('Zoom OAuth token request failed', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Refresh access token
     */
    public function refreshAccessToken(): string
    {
        // Clear cached token
        Cache::forget(config('zoom.token_cache_key'));
        
        // Get new token
        return $this->getAccessToken();
    }

    /**
     * Make authenticated API request to Zoom
     */
    protected function makeRequest(string $method, string $endpoint, array $data = []): array
    {
        $token = $this->getAccessToken();
        
        $response = Http::withToken($token)
            ->{strtolower($method)}($this->apiBaseUrl . $endpoint, $data);

        if ($response->status() === 401) {
            // Token expired, refresh and retry
            $token = $this->refreshAccessToken();
            $response = Http::withToken($token)
                ->{strtolower($method)}($this->apiBaseUrl . $endpoint, $data);
        }

        if (!$response->successful()) {
            Log::error('Zoom API request failed', [
                'method' => $method,
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
            throw new \Exception('Zoom API request failed: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Create a new Zoom meeting
     */
    public function createMeeting(array $meetingData, ?int $userId = null): ZoomMeeting
    {
        // Merge with default settings (chat disabled, recording enabled)
        $defaults = config('zoom.meeting_defaults');
        $meetingPayload = array_merge($defaults, $meetingData);
        
        // Ensure settings are properly merged
        if (isset($meetingData['settings'])) {
            $meetingPayload['settings'] = array_merge($defaults['settings'], $meetingData['settings']);
        }

        // Get user info for host
        $userInfo = $this->getUserInfo();
        $meetingPayload['host_email'] = $userInfo['email'] ?? null;

        $response = $this->makeRequest('POST', '/users/me/meetings', $meetingPayload);
        
        // Store meeting in database
        $zoomMeeting = ZoomMeeting::create([
            'zoom_meeting_id' => $response['id'],
            'topic' => $response['topic'] ?? null,
            'description' => $response['agenda'] ?? null,
            'start_time' => isset($response['start_time']) ? date('Y-m-d H:i:s', strtotime($response['start_time'])) : null,
            'duration' => $response['duration'] ?? null,
            'timezone' => $response['timezone'] ?? null,
            'password' => $response['password'] ?? null,
            'join_url' => $response['join_url'] ?? null,
            'start_url' => $response['start_url'] ?? null,
            'host_email' => $response['host_email'] ?? null,
            'host_id' => $response['host_id'] ?? null,
            'settings' => $response['settings'] ?? null,
            'status' => $response['status'] ?? null,
            'user_id' => $userId,
        ]);

        return $zoomMeeting;
    }

    /**
     * Get meeting details
     */
    public function getMeeting(string $meetingId): array
    {
        return $this->makeRequest('GET', "/meetings/{$meetingId}");
    }

    /**
     * Update a meeting
     */
    public function updateMeeting(string $meetingId, array $meetingData): array
    {
        // Ensure settings maintain chat disabled and recording enabled
        $defaults = config('zoom.meeting_defaults');
        if (isset($meetingData['settings'])) {
            $meetingData['settings'] = array_merge($defaults['settings'], $meetingData['settings']);
        }

        $response = $this->makeRequest('PATCH', "/meetings/{$meetingId}", $meetingData);
        
        // Update local database record
        $zoomMeeting = ZoomMeeting::where('zoom_meeting_id', $meetingId)->first();
        if ($zoomMeeting) {
            $zoomMeeting->update([
                'topic' => $meetingData['topic'] ?? $zoomMeeting->topic,
                'description' => $meetingData['agenda'] ?? $zoomMeeting->description,
                'start_time' => isset($meetingData['start_time']) ? date('Y-m-d H:i:s', strtotime($meetingData['start_time'])) : $zoomMeeting->start_time,
                'duration' => $meetingData['duration'] ?? $zoomMeeting->duration,
                'settings' => $meetingData['settings'] ?? $zoomMeeting->settings,
            ]);
        }

        return $response;
    }

    /**
     * Delete a meeting
     */
    public function deleteMeeting(string $meetingId): bool
    {
        $this->makeRequest('DELETE', "/meetings/{$meetingId}");
        
        // Delete local database record
        ZoomMeeting::where('zoom_meeting_id', $meetingId)->delete();
        
        return true;
    }

    /**
     * Get user information
     */
    public function getUserInfo(): array
    {
        return $this->makeRequest('GET', '/users/me');
    }

    /**
     * Generate meeting signature for SDK authentication
     * Note: For Server-to-Server OAuth, we'll use the SDK Key and Secret approach
     * or generate a signature using the meeting number and role
     */
    public function generateMeetingSignature(int $meetingNumber, int $role = 0): string
    {
        // For Server-to-Server OAuth, we typically use SDK Key/Secret
        // This is a simplified version - you may need to adjust based on your SDK setup
        $sdkKey = $this->clientId; // Using client ID as SDK key
        $sdkSecret = $this->clientSecret; // Using client secret as SDK secret
        
        $timestamp = time() * 1000; // milliseconds
        $role = $role; // 0 = participant, 1 = host
        
        $message = base64_encode($sdkKey . $meetingNumber . $timestamp . $role);
        $hash = hash_hmac('sha256', $message, $sdkSecret, true);
        $signature = base64_encode($hash);
        
        return $signature;
    }
}

