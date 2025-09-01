<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadTimelineResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lead_id' => $this->lead_id,
            'type' => $this->type,
            'content' => $this->content,
            'timestamp' => $this->timestamp?->toISOString(),
            'human_time' => $this->timestamp?->diffForHumans(),
            
            // Conditional email data
            'email' => $this->whenLoaded('email', function () {
                return [
                    'id' => $this->email->id,
                    'subject' => $this->email->subject,
                    'from_email' => $this->email->from_email,
                    'from_name' => $this->email->from_name,
                ];
            }),
            
            // Meta information
            'meta' => [
                'icon' => $this->getTimelineIcon(),
                'color' => $this->getTimelineColor(),
                'is_system_generated' => in_array($this->type, ['email_received', 'status_changed']),
            ],
        ];
    }

    /**
     * Get timeline icon based on type
     */
    private function getTimelineIcon(): string
    {
        return match($this->type) {
            'email_received' => 'mail',
            'note' => 'note',
            'status_changed' => 'status',
            'contact_attempt' => 'phone',
            default => 'info'
        };
    }

    /**
     * Get timeline color based on type
     */
    private function getTimelineColor(): string
    {
        return match($this->type) {
            'email_received' => 'blue',
            'note' => 'green',
            'status_changed' => 'yellow',
            'contact_attempt' => 'purple',
            default => 'gray'
        };
    }
}
