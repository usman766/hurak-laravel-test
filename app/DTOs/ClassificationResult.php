<?php

namespace App\DTOs;

class ClassificationResult
{
    public function __construct(
        public readonly string $type,
        public readonly array $keywordsFound,
        public readonly string $action,
        public readonly bool $shouldSave = true
    ) {}

    /**
     * Create classification for issue emails
     */
    public static function issue(array $keywords): self
    {
        return new self(
            type: 'issue',
            keywordsFound: $keywords,
            action: 'create_ticket'
        );
    }

    /**
     * Create classification for sales emails
     */
    public static function sales(array $keywords): self
    {
        return new self(
            type: 'sales',
            keywordsFound: $keywords,
            action: 'forward_and_create_lead'
        );
    }

    /**
     * Create classification for mixed emails
     */
    public static function mixed(array $keywords): self
    {
        return new self(
            type: 'mixed',
            keywordsFound: $keywords,
            action: 'forward_to_it'
        );
    }

    /**
     * Create classification for internal emails
     */
    public static function internal(): self
    {
        return new self(
            type: 'internal',
            keywordsFound: [],
            action: 'ignore',
            shouldSave: false
        );
    }

    /**
     * Create classification for irrelevant emails
     */
    public static function irrelevant(): self
    {
        return new self(
            type: 'irrelevant',
            keywordsFound: [],
            action: 'ignore',
            shouldSave: false
        );
    }

    /**
     * Check if email should be processed
     */
    public function shouldProcess(): bool
    {
        return $this->shouldSave && !empty($this->keywordsFound);
    }
} 