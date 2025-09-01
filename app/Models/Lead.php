<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use HasFactory;

    protected $fillable = [
        'unique_id',
        'email',
        'name',
        'status',
        'notes',
    ];

    public function timeline()
    {
        return $this->hasMany(LeadTimeline::class);
    }

    public function emails()
    {
        return $this->hasMany(Email::class, 'email', 'from_email');
    }

    public function generateUniqueId()
    {
        return 'LEAD-' . strtoupper(substr(md5($this->email . time()), 0, 8));
    }
} 