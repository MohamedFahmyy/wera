<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiderAssignmentAttempt extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'expires_at' => 'datetime',
        'responded_at' => 'datetime',
        'distance_km' => 'float',
    ];

    /** What the rider app needs to show Accept / Reject with a countdown. */
    public function toOfferPayload(): array
    {
        return [
            'expires_at' => $this->expires_at?->toIso8601String(),
            // Seconds left by the server clock, so a wrong phone clock does not matter.
            'seconds_left' => $this->expires_at ? max(0, (int) now()->diffInSeconds($this->expires_at, false)) : 0,
            // The whole answer window, for the countdown bar.
            'total_seconds' => $this->expires_at && $this->created_at
                ? max(1, (int) $this->created_at->diffInSeconds($this->expires_at, false)) : null,
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }
}
