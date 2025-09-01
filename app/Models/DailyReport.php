<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_date',
        'zoho_tickets_created',
        'leads_created',
        'emails_processed',
        'report_sent',
        'sent_at',
    ];

    protected $casts = [
        'report_date' => 'date',
        'sent_at' => 'datetime',
    ];
} 