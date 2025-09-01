<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeadTimeline extends Model
{
    use HasFactory;

    protected $table = 'lead_timeline';

    protected $fillable = [
        'lead_id',
        'type',
        'subject',
        'content',
        'from_email',
        'to_email',
        'timestamp',
    ];

    protected $casts = [
        'timestamp' => 'datetime',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }
} 