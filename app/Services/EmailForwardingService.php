<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class EmailForwardingService
{
    public function forwardEmail($email, $forwardTo, $uniqueId = null)
    {
        try {
            $subject = $email->subject;
            if ($uniqueId) {
                $subject = "[{$uniqueId}] " . $subject;
            }

            $body = $this->formatForwardedEmail($email, $uniqueId);

            Mail::raw($body, function ($message) use ($forwardTo, $subject, $email) {
                $message->to($forwardTo)
                        ->subject($subject)
                        ->replyTo($email->from_email, $email->from_name);
            });

            Log::info('Email forwarded successfully', [
                'from' => $email->from_email,
                'to' => $forwardTo,
                'subject' => $subject
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to forward email', [
                'error' => $e->getMessage(),
                'from' => $email->from_email,
                'to' => $forwardTo
            ]);
            return false;
        }
    }

    private function formatForwardedEmail($email, $uniqueId = null)
    {
        $body = "Original Email Details:\n";
        $body .= "From: {$email->from_name} <{$email->from_email}>\n";
        $body .= "Subject: {$email->subject}\n";
        $body .= "Received: {$email->received_at}\n";
        
        if ($uniqueId) {
            $body .= "Lead ID: {$uniqueId}\n";
        }
        
        $body .= "\n" . str_repeat("=", 50) . "\n\n";
        $body .= $email->body;

        return $body;
    }
} 