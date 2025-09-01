<?php

namespace App\Services\Http;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class RobustHttpClient
{
    private const DEFAULT_TIMEOUT = 30;
    private const DEFAULT_RETRY_ATTEMPTS = 3;
    private const DEFAULT_RETRY_DELAY = 1000; // milliseconds

    public function __construct(
        private readonly int $timeout = self::DEFAULT_TIMEOUT,
        private readonly int $retryAttempts = self::DEFAULT_RETRY_ATTEMPTS,
        private readonly int $retryDelay = self::DEFAULT_RETRY_DELAY
    ) {}

    /**
     * Make GET request with retry logic
     */
    public function get(string $url, array $headers = []): Response
    {
        return $this->makeRequestWithRetry('GET', $url, [], $headers);
    }

    /**
     * Make POST request with retry logic
     */
    public function post(string $url, array $data = [], array $headers = []): Response
    {
        return $this->makeRequestWithRetry('POST', $url, $data, $headers);
    }

    /**
     * Make PUT request with retry logic
     */
    public function put(string $url, array $data = [], array $headers = []): Response
    {
        return $this->makeRequestWithRetry('PUT', $url, $data, $headers);
    }

    /**
     * Make DELETE request with retry logic
     */
    public function delete(string $url, array $headers = []): Response
    {
        return $this->makeRequestWithRetry('DELETE', $url, [], $headers);
    }

    /**
     * Make HTTP request with automatic retry logic
     */
    private function makeRequestWithRetry(
        string $method,
        string $url,
        array $data = [],
        array $headers = []
    ): Response {
        $lastException = null;

        for ($attempt = 1; $attempt <= $this->retryAttempts; $attempt++) {
            try {
                $response = $this->makeRequest($method, $url, $data, $headers);

                // Log successful request after retries
                if ($attempt > 1) {
                    Log::info('HTTP request succeeded after retry', [
                        'method' => $method,
                        'url' => $url,
                        'attempt' => $attempt,
                        'status' => $response->status()
                    ]);
                }

                return $response;

            } catch (Exception $e) {
                $lastException = $e;

                Log::warning('HTTP request failed', [
                    'method' => $method,
                    'url' => $url,
                    'attempt' => $attempt,
                    'max_attempts' => $this->retryAttempts,
                    'error' => $e->getMessage()
                ]);

                // Don't retry on client errors (4xx)
                if ($e instanceof \Illuminate\Http\Client\RequestException) {
                    $status = $e->response->status();
                    if ($status >= 400 && $status < 500 && $status !== 429) {
                        throw $e;
                    }
                }

                // Sleep before retry (except on last attempt)
                if ($attempt < $this->retryAttempts) {
                    usleep($this->retryDelay * 1000 * $attempt); // Exponential backoff
                }
            }
        }

        // All retries failed
        Log::error('HTTP request failed after all retries', [
            'method' => $method,
            'url' => $url,
            'attempts' => $this->retryAttempts,
            'final_error' => $lastException?->getMessage()
        ]);

        throw $lastException;
    }

    /**
     * Make single HTTP request
     */
    private function makeRequest(string $method, string $url, array $data, array $headers): Response
    {
        $client = Http::timeout($this->timeout)
            ->withHeaders($headers);

        $response = match (strtoupper($method)) {
            'GET' => $client->get($url),
            'POST' => $client->post($url, $data),
            'PUT' => $client->put($url, $data),
            'DELETE' => $client->delete($url),
            default => throw new Exception("Unsupported HTTP method: {$method}")
        };

        // Don't throw on 401 errors - let the calling service handle token refresh
        if ($response->status() === 401) {
            return $response;
        }

        // Throw on other HTTP errors
        if ($response->failed()) {
            $response->throw();
        }

        return $response;
    }

    /**
     * Check if response indicates a temporary failure
     */
    private function isTemporaryFailure(?Response $response): bool
    {
        if (!$response) {
            return true; // Network error, probably temporary
        }

        $status = $response->status();
        
        // Retry on server errors and rate limiting
        return $status >= 500 || $status === 429;
    }
} 