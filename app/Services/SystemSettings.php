<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Runtime settings editable by the super-admin (Admin → Settings).
 * A value saved in the system_settings table wins; otherwise the
 * config/nacvs.php value (from .env) is used.
 */
class SystemSettings
{
    /** setting key => config key that provides its default */
    public const KEYS = [
        'cert_prefix'            => 'nacvs.cert_prefix',
        'fraud_lookup_threshold' => 'nacvs.fraud_lookup_threshold',
        'max_bulk_records'       => 'nacvs.max_bulk_records',
        'public_checks_per_minute' => 'nacvs.public_checks_per_minute',
        'public_checks_per_hour'   => 'nacvs.public_checks_per_hour',
        'public_checks_per_day'    => 'nacvs.public_checks_per_day',
        'public_miss_limit'        => 'nacvs.public_miss_limit',
        'public_miss_wait_minutes' => 'nacvs.public_miss_wait_minutes',
        'fraud_reports_per_day'    => 'nacvs.fraud_reports_per_day',
    ];

    private const CACHE_KEY = 'nacvs.system_settings';

    public function get(string $key): mixed
    {
        $configKey = self::KEYS[$key] ?? throw new InvalidArgumentException("Unknown setting [{$key}]");

        return $this->stored()[$key] ?? config($configKey);
    }

    public function int(string $key): int
    {
        return (int) $this->get($key);
    }

    /** @param array<string, mixed> $values */
    public function save(array $values): void
    {
        foreach ($values as $key => $value) {
            if (!array_key_exists($key, self::KEYS)) {
                throw new InvalidArgumentException("Unknown setting [{$key}]");
            }
            SystemSetting::setValue($key, (string) $value, 'nacvs');
        }

        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return collect(self::KEYS)->keys()->mapWithKeys(fn ($key) => [$key => $this->get($key)])->all();
    }

    private function stored(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => SystemSetting::pluck('value', 'key')->all());
    }
}
