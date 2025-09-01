<?php

namespace App\Contracts;

interface EmailProcessingServiceInterface
{
    /**
     * Process new emails from IMAP and classify them
     *
     * @return array Processing results with counts
     */
    public function processEmails(): array;

    /**
     * Process a single email and determine its type and actions
     *
     * @param array $emailData Raw email data from IMAP
     * @return bool Whether email was processed successfully
     */
    public function processEmail(array $emailData): bool;

    /**
     * Classify email based on keywords and sender domain
     *
     * @param string $subject Email subject
     * @param string $body Email body content
     * @param string $fromEmail Sender email address
     * @return array Classification result with type and keywords found
     */
    public function classifyEmail(string $subject, string $body, string $fromEmail): array;
} 