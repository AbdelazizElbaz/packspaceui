<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ApiKey extends Model
{
    use SoftDeletes;

    protected $table = 'api_keys';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'key',
        'role',
        'rate_limit_tier',
        'is_active',
        'created_by_user_id',
        'shared_with_users',
        'expires_at',
        'rotated_at',
        'revoked_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
        'rotated_at' => 'datetime',
        'revoked_at' => 'datetime',
        'shared_with_users' => 'json',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where('expires_at', '>', now());
    }

    public function scopeForTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // Methods
    public function isExpired()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function isRevoked()
    {
        return $this->revoked_at !== null;
    }

    public function revoke()
    {
        $this->update([
            'is_active' => false,
            'revoked_at' => now(),
        ]);
    }

    public function rotate()
    {
        $this->update([
            'is_active' => false,
            'rotated_at' => now(),
        ]);
    }
}
