<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ImapEmailService;
use App\Services\EmailProcessingService;
use Illuminate\Support\Facades\Log;

class ProcessEmails extends Command
{
    protected $signature = 'emails:process';
    protected $description = 'Process new emails from IMAP and classify them';

    private $imapService;
    private $processingService;

    public function __construct(ImapEmailService $imapService, EmailProcessingService $processingService)
    {
        parent::__construct();
        $this->imapService = $imapService;
        $this->processingService = $processingService;
    }

    public function handle()
    {
        $this->info('Starting email processing...');

        try {
            $emails = $this->imapService->fetchNewEmails();
            
            if (empty($emails)) {
                $this->info('No new emails found.');
                return 0;
            }

            $this->info("Found " . count($emails) . " new emails to process.");

            $processed = 0;
            $errors = 0;

            foreach ($emails as $emailData) {
                try {
                    // Convert array to EmailData object
                    $emailDataObj = \App\DTOs\EmailData::fromArray($emailData);
                    $result = $this->processingService->processEmailData($emailDataObj);
                    if ($result) {
                        $processed++;
                        $this->info("Processed email from: {$emailData['from_email']}");
                    }
                } catch (\Exception $e) {
                    $errors++;
                    Log::error('Error processing email', [
                        'email' => $emailData['from_email'],
                        'error' => $e->getMessage()
                    ]);
                    $this->error("Error processing email from {$emailData['from_email']}: {$e->getMessage()}");
                }
            }

            $this->info("Processing complete. Processed: {$processed}, Errors: {$errors}");
            return 0;

        } catch (\Exception $e) {
            Log::error('Error in email processing command', ['error' => $e->getMessage()]);
            $this->error("Error: {$e->getMessage()}");
            return 1;
        }
    }
} 