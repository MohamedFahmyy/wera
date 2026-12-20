<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class FlashSale extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    /**
     * Get the products for the flash sale.
     */
    public function products()
    {
        return $this->belongsToMany(Product::class, 'flash_sale_products')->withPivot('price', 'quantity', 'discount', 'sale_quantity');
    }

    /**
     * Get the media record associated with the model.
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /**
     * Create a thumbnail for the media, with a default image if none is present.
     */
    public function thumbnail(): Attribute
    {
        $thumbnail = asset('default/default.jpg');
        if ($this->media && Storage::exists($this->media->src)) {
            $thumbnail = Storage::url($this->media->src);
        }

        return new Attribute(
            get: fn () => $thumbnail
        );
    }

    public function scopeIsActive($query)
    {
        return $query->where('status', 1)->where(fn ($q) => self::whereLive($q))->latest('id');
    }

    /**
     * Running right now: started (start date + time) and not yet ended (end date + time).
     * The old check compared dates and times separately and OR-ed the times, so a sale
     * from 10:00 day 1 to 18:00 day 3 counted as live at 09:00 on day 1.
     * A missing start time means 00:00, a missing end time 23:59:59.
     */
    public static function whereLive($query, ?Carbon $at = null, string $table = 'flash_sales')
    {
        $at ??= Carbon::now();
        [$date, $time] = [$at->toDateString(), $at->toTimeString()];

        return $query
            ->where(fn ($q) => $q->where("{$table}.start_date", '<', $date)
                ->orWhere(fn ($q) => $q->where("{$table}.start_date", $date)->whereRaw("coalesce({$table}.start_time, '00:00:00') <= ?", [$time])))
            ->where(fn ($q) => $q->where("{$table}.end_date", '>', $date)
                ->orWhere(fn ($q) => $q->where("{$table}.end_date", $date)->whereRaw("coalesce({$table}.end_time, '23:59:59') >= ?", [$time])));
    }

    /** Same condition as whereLive(), for hand-written SQL (uses the database clock). */
    public static function liveSql(string $table = 'flash_sales'): string
    {
        return "({$table}.start_date < CURDATE() OR ({$table}.start_date = CURDATE() AND coalesce({$table}.start_time, '00:00:00') <= CURTIME()))"
            ." AND ({$table}.end_date > CURDATE() OR ({$table}.end_date = CURDATE() AND coalesce({$table}.end_time, '23:59:59') >= CURTIME()))";
    }
}
