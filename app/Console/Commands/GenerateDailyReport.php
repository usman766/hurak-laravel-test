<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Email;
use App\Models\Lead;
use App\Models\DailyReport;
use App\Services\EmailForwardingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Output\OutputInterface;

class GenerateDailyReport extends Command
{
    protected $signature = 'report:daily 
                            {--date= : Date for report (Y-m-d format)} 
                            {--today : Generate report for today instead of yesterday}
                            {--send : Send report to IT department}
                            {--format=text : Report format (text, json, html)}';
    
    protected $description = 'Generate daily report of email processing statistics';

    public function __construct(
        private readonly EmailForwardingService $emailForwardingService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $startTime = microtime(true);
        
        try {
            $date = $this->determineReportDate();
            $this->info("Generating daily report for: {$date->format('Y-m-d')}");

            // Get statistics with error handling
            $statistics = $this->generateStatistics($date);
            
            if (!$statistics) {
                $this->error('Failed to generate statistics');
                return Command::FAILURE;
            }

            // Create or update daily report record
            $report = $this->saveReportToDatabase($date, $statistics);
            
            if (!$report) {
                $this->error('Failed to save report to database');
                return Command::FAILURE;
            }

            // Generate report content
            $reportContent = $this->generateReportContent($date, $statistics);
            
            // Display report
            $this->displayReport($reportContent, $statistics);

            // Send report if requested
            if ($this->option('send')) {
                $this->sendReportToIT($reportContent, $date);
                $this->info('✓ Report sent to IT department');
            }

            $processingTime = round((microtime(true) - $startTime) * 1000, 2);
            $this->info("⏱ Report generation completed in {$processingTime}ms");

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $processingTime = round((microtime(true) - $startTime) * 1000, 2);
            
            Log::error('Failed to generate daily report', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'processing_time_ms' => $processingTime
            ]);
            
            $this->error("Failed to generate report: {$e->getMessage()}");
            $this->error("Processing time: {$processingTime}ms");
            
            return Command::FAILURE;
        }
    }

    /**
     * Determine the date for the report
     */
    private function determineReportDate(): Carbon
    {
        if ($this->option('date')) {
            return Carbon::parse($this->option('date'));
        }
        
        if ($this->option('today')) {
            return Carbon::today();
        }
        
        return Carbon::yesterday();
    }

    /**
     * Generate statistics for the given date
     */
    private function generateStatistics(Carbon $date): ?array
    {
        try {
            DB::beginTransaction();

            $statistics = [
                'zoho_tickets_created' => Email::where('type', 'issue')
                    ->whereDate('created_at', $date)
                    ->whereNotNull('zoho_ticket_id')
                    ->count(),

                'leads_created' => Lead::whereDate('created_at', $date)->count(),

                'emails_processed' => Email::whereDate('created_at', $date)
                    ->whereIn('status', ['processed', 'forwarded'])
                    ->count(),

                'emails_ignored' => Email::whereDate('created_at', $date)
                    ->where('status', 'ignored')
                    ->count(),

                'emails_failed' => Email::whereDate('created_at', $date)
                    ->where('status', 'failed')
                    ->count(),

                'email_type_breakdown' => Email::whereDate('created_at', $date)
                    ->selectRaw('type, count(*) as count')
                    ->groupBy('type')
                    ->pluck('count', 'type')
                    ->toArray(),

                'lead_status_breakdown' => Lead::whereDate('created_at', $date)
                    ->selectRaw('status, count(*) as count')
                    ->groupBy('status')
                    ->pluck('count', 'status')
                    ->toArray(),

                'recent_leads' => Lead::whereDate('created_at', $date)
                    ->with('timeline')
                    ->orderBy('created_at', 'desc')
                    ->limit(10)
                    ->get()
                    ->map(fn($lead) => [
                        'id' => $lead->id,
                        'email' => $lead->email,
                        'unique_id' => $lead->unique_id,
                        'status' => $lead->status,
                        'created_at' => $lead->created_at->format('Y-m-d H:i:s')
                    ])
                    ->toArray()
            ];

            DB::commit();
            return $statistics;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to generate statistics', [
                'date' => $date->format('Y-m-d'),
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Save report to database
     */
    private function saveReportToDatabase(Carbon $date, array $statistics): ?DailyReport
    {
        try {
            return DailyReport::updateOrCreate(
                ['report_date' => $date->format('Y-m-d')],
                [
                    'zoho_tickets_created' => $statistics['zoho_tickets_created'],
                    'leads_created' => $statistics['leads_created'],
                    'emails_processed' => $statistics['emails_processed'],
                    'emails_ignored' => $statistics['emails_ignored'],
                    'emails_failed' => $statistics['emails_failed'],
                    'report_data' => json_encode($statistics),
                    'generated_at' => now()
                ]
            );
        } catch (\Exception $e) {
            Log::error('Failed to save report to database', [
                'date' => $date->format('Y-m-d'),
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Generate report content
     */
    private function generateReportContent(Carbon $date, array $statistics): string
    {
        $format = $this->option('format');
        
        return match ($format) {
            'json' => $this->generateJsonReport($date, $statistics),
            'html' => $this->generateHtmlReport($date, $statistics),
            default => $this->generateTextReport($date, $statistics)
        };
    }

    /**
     * Generate text report
     */
    private function generateTextReport(Carbon $date, array $statistics): string
    {
        $content = "Daily Email Processing Report\n";
        $content .= "Date: {$date->format('Y-m-d')}\n";
        $content .= str_repeat("=", 50) . "\n\n";
        
        $content .= "Summary:\n";
        $content .= "- Zoho Desk Tickets Created: {$statistics['zoho_tickets_created']}\n";
        $content .= "- New Leads Created: {$statistics['leads_created']}\n";
        $content .= "- Total Emails Processed: {$statistics['emails_processed']}\n";
        $content .= "- Emails Ignored: {$statistics['emails_ignored']}\n";
        $content .= "- Emails Failed: {$statistics['emails_failed']}\n\n";

        // Email type breakdown
        if (!empty($statistics['email_type_breakdown'])) {
            $content .= "Email Type Breakdown:\n";
            foreach ($statistics['email_type_breakdown'] as $type => $count) {
                $content .= "- {$type}: {$count}\n";
            }
            $content .= "\n";
        }

        // Lead status breakdown
        if (!empty($statistics['lead_status_breakdown'])) {
            $content .= "Lead Status Breakdown:\n";
            foreach ($statistics['lead_status_breakdown'] as $status => $count) {
                $content .= "- {$status}: {$count}\n";
            }
            $content .= "\n";
        }

        // Recent leads
        if (!empty($statistics['recent_leads'])) {
            $content .= "Recent Leads Today:\n";
            foreach ($statistics['recent_leads'] as $lead) {
                $content .= "- {$lead['email']} ({$lead['unique_id']}) - {$lead['status']}\n";
            }
            $content .= "\n";
        }

        return $content;
    }

    /**
     * Generate JSON report
     */
    private function generateJsonReport(Carbon $date, array $statistics): string
    {
        return json_encode([
            'report_date' => $date->format('Y-m-d'),
            'generated_at' => now()->toISOString(),
            'statistics' => $statistics
        ], JSON_PRETTY_PRINT);
    }

    /**
     * Generate HTML report
     */
    private function generateHtmlReport(Carbon $date, array $statistics): string
    {
        $html = "<html><head><title>Daily Report - {$date->format('Y-m-d')}</title></head><body>";
        $html .= "<h1>Daily Email Processing Report</h1>";
        $html .= "<p><strong>Date:</strong> {$date->format('Y-m-d')}</p>";
        $html .= "<h2>Summary</h2>";
        $html .= "<ul>";
        $html .= "<li>Zoho Desk Tickets Created: {$statistics['zoho_tickets_created']}</li>";
        $html .= "<li>New Leads Created: {$statistics['leads_created']}</li>";
        $html .= "<li>Total Emails Processed: {$statistics['emails_processed']}</li>";
        $html .= "</ul>";
        $html .= "</body></html>";
        
        return $html;
    }

    /**
     * Display report in console
     */
    private function displayReport(string $content, array $statistics): void
    {
        $this->info("📊 Daily Report Summary:");
        $this->info("✓ Zoho Tickets: {$statistics['zoho_tickets_created']}");
        $this->info("✓ Leads Created: {$statistics['leads_created']}");
        $this->info("✓ Emails Processed: {$statistics['emails_processed']}");
        $this->info("⚠ Emails Ignored: {$statistics['emails_ignored']}");
        $this->info("✗ Emails Failed: {$statistics['emails_failed']}");
        
        if ($this->option('format') === 'text') {
            $this->line("\n" . $content);
        }
    }

    /**
     * Send report to IT department
     */
    private function sendReportToIT(string $content, Carbon $date): void
    {
        try {
            $subject = "Daily Email Processing Report - {$date->format('Y-m-d')}";
            
            // Create a dummy email object for forwarding
            $dummyEmail = (object) [
                'subject' => $subject,
                'body' => $content,
                'from_email' => 'system@hurak.com',
                'from_name' => 'Email Processing System',
                'received_at' => now()
            ];

            $this->emailForwardingService->forwardEmail($dummyEmail, 'it@hurak.com');
            
            Log::info('Daily report sent to IT department', [
                'date' => $date->format('Y-m-d'),
                'subject' => $subject
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send report to IT department', [
                'date' => $date->format('Y-m-d'),
                'error' => $e->getMessage()
            ]);
            
            $this->error("Failed to send report: {$e->getMessage()}");
        }
    }
} 