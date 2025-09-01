<?php

namespace App\DTOs;

use Carbon\Carbon;

class EmailData
{
    public function __construct(
        public readonly string $messageId,
        public readonly string $fromEmail,
        public readonly ?string $fromName,
        public readonly string $subject,
        public readonly string $body,
        public readonly Carbon $receivedAt,
        public readonly ?object $messageObject = null
    ) {}

    /**
     * Create EmailData from raw array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            messageId: $data['message_id'],
            fromEmail: $data['from_email'],
            fromName: $data['from_name'] ?? null,
            subject: $data['subject'],
            body: $data['body'],
            receivedAt: Carbon::parse($data['received_at']),
            messageObject: $data['_message_object'] ?? null
        );
    }

    /**
     * Convert to array for database storage
     */
    public function toArray(): array
    {
        return [
            'message_id' => $this->messageId,
            'from_email' => $this->fromEmail,
            'from_name' => $this->fromName,
            'subject' => $this->subject,
            'body' => $this->body,
            'received_at' => $this->receivedAt,
        ];
    }

    /**
     * Check if email has message object for IMAP operations
     */
    public function hasMessageObject(): bool
    {
        return $this->messageObject !== null;
    }
} 