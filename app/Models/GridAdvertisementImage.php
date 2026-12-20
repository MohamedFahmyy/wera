<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * One slide of a multi-image grid advertisement. Slide one is the parent's own
 * banner; these are the slides after it.
 */
class GridAdvertisementImage extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function advertisement(): BelongsTo
    {
        return $this->belongsTo(GridAdvertisement::class, 'grid_advertisement_id');
    }

    public function thumbnail(): Attribute
    {
        $thumbnail = asset('default/default.jpg');
        if ($this->banner && Storage::exists($this->banner)) {
            $thumbnail = Storage::url($this->banner);
        }

        return Attribute::make(get: fn () => $thumbnail);
    }

    public function mobileThumbnail(): Attribute
    {
        $thumbnail = null;
        if ($this->mobile_banner && Storage::exists($this->mobile_banner)) {
            $thumbnail = Storage::url($this->mobile_banner);
        }

        return Attribute::make(get: fn () => $thumbnail);
    }
}
