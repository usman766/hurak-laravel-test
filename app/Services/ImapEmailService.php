<?php

namespace App\Services;

use Webklex\IMAP\Facades\Client;
use Illuminate\Support\Facades\Log;

class ImapEmailService
{
    private $client;

    public function __construct()
    {
        $this->client = Client::account('default');
    }

    /**
     * Fetch new emails from IMAP server
     *
     * @return array Array of parsed email data
     */
    public function fetchNewEmails(): array
    {
        try {
            $this->client->connect();
            $folder = $this->client->getFolder('INBOX');
            $messages = $folder->messages()
            ->all()
            ->get()
            ->sortByDesc(function ($message) {
                return $message->date;
            })
            ->take(10);
            $processedEmails = [];

            foreach ($messages as $message) {
                $emailData = $this->parseEmail($message);
                if ($emailData) {
                    // Add the message object to emailData so we can mark it as seen later
                    $emailData['_message_object'] = $message;
                    $processedEmails[] = $emailData;
                }
            }

            $this->client->disconnect();
            
            return $processedEmails;
        } catch (\Exception $e) {
            Log::error('Error fetching emails from IMAP', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Parse email message into structured data
     *
     * @param mixed $message IMAP message object
     * @return array|null Parsed email data or null if invalid
     */
    private function parseEmail($message): ?array
    {
        try {
            $from = $message->getFrom();
            $subject = $message->getSubject();
            $body = $this->getEmailBody($message);
            $messageId = $message->getMessageId();
            $date = $message->getDate();
            
            // Handle date properly - it might be a string or Carbon instance
            $receivedAt = now()->format('Y-m-d H:i:s');
            if ($date) {
                if (is_string($date)) {
                    $receivedAt = $date;
                } elseif (method_exists($date, 'format')) {
                    $receivedAt = $date->format('Y-m-d H:i:s');
                } else {
                    $receivedAt = (string) $date;
                }
            }

            if (!$from || !$subject || !$body || !$messageId) {
                Log::warning('Incomplete email data', [
                    'from' => $from,
                    'subject' => $subject,
                    'has_body' => !empty($body),
                    'message_id' => $messageId
                ]);
                return null;
            }

            return [
                'message_id' => $messageId,
                'from_email' => $from->first()->mail,
                'from_name' => $from->first()->personal,
                'subject' => $subject,
                'body' => $body,
                'received_at' => $receivedAt
            ];
        } catch (\Exception $e) {
            Log::error('Error parsing email', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Extract email body content from message
     *
     * @param mixed $message IMAP message object
     * @return string Email body content
     */
    private function getEmailBody($message): string
    {
        $body = '';
        
        if ($message->hasTextBody()) {
            $body = $message->getTextBody();
        } elseif ($message->hasHTMLBody()) {
            $body = strip_tags($message->getHTMLBody());
        }

        return trim($body);
    }

    /**
     * Mark an email as seen/read
     *
     * @param array $emailData Email data containing message object
     * @return bool Success status
     */
    public function markEmailAsSeen(array $emailData): bool
    {
        try {
            if (isset($emailData['_message_object'])) {
                $emailData['_message_object']->setFlag(['Seen']);
                return true;
            }
        } catch (\Exception $e) {
            Log::error('Error marking email as seen', ['error' => $e->getMessage()]);
        }
        return false;
    }
} 