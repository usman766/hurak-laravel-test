<?php

namespace App\Services;

use App\DTOs\EmailData;
use App\DTOs\ClassificationResult;
use App\DTOs\ProcessingResult;
use App\Models\Email;
use App\Models\Lead;
use App\Models\LeadTimeline;
use App\Services\EmailClassification\EmailClassifier;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Exception;

class EmailProcessingService
{
    public function __construct(
        private readonly ImapEmailService $imapService,
        private readonly ZohoDeskService $zohoDeskService,
        private readonly EmailForwardingService $emailForwardingService,
        private readonly EmailClassifier $emailClassifier
    ) {}

    /**
     * Process new emails from IMAP and classify them
     */
    public function processEmails(): array
    {
        $startTime = microtime(true);
        
        try {
            $rawEmails = $this->imapService->fetchNewEmails();
            $emailDataCollection = $this->convertToEmailDataObjects($rawEmails);
            
            $processed = 0;
            $ignored = 0;
            $errors = 0;
            $errorDetails = [];

            foreach ($emailDataCollection as $emailData) {
                try {
                    $result = $this->processEmailData($emailData);
                    
                    if ($result) {
                        $processed++;
                    } else {
                        $ignored++;
                    }
                    
                } catch (Exception $e) {
                    $errors++;
                    $errorDetail = [
                        'email' => $emailData->fromEmail,
                        'subject' => $emailData->subject,
                        'error' => $e->getMessage()
                    ];
                    $errorDetails[] = $errorDetail;
                    
                    Log::error('Error processing individual email', $errorDetail);
                }
            }

            $processingTime = round((microtime(true) - $startTime) * 1000, 2);

            $result = new ProcessingResult(
                totalFetched: count($emailDataCollection),
                processed: $processed,
                ignored: $ignored,
                errors: $errors,
                errorDetails: $errorDetails
            );

            Log::info('Batch email processing completed', [
                'result' => $result->toArray(),
                'processing_time_ms' => $processingTime
            ]);

            return $result->toArray();

        } catch (Exception $e) {
            Log::error('Batch email processing failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw new Exception("Email processing failed: {$e->getMessage()}", 0, $e);
        }
    }

    /**
     * Process a single email data object
     */
    public function processEmailData(EmailData $emailData): bool
    {
        try {
            // Check if already processed
            if ($this->isAlreadyProcessed($emailData)) {
                $this->markEmailAsSeen($emailData);
                return false;
            }

            // Classify the email
            $classification = $this->emailClassifier->classify($emailData);

            // Handle non-processable emails
            if (!$classification->shouldProcess()) {
                $this->handleIgnoredEmail($emailData, $classification);
                return false;
            }

            // Save email to database first
            $emailModel = $this->saveEmailToDatabase($emailData, $classification);

            // Process based on classification
            $success = $this->executeEmailAction($emailModel, $classification);

            if ($success) {
                $this->markEmailAsSeen($emailData);
                return true;
            }

            return false;

        } catch (Exception $e) {
            Log::error('Failed to process email', [
                'email' => $emailData->fromEmail,
                'subject' => $emailData->subject,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Convert raw email arrays to EmailData objects
     */
    private function convertToEmailDataObjects(array $rawEmails): array
    {
        return array_map(
            fn($rawEmail) => EmailData::fromArray($rawEmail),
            $rawEmails
        );
    }

    /**
     * Check if email is already processed
     */
    private function isAlreadyProcessed(EmailData $emailData): bool
    {
        return Email::where('message_id', $emailData->messageId)->exists();
    }

    /**
     * Handle ignored emails (internal or irrelevant)
     */
    private function handleIgnoredEmail(EmailData $emailData, ClassificationResult $classification): void
    {
        Log::info('Email ignored', [
            'type' => $classification->type,
            'from_email' => $emailData->fromEmail,
            'subject' => $emailData->subject
        ]);

        $this->markEmailAsSeen($emailData);
    }

    /**
     * Save email to database
     */
    private function saveEmailToDatabase(EmailData $emailData, ClassificationResult $classification): Email
    {
        return DB::transaction(function () use ($emailData, $classification) {
            return Email::create([
                'message_id' => $emailData->messageId,
                'from_email' => $emailData->fromEmail,
                'from_name' => $emailData->fromName,
                'subject' => $emailData->subject,
                'body' => $emailData->body,
                'received_at' => $emailData->receivedAt,
                'type' => $classification->type,
                'keywords_found' => json_encode($classification->keywordsFound),
                'status' => 'pending'
            ]);
        });
    }

    /**
     * Execute action based on email classification
     */
    private function executeEmailAction(Email $email, ClassificationResult $classification): bool
    {
        try {
            return match ($classification->action) {
                'create_ticket' => $this->handleIssueEmail($email),
                'forward_and_create_lead' => $this->handleSalesEmail($email),
                'forward_to_it' => $this->handleMixedEmail($email),
                default => throw new Exception("Unknown action: {$classification->action}")
            };
        } catch (Exception $e) {
            // Mark email as failed
            $email->update(['status' => 'failed']);
            throw $e;
        }
    }

    /**
     * Handle issue emails by creating Zoho tickets
     */
    private function handleIssueEmail(Email $email): bool
    {
        try {
            // Parse name for contact creation
            $nameParts = $this->parseFullName($email->from_name);

            $ticketData = [
                'subject' => $email->subject,
                'description' => "Issue reported by: {$email->from_name} <{$email->from_email}>\n\nSubject: {$email->subject}\n\nMessage:\n{$email->body}",
                'priority' => 'High',
                'contact' => [
                    'email' => $email->from_email,
                    'firstName' => $nameParts['firstName'],
                    'lastName' => $nameParts['lastName']
                ]
            ];

            $response = $this->zohoDeskService->createTicket($ticketData);

            $email->update([
                'status' => 'processed',
                'zoho_ticket_id' => $response['id'] ?? null
            ]);

            Log::info('Issue email processed successfully', [
                'email_id' => $email->id,
                'ticket_id' => $response['id'] ?? null
            ]);

            return true;

        } catch (Exception $e) {
            Log::error('Failed to handle issue email', [
                'email_id' => $email->id,
                'error' => $e->getMessage()
            ]);

            throw new Exception("Issue email processing failed: {$e->getMessage()}", 0, $e);
        }
    }

    /**
     * Handle sales emails by forwarding and creating leads
     */
    private function handleSalesEmail(Email $email): bool
    {
        try {
            // Forward email to sales
            $forwardingSuccess = $this->emailForwardingService->forwardEmail(
                $email,
                'sales@hurak.com',
                'New Sales Inquiry'
            );

            // Create or update lead
            $lead = $this->createOrUpdateLead($email);

            $email->update([
                'status' => $forwardingSuccess ? 'forwarded' : 'processed',
                'lead_id' => $lead->id
            ]);

            Log::info('Sales email processed successfully', [
                'email_id' => $email->id,
                'lead_id' => $lead->id,
                'forwarded' => $forwardingSuccess
            ]);

            return true;

        } catch (Exception $e) {
            Log::error('Failed to handle sales email', [
                'email_id' => $email->id,
                'error' => $e->getMessage()
            ]);

            throw new Exception("Sales email processing failed: {$e->getMessage()}", 0, $e);
        }
    }

    /**
     * Handle mixed emails by forwarding to IT
     */
    private function handleMixedEmail(Email $email): bool
    {
        try {
            $forwardingSuccess = $this->emailForwardingService->forwardEmail(
                $email,
                'it@hurak.com',
                'Mixed Email - Manual Review Required'
            );

            $email->update([
                'status' => $forwardingSuccess ? 'forwarded' : 'processed'
            ]);

            Log::info('Mixed email forwarded for manual review', [
                'email_id' => $email->id,
                'forwarded' => $forwardingSuccess
            ]);

            return true;

        } catch (Exception $e) {
            Log::error('Failed to handle mixed email', [
                'email_id' => $email->id,
                'error' => $e->getMessage()
            ]);

            throw new Exception("Mixed email processing failed: {$e->getMessage()}", 0, $e);
        }
    }

    /**
     * Create or update lead for sales emails
     */
    private function createOrUpdateLead(Email $email): Lead
    {
        return DB::transaction(function () use ($email) {
            // Check for existing lead
            $existingLead = Lead::where('email', $email->from_email)->first();

            if ($existingLead) {
                // Add to existing lead's timeline
                LeadTimeline::create([
                    'lead_id' => $existingLead->id,
                    'type' => 'email_received',
                    'description' => "Email received: {$email->subject}",
                    'email_id' => $email->id,
                    'timestamp' => $email->received_at
                ]);

                return $existingLead;
            }

            // Create new lead
            $lead = Lead::create([
                'unique_id' => $this->generateUniqueLeadId(),
                'email' => $email->from_email,
                'name' => $email->from_name ?: 'Unknown Customer',
                'status' => 'new'
            ]);

            // Add initial timeline entry
            LeadTimeline::create([
                'lead_id' => $lead->id,
                'type' => 'email_received',
                'content' => "Initial email received: {$email->subject}",
                'email_id' => $email->id,
                'timestamp' => $email->received_at
            ]);

            return $lead;
        });
    }

    /**
     * Generate unique lead ID
     */
    private function generateUniqueLeadId(): string
    {
        do {
            $uniqueId = 'LEAD-' . strtoupper(Str::random(8));
        } while (Lead::where('unique_id', $uniqueId)->exists());

        return $uniqueId;
    }

    /**
     * Parse full name into first and last name
     */
    private function parseFullName(?string $fullName): array
    {
        if (!$fullName) {
            return ['firstName' => 'Unknown', 'lastName' => 'Customer'];
        }

        $nameParts = explode(' ', trim($fullName), 2);
        
        return [
            'firstName' => $nameParts[0],
            'lastName' => $nameParts[1] ?? 'Customer'
        ];
    }

    /**
     * Mark email as seen in IMAP
     */
    private function markEmailAsSeen(EmailData $emailData): void
    {
        if ($emailData->hasMessageObject()) {
            $this->imapService->markEmailAsSeen($emailData->toArray());
        }
    }
}
