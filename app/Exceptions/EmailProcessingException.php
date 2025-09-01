<?php

namespace App\Exceptions;

use Exception;

class EmailProcessingException extends Exception
{
    public function __construct(
        string $message,
        public readonly ?string $emailAddress = null,
        public readonly ?string $emailSubject = null,
        int $code = 0,
        ?Exception $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Get contextual data for logging
     */
    public function getContext(): array
    {
        return array_filter([
            'email_address' => $this->emailAddress,
            'email_subject' => $this->emailSubject,
            'message' => $this->getMessage(),
            'code' => $this->getCode(),
        ]);
    }
} 