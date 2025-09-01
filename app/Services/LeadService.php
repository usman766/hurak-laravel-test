<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadTimeline;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LeadService
{
    /**
     * Add a note to a lead
     */
    public function addNote(Lead $lead, string $note): LeadTimeline
    {
        return DB::transaction(function () use ($lead, $note) {
            return LeadTimeline::create([
                'lead_id' => $lead->id,
                'type' => 'note',
                'content' => $note,
                'timestamp' => now()
            ]);
        });
    }

    /**
     * Create a timeline entry
     */
    public function createTimelineEntry(Lead $lead, string $type, string $content): LeadTimeline
    {
        return DB::transaction(function () use ($lead, $type, $content) {
            return LeadTimeline::create([
                'lead_id' => $lead->id,
                'type' => $type,
                'content' => $content,
                'timestamp' => now()
            ]);
        });
    }

    /**
     * Delete a lead and its timeline
     */
    public function deleteLead(Lead $lead): void
    {
        DB::transaction(function () use ($lead) {
            $lead->timeline()->delete();
            $lead->delete();
        });
    }

    /**
     * Create or update lead from email
     */
    public function createOrUpdateLeadFromEmail(array $emailData): Lead
    {
        return DB::transaction(function () use ($emailData) {
            // Check for existing lead
            $existingLead = Lead::where('email', $emailData['from_email'])->first();

            if ($existingLead) {
                // Add to existing lead's timeline
                $this->createTimelineEntry(
                    $existingLead,
                    'email_received',
                    "Email received: {$emailData['subject']}"
                );

                return $existingLead;
            }

            // Create new lead
            $lead = Lead::create([
                'unique_id' => $this->generateUniqueLeadId(),
                'email' => $emailData['from_email'],
                'name' => $emailData['from_name'] ?: 'Unknown Customer',
                'status' => 'new'
            ]);

            // Add initial timeline entry
            $this->createTimelineEntry(
                $lead,
                'email_received',
                "Initial email received: {$emailData['subject']}"
            );

            return $lead;
        });
    }

    /**
     * Generate unique lead ID
     */
    private function generateUniqueLeadId(): string
    {
        do {
            $uniqueId = 'LEAD-' . strtoupper(\Illuminate\Support\Str::random(8));
        } while (Lead::where('unique_id', $uniqueId)->exists());

        return $uniqueId;
    }
} 