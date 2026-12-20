<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Data for the admin Product Update page (admin/upgrade-notice), fetched from
 * the RazinSoft products server.
 *
 * Replaces the view that used to come from the joynala/maker package. The call
 * has a short timeout and a safe fallback so the page still renders when the
 * server is slow or unreachable.
 */
class ProductUpdateService
{
    private const BASE_URL = 'https://products.razinsoft.com';

    private const TIMEOUT = 8;

    /**
     * Latest released version and this licence's support status.
     *
     * @return array{version: string|null, has_update: bool, is_expired: bool, expired_at: string|null, diff: string|null, failed: bool}
     */
    public function updateInfo(): array
    {
        $data = null;

        try {
            $response = Http::timeout(self::TIMEOUT)
                ->acceptJson()
                ->post(self::BASE_URL.'/fetch-update/'.$this->productId(), [
                    'key' => $this->purchaseKey(),
                ]);

            $data = $response->successful() ? $response->json('data') : null;
        } catch (Throwable) {
        }

        $version = is_array($data) && ! empty($data['version']) ? (string) $data['version'] : null;

        return [
            'version' => $version,
            'has_update' => $version !== null && version_compare($version, (string) config('app.version'), '>'),
            'is_expired' => (bool) ($data['is_expired'] ?? false),
            'expired_at' => $data['expired_at'] ?? null,
            'diff' => $data['diff'] ?? null,
            'failed' => ! is_array($data),
        ];
    }

    /**
     * Release notes shipped with the app in storage/change.json.
     *
     * @return array<int, array{version: string, date: string, notes: array<int, string>}>
     */
    public function changeLog(): array
    {
        $path = storage_path('change.json');

        if (! is_file($path)) {
            return [];
        }

        $logs = json_decode((string) file_get_contents($path), true);

        if (! is_array($logs)) {
            return [];
        }

        return collect($logs)
            ->filter(fn ($log) => is_array($log) && isset($log['version']))
            ->map(fn ($log) => [
                'version' => (string) $log['version'],
                'date' => (string) ($log['date'] ?? ''),
                'notes' => array_values(array_filter((array) ($log['notes'] ?? []), 'is_string')),
            ])
            ->values()
            ->all();
    }

    /**
     * Purchase key saved by the installer (3rd line of storage/racord.txt,
     * encrypted the same way the old joynala packages wrote it).
     */
    public function purchaseKey(): ?string
    {
        $path = storage_path('racord.txt');

        if (! is_file($path)) {
            return null;
        }

        $line = file($path)[2] ?? null;

        if (! $line) {
            return null;
        }

        $data = base64_decode(trim($line), true);
        if ($data === false) {
            return null;
        }

        $ivLength = openssl_cipher_iv_length('aes-256-cbc');
        $key = openssl_decrypt(substr($data, $ivLength), 'aes-256-cbc', 'Joynala', 0, substr($data, 0, $ivLength));

        return $key === false || $key === '' ? null : $key;
    }

    private function productId(): string
    {
        return (string) config('installer.productId');
    }

}
