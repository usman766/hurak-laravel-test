<?php

namespace App\Exceptions;

use Exception;

class ZohoDeskException extends Exception
{
    public function __construct(
        string $message,
        public readonly ?int $statusCode = null,
        public readonly ?array $responseData = null,
        int $code = 0,
        ?Exception $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Check if error is retryable
     */
    public function isRetryable(): bool
    {
        // Retry on server errors and rate limiting
        return $this->statusCode >= 500 || $this->statusCode === 429;
    }

    /**
     * Get contextual data for logging
     */
    public function getContext(): array
    {
        return array_filter([
            'status_code' => $this->statusCode,
            'response_data' => $this->responseData,
            'message' => $this->getMessage(),
            'is_retryable' => $this->isRetryable(),
        ]);
    }
} 