<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\ZohoOauthToken;
use Illuminate\Support\Facades\Log;

class ZohoOauthController extends Controller
{
    /**
     * Show OAuth connection status and button
     */
    public function index()
    {
        $token = ZohoOauthToken::getActiveToken();
        $isConnected = $token && !$token->isExpired();
        
        return view('zoho.oauth.index', compact('isConnected', 'token'));
    }

    /**
     * Generate authorization URL and redirect to Zoho
     */
    public function authorize()
    {
        $clientId = config('services.zoho.client_id');
        $redirectUri = route('zoho.oauth.callback');
        
        if (!$clientId) {
            return back()->with('error', 'Zoho Client ID not configured. Please set ZOHO_CLIENT_ID in your .env file.');
        }

        $scopes = [
           'Desk.tickets.CREATE',
           'Desk.settings.READ',
           'Desk.basic.READ',

        ];

        $authUrl = 'https://accounts.zoho.com/oauth/v2/auth?' . http_build_query([
            'response_type' => 'code',
            'client_id' => $clientId,
            'scope' => implode(',', $scopes),
            'redirect_uri' => $redirectUri,
            'access_type' => 'offline'
        ]);

        return redirect($authUrl);
    }

    /**
     * Handle OAuth callback from Zoho
     */
    public function callback(Request $request)
    {
        if ($request->has('error')) {
            return redirect()->route('zoho.oauth.index')
                ->with('error', 'Authorization failed: ' . $request->get('error'));
        }

        $code = $request->get('code');
        if (!$code) {
            return redirect()->route('zoho.oauth.index')
                ->with('error', 'No authorization code received');
        }

        try {
            $response = Http::asForm()->post('https://accounts.zoho.com/oauth/v2/token', [
                'code' => $code,
                'client_id' => config('services.zoho.client_id'),
                'client_secret' => config('services.zoho.client_secret'),
                'redirect_uri' => route('zoho.oauth.callback'),
                'grant_type' => 'authorization_code'
            ]);

            if ($response->successful()) {
                $data = $response->json();
                // Get organization ID
                $orgId = $this->getOrganizationId($data['access_token']);
                
                // Store token in database
                $tokenData = [
                    'access_token' => $data['access_token'],
                    'refresh_token' => $data['refresh_token'],
                    'client_id' => config('services.zoho.client_id'),
                    'client_secret' => config('services.zoho.client_secret'),
                    'org_id' => $orgId,
                    'expires_in' => $data['expires_in'] ?? null
                ];

                ZohoOauthToken::createOrUpdateActive($tokenData);

                Log::info('Zoho OAuth token stored successfully', ['org_id' => $orgId]);

                return redirect()->route('zoho.oauth.index')
                    ->with('success', 'Successfully connected to Zoho Desk!');
            } else {
                Log::error('Failed to exchange code for token', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return redirect()->route('zoho.oauth.index')
                    ->with('error', 'Failed to exchange authorization code for token');
            }

        } catch (\Exception $e) {
            Log::error('Exception in OAuth callback', ['error' => $e->getMessage()]);
            
            return redirect()->route('zoho.oauth.index')
                ->with('error', 'Error during OAuth process: ' . $e->getMessage());
        }
    }

    /**
     * Disconnect from Zoho
     */
    public function disconnect()
    {
        try {
            ZohoOauthToken::deactivateAll();
            
            return redirect()->route('zoho.oauth.index')
                ->with('success', 'Successfully disconnected from Zoho Desk');
        } catch (\Exception $e) {
            Log::error('Error disconnecting from Zoho', ['error' => $e->getMessage()]);
            
            return redirect()->route('zoho.oauth.index')
                ->with('error', 'Error disconnecting from Zoho');
        }
    }

    /**
     * Refresh access token
     */
    public function refresh()
    {
        try {
            $token = ZohoOauthToken::getActiveToken();
            
            if (!$token) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active token found'
                ]);
            }

            $response = Http::asForm()->post('https://accounts.zoho.com/oauth/v2/token', [
                'refresh_token' => $token->refresh_token,
                'client_id' => $token->client_id,
                'client_secret' => $token->client_secret,
                'grant_type' => 'refresh_token'
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                $token->updateTokenData(
                    $data['access_token'],
                    $data['refresh_token'] ?? $token->refresh_token,
                    $data['expires_in'] ?? null
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Token refreshed successfully'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to refresh token'
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Error refreshing token', ['error' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error refreshing token'
            ]);
        }
    }

    /**
     * Get organization ID using access token
     */
    private function getOrganizationId($accessToken)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Zoho-oauthtoken ' . $accessToken
            ])->get('https://desk.zoho.com/api/v1/organizations');

            if ($response->successful()) {
                $data = $response->json();
                return $data['data'][0]['id'] ?? null;
            }
            
            return null;
        } catch (\Exception $e) {
            Log::error('Error getting organization ID', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Get connection status (for AJAX requests)
     */
    public function status()
    {
        $token = ZohoOauthToken::getActiveToken();
        $isConnected = $token && !$token->isExpired();
        
        return response()->json([
            'connected' => $isConnected,
            'token' => $token ? [
                'expires_at' => $token->expires_at?->toISOString(),
                'org_id' => $token->org_id
            ] : null
        ]);
    }
} 