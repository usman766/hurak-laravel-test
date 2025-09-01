<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadResource extends JsonResource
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
            'unique_id' => $this->unique_id,
            'name' => $this->name,
            'email' => $this->email,
            'status' => $this->status,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            
            // Timeline with proper sorting
            'timeline' => $this->whenLoaded('timeline', function () {
                return LeadTimelineResource::collection(
                    $this->timeline->sortBy('timestamp')
                );
            }),
            
            // Statistics
            'stats' => [
                'total_emails' => $this->whenLoaded('timeline', function () {
                    return $this->timeline->where('type', 'email_received')->count();
                }),
                'total_notes' => $this->whenLoaded('timeline', function () {
                    return $this->timeline->where('type', 'note')->count();
                }),
                'days_since_created' => $this->created_at?->diffInDays(now()),
                'last_activity' => $this->whenLoaded('timeline', function () {
                    $lastActivity = $this->timeline->sortByDesc('timestamp')->first();
                    return $lastActivity ? $lastActivity->timestamp->diffForHumans() : null;
                }),
            ],
            
            // Meta information
            'meta' => [
                'status_color' => $this->getStatusColor(),
                'status_label' => $this->getStatusLabel(),
                'source_icon' => $this->getSourceIcon(),
                'is_new' => $this->status === 'new',
                'needs_attention' => $this->needsAttention(),
            ],
        ];
    }

    /**
     * Get status color for UI
     */
    private function getStatusColor(): string
    {
        return match($this->status) {
            'new' => 'blue',
            'contacted' => 'yellow',
            'qualified' => 'green',
            'converted' => 'emerald',
            'closed' => 'gray',
            default => 'gray'
        };
    }

    /**
     * Get human readable status label
     */
    private function getStatusLabel(): string
    {
        return match($this->status) {
            'new' => 'New Lead',
            'contacted' => 'Contacted',
            'qualified' => 'Qualified',
            'converted' => 'Converted',
            'closed' => 'Closed',
            default => ucfirst($this->status)
        };
    }

    /**
     * Get source icon
     */
    private function getSourceIcon(): string
    {
        return match($this->source) {
            'email' => 'mail',
            'web' => 'globe',
            'phone' => 'phone',
            'referral' => 'users',
            default => 'question'
        };
    }

    /**
     * Check if lead needs attention
     */
    private function needsAttention(): bool
    {
        if ($this->status === 'new') {
            return $this->created_at?->diffInDays(now()) > 2;
        }
        
        if ($this->status === 'contacted') {
            return $this->updated_at?->diffInDays(now()) > 7;
        }
        
        return false;
    }

    /**
     * Get additional data that should be returned with the resource array.
     */
    public function with(Request $request): array
    {
        return [
            // 'links' => [
            //     'self' => route('leads.show', ['lead' => $this->id]),
            // ],
        ];
    }
}
