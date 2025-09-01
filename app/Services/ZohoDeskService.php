<?php

namespace App\Services;

use App\Models\ZohoOauthToken;
use App\Services\Http\RobustHttpClient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Exception;

class ZohoDeskService
{
    private ?ZohoOauthToken $token;
    private string $baseUrl;
    private RobustHttpClient $httpClient;

    public function __construct()
    {
        try {
            $this->token = ZohoOauthToken::getActiveToken();
        } catch (Exception $e) {
            $this->token = null;
            Log::warning('Failed to load Zoho OAuth token', ['error' => $e->getMessage()]);
        }

        $this->baseUrl = config('services.zoho.base_url', 'https://desk.zoho.com/api/v1');
        $this->httpClient = new RobustHttpClient(timeout: 30, retryAttempts: 3);
    }

    /**
     * Check if service is connected to Zoho Desk
     */
    public function isConnected(): bool
    {
        return $this->token && !$this->token->isExpired();
    }

    /**
     * Ensure token is valid and refresh if needed
     */
    private function ensureValidToken(): void
    {
        if (!$this->token) {
            throw new Exception('No authentication token available');
        }

        // Always refresh if expired or needs refresh
        if ($this->token->isExpired() || $this->token->needsRefresh()) {
            $this->refreshToken();
        }
    }

    /**
     * Refresh the access token
     */
    private function refreshToken(): void
    {
        try {
            Log::info('Refreshing Zoho access token');

            // Add a small delay to avoid rate limiting
            sleep(2);

            $response = Http::asForm()->post('https://accounts.zoho.com/oauth/v2/token', [
                'refresh_token' => $this->token->refresh_token,
                'client_id' => $this->token->client_id,
                'client_secret' => $this->token->client_secret,
                'grant_type' => 'refresh_token'
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                $this->token->updateTokenData(
                    $data['access_token'],
                    $data['refresh_token'] ?? $this->token->refresh_token,
                    $data['expires_in'] ?? null
                );

                // Reload the token from database to get the updated values
                $this->token = $this->token->fresh();

                Log::info('Zoho access token refreshed successfully');
            } else {
                $errorData = $response->json();
                Log::error('Failed to refresh Zoho token', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'error' => $errorData['error'] ?? 'Unknown error',
                    'description' => $errorData['error_description'] ?? 'No description'
                ]);
                
                // If it's a rate limit error, wait longer and retry once
                if (str_contains($errorData['error_description'] ?? '', 'too many requests')) {
                    Log::info('Rate limit hit, waiting 10 seconds before retry');
                    sleep(10);
                    
                    $response = Http::asForm()->post('https://accounts.zoho.com/oauth/v2/token', [
                        'refresh_token' => $this->token->refresh_token,
                        'client_id' => $this->token->client_id,
                        'client_secret' => $this->token->client_secret,
                        'grant_type' => 'refresh_token'
                    ]);
                    
                    if ($response->successful()) {
                        $data = $response->json();
                        
                        $this->token->updateTokenData(
                            $data['access_token'],
                            $data['refresh_token'] ?? $this->token->refresh_token,
                            $data['expires_in'] ?? null
                        );

                        $this->token = $this->token->fresh();
                        Log::info('Zoho access token refreshed successfully after retry');
                        return;
                    }
                }
                
                throw new Exception('Failed to refresh access token');
            }

        } catch (Exception $e) {
            Log::error('Error refreshing Zoho token', ['error' => $e->getMessage()]);
            throw new Exception("Token refresh failed: {$e->getMessage()}", 0, $e);
        }
    }

