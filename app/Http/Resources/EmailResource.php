<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmailResource extends JsonResource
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
            'message_id' => $this->message_id,
            'from_email' => $this->from_email,
            'from_name' => $this->from_name,
            'subject' => $this->subject,
            'body' => $this->when(
                $request->is('api/emails/*') && !$request->is('api/emails/stats') && !$request->is('api/emails/process'),
                $this->body
            ),
            'body_preview' => $this->when(
                $request->is('api/emails') && !$request->is('api/emails/*'),
                str($this->body)->limit(150)->toString()
            ),
            'type' => $this->type,
            'status' => $this->status,
            'keywords_found' => $this->keywords_found ?? [],
            'forwarded_to' => $this->forwarded_to,
            'received_at' => $this->received_at?->toISOString(),
            'processed_at' => $this->updated_at?->toISOString(),
            
            // Conditional relationships
            'lead' => $this->whenLoaded('lead', function () {
                return [
                    'id' => $this->lead->id,
                    'unique_id' => $this->lead->unique_id,
                    'name' => $this->lead->name,
                    'status' => $this->lead->status,
                ];
            }),
            
            'zoho_ticket_id' => $this->when($this->zoho_ticket_id, $this->zoho_ticket_id),
            
            // Meta information
            'meta' => [
                'is_processed' => in_array($this->status, ['processed', 'forwarded']),
                'has_keywords' => !empty($this->keywords_found ?? []),
                'processing_time' => $this->created_at?->diffForHumans($this->updated_at),
            ],
        ];
    }

    
}
