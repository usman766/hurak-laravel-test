<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Email extends Model
{
    use HasFactory;

    protected $fillable = [
        'message_id',
        'from_email',
        'from_name',
        'subject',
        'body',
        'received_at',
        'status',
        'type',
        'keywords_found',
        'forwarded_to',
        'zoho_ticket_id',
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'keywords_found' => 'array',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'from_email', 'email');
    }
} 