<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class ZohoOauthToken extends Model
{
    use HasFactory;

    protected $fillable = [
        'access_token',
        'refresh_token',
        'client_id',
        'client_secret',
        'org_id',
        'expires_at',
        'is_active'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'is_active' => 'boolean'
    ];

    /**
     * Get the active token
     */
    public static function getActiveToken()
    {
        return static::where('is_active', 1)->first();
    }

    /**
     * Check if token is expired
     */
    public function isExpired()
    {
        if (!$this->expires_at) {
            return false;
        }
        return $this->expires_at->isPast();
    }

    /**
     * Check if token needs refresh
     */
    public function needsRefresh()
    {
        if (!$this->expires_at) {
            return false;
        }
        // Refresh if expires within 5 minutes
        return $this->expires_at->subMinutes(5)->isPast();
    }

    /**
     * Update token data
     */
    public function updateTokenData($accessToken, $refreshToken = null, $expiresIn = null)
    {
        $this->access_token = $accessToken;
        
        if ($refreshToken) {
            $this->refresh_token = $refreshToken;
        }
        
        if ($expiresIn) {
            $this->expires_at = Carbon::now()->addSeconds($expiresIn);
        }
        
        $this->save();
    }

    /**
     * Deactivate all tokens
     */
    public static function deactivateAll()
    {
        static::where('is_active', true)->update(['is_active' => false]);
    }

    /**
     * Create or update active token
     */
    public static function createOrUpdateActive($data)
    {
        // Deactivate existing tokens
        static::deactivateAll();
        
        // Create new token
        return static::create([
            'access_token' => $data['access_token'],
            'refresh_token' => $data['refresh_token'],
            'client_id' => $data['client_id'],
            'client_secret' => $data['client_secret'],
            'org_id' => $data['org_id'] ?? null,
            'expires_at' => isset($data['expires_in']) ? Carbon::now()->addSeconds($data['expires_in']) : null,
            'is_active' => true
        ]);
    }
} 