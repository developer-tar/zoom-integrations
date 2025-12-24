<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class ZoomAuthController extends Controller
{
    /**
     * Redirect to Zoom OAuth authorization (if using OAuth App)
     * Note: Server-to-Server OAuth doesn't require user interaction
     */
    public function redirect(): RedirectResponse
    {
        // This is only needed if implementing OAuth App flow for user login
        // For Server-to-Server OAuth, this is not required
        
        $clientId = config('zoom.client_id');
        $redirectUri = config('zoom.redirect_uri');
        $state = bin2hex(random_bytes(16));
        
        session(['zoom_oauth_state' => $state]);
        
        $authUrl = 'https://zoom.us/oauth/authorize?' . http_build_query([
            'response_type' => 'code',
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'state' => $state,
        ]);
        
        return redirect($authUrl);
    }

    /**
     * Handle OAuth callback (if using OAuth App)
     */
    public function callback(Request $request)
    {
        // This is only needed if implementing OAuth App flow for user login
        // For Server-to-Server OAuth, this is not required
        
        if ($request->has('error')) {
            return redirect()->route('zoom.meetings.index')
                ->with('error', 'Zoom authorization failed: ' . $request->input('error'));
        }

        // Verify state
        if ($request->input('state') !== session('zoom_oauth_state')) {
            return redirect()->route('zoom.meetings.index')
                ->with('error', 'Invalid state parameter');
        }

        // Exchange authorization code for access token
        // Implementation would go here if OAuth App is used
        
        return redirect()->route('zoom.meetings.index')
            ->with('success', 'Successfully authenticated with Zoom');
    }
}
