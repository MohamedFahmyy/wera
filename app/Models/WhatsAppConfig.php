<?php

namespace App\Models;

use App\Support\WhatsAppTemplates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Admin → 3rd Party Configuration → WhatsApp (WA-SendPilot). Single row.
 */
class WhatsAppConfig extends Model
{
    public const MODE_OFFICIAL = 'official';

    public const MODE_UNOFFICIAL = 'unofficial';

    public const CACHE_KEY = 'whatsapp_config';

    protected $table = 'whatsapp_configs';

    protected $guarded = ['id'];

    protected $casts = [
        'templates' => 'array',
        'enabled_messages' => 'array',
        'status' => 'boolean',
    ];

    /** The configured row (cached), or null when WhatsApp was never set up. */
    public static function current(): ?self
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => self::query()->first());
    }

    public function isOfficial(): bool
    {
        return $this->mode === self::MODE_OFFICIAL;
    }

    /** Template name saved for a message kind (see WhatsAppTemplates), or null. */
    public function template(string $kind): ?string
    {
        $name = trim((string) data_get($this->templates, $kind));

        return $name === '' ? null : $name;
    }

    /** Whether a message kind is switched on. The OTP has no switch, and a kind never saved counts as on. */
    public function messageEnabled(string $kind): bool
    {
        if (! in_array($kind, WhatsAppTemplates::toggleable(), true)) {
            return true;
        }

        return (bool) data_get($this->enabled_messages, $kind, true);
    }

    /** Ready to send: a key and an instance are saved. Manage Verification decides whether it is used. */
    public function isUsable(): bool
    {
        return filled($this->api_key) && filled($this->instance_id);
    }

    protected static function booted(): void
    {
        $forget = fn () => Cache::forget(self::CACHE_KEY);
        static::saved($forget);
        static::deleted($forget);
    }
}
