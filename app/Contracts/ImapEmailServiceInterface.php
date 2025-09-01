<?php

namespace App\Contracts;

interface ImapEmailServiceInterface
{
    /**
     * Fetch new emails from IMAP server
     *
     * @return array Array of parsed email data
     */
    public function fetchNewEmails(): array;

    /**
     * Mark an email as seen/read
     *
     * @param array $emailData Email data containing message object
     * @return bool Success status
     */
    public function markEmailAsSeen(array $emailData): bool;
} 