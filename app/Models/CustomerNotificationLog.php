<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerNotificationLog extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'channels' => 'array',
        'sent_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
