<?php

namespace App\DTOs;

class ProcessingResult
{
    public function __construct(
        public readonly int $totalFetched,
        public readonly int $processed,
        public readonly int $ignored,
        public readonly int $errors,
        public readonly array $errorDetails = []
    ) {}

    /**
     * Create empty result
     */
    public static function empty(): self
    {
        return new self(0, 0, 0, 0);
    }

    /**
     * Convert to array for API responses
     */
    public function toArray(): array
    {
        return [
            'total_fetched' => $this->totalFetched,
            'processed' => $this->processed,
            'ignored' => $this->ignored,
            'errors' => $this->errors,
            'success_rate' => $this->getSuccessRate(),
        ];
    }

    /**
     * Calculate success rate percentage
     */
    public function getSuccessRate(): float
    {
        if ($this->totalFetched === 0) {
            return 100.0;
        }

        return round(($this->processed / $this->totalFetched) * 100, 2);
    }

    /**
     * Check if processing was successful
     */
    public function isSuccessful(): bool
    {
        return $this->errors === 0 && $this->processed > 0;
    }
} 