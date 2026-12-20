<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DriverOrder extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    /** The auto-assign offer still waiting for an answer (at most one per order). */
    public function pendingOffer()
    {
        return $this->hasOne(RiderAssignmentAttempt::class, 'order_id', 'order_id')->where('status', 'offered');
    }

    public function driverLocation()
    {
        return $this->belongsTo(DriverLocation::class, 'driver_id', 'driver_id');
    }
}