    /**
     * Make a request with automatic token refresh on 401 errors
     */
    private function makeRequestWithTokenRefresh(string $method, string $url, array $data = [], array $headers = []): array
    {
        $maxRetries = 2;
        
        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                // Ensure we have the latest token before each request
                $this->ensureValidToken();
                
                // Update headers with fresh token
                $freshHeaders = $this->getAuthHeaders();
                $headers = array_merge($headers, $freshHeaders);
                
                Log::info('Making request', [
                    'method' => $method,
                    'url' => $url,
                    'attempt' => $attempt,
                    'token_expires' => $this->token->expires_at,
                    'token_is_expired' => $this->token->isExpired()
                ]);
                
                // Use Laravel's HTTP client directly instead of RobustHttpClient
                $response = Http::withHeaders($headers);
                
                if ($method === 'get') {
                    $response = $response->get($url);
                } elseif ($method === 'post') {
                    $response = $response->post($url, $data);
                } else {
                    throw new Exception("Unsupported method: {$method}");
                }
                
                Log::info('Response received', [
                    'status' => $response->status(),
                    'attempt' => $attempt
                ]);
                
                // If we get a 401, try to refresh the token and retry
                if ($response->status() === 401 && $attempt < $maxRetries) {
                    Log::info('Received 401, attempting token refresh', ['attempt' => $attempt]);
                    $this->refreshToken();
                    continue;
                }
                
                // If still 401 after refresh, or other error, throw exception
                if ($response->failed()) {
                    $response->throw();
                }
                
                return $response->json();
                
            } catch (Exception $e) {
                if ($attempt >= $maxRetries) {
                    throw $e;
                }
                
                Log::warning('Request failed, retrying after token refresh', [
                    'attempt' => $attempt,
                    'error' => $e->getMessage()
                ]);
                
                // Try to refresh token before retry
                try {
                    $this->refreshToken();
                } catch (Exception $refreshError) {
                    Log::error('Token refresh failed during retry', ['error' => $refreshError->getMessage()]);
                    throw $e; // Throw original error if refresh fails
                }
            }
        }
        
        throw new Exception('Request failed after all retries');
    }

    /**
     * Create a ticket in Zoho Desk with robust error handling
     */
    public function createTicket(array $ticketData): array
    {
        if (!$this->isConnected()) {
            throw new Exception('Not connected to Zoho Desk. Please authenticate first.');
        }

        try {
            // Ensure token is valid before making API calls
            $this->ensureValidToken();

            // Ensure we have org_id
            $this->ensureOrgId();

            // Get departments for proper routing
            $departments = $this->getDepartments();
            $departmentId = $departments[0]['id'] ?? null;

            if (!$departmentId) {
                throw new Exception('No departments available for ticket creation');
            }

            // Prepare ticket payload according to Zoho API documentation
            $payload = [
                'subject' => $ticketData['subject'],
                'description' => $ticketData['description'],
                'contact' => [
                    'email' => $ticketData['contact']['email'],
                    'firstName' => $ticketData['contact']['firstName'] ?? 'Unknown',
                    'lastName' => $ticketData['contact']['lastName'] ?? 'Customer'
                ],
                'departmentId' => $departmentId,
                'priority' => $ticketData['priority'] ?? 'Medium',
                'status' => 'Open',
                'channel' => 'Email',
                'classification' => 'Problem'
            ];

            $responseData = $this->makeRequestWithTokenRefresh(
                'post',
                "{$this->baseUrl}/tickets",
                $payload,
                $this->getAuthHeaders()
            );

            Log::info('Zoho Desk ticket created successfully', [
                'ticket_id' => $responseData['id'] ?? null,
                'subject' => $ticketData['subject']
            ]);

            return $responseData;

        } catch (Exception $e) {
            Log::error('Failed to create Zoho Desk ticket', [
                'subject' => $ticketData['subject'] ?? 'Unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw new Exception("Ticket creation failed: {$e->getMessage()}", 0, $e);
        }
    }


    /**
     * Get available departments from Zoho Desk
     */
    public function getDepartments(): array
    {
        if (!$this->isConnected()) {
            throw new Exception('Not connected to Zoho Desk');
        }

        try {
            // Ensure token is valid before making API calls
            $this->ensureValidToken();

            $data = $this->makeRequestWithTokenRefresh(
                'get',
                "{$this->baseUrl}/departments",
                [],
                $this->getAuthHeaders()
            );

            return $data['data'] ?? [];

        } catch (Exception $e) {
            Log::error('Failed to fetch Zoho departments', ['error' => $e->getMessage()]);
            throw new Exception("Failed to fetch departments: {$e->getMessage()}", 0, $e);
        }
    }

    /**
     * Ensure org_id is set for the token
     */
    private function ensureOrgId(): void
    {
        if (!$this->token->org_id) {
            $this->fetchAndSetOrgId();
        }
    }

    /**
     * Fetch and set organization ID
     */
    private function fetchAndSetOrgId(): void
    {
        try {
            $response = $this->httpClient->get(
                url: 'https://desk.zoho.com/api/v1/organizations',
                headers: ['Authorization' => "Zoho-oauthtoken {$this->token->access_token}"]
            );

            $organizations = $response->json()['data'] ?? [];

            if (empty($organizations)) {
                throw new Exception('No organizations found for this Zoho account');
            }

            $orgId = $organizations[0]['id'];
            $this->token->update(['org_id' => $orgId]);

            Log::info('Zoho org_id updated', ['org_id' => $orgId]);

        } catch (Exception $e) {
            Log::error('Failed to fetch Zoho org_id', ['error' => $e->getMessage()]);
            throw new Exception("Failed to fetch organization ID: {$e->getMessage()}", 0, $e);
        }
    }

    /**
     * Get authentication headers for Zoho API
     */
    private function getAuthHeaders(): array
    {
        if (!$this->token) {
            throw new Exception('No authentication token available');
        }

        $headers = [
            'Authorization' => "Zoho-oauthtoken {$this->token->access_token}",
            'Content-Type' => 'application/json'
        ];

        if ($this->token->org_id) {
            $headers['orgId'] = $this->token->org_id;
        }

        return $headers;
    }
} 