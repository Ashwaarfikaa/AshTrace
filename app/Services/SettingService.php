<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;

/**
 * Runtime configuration stored in the `system_settings` table.
 * Every value falls back to config/cargotrace.php (which reads .env),
 * so the application works before any admin has touched the settings page.
 */
class SettingService
{
    public const KEY_LOW = 'delay.low_hours';
    public const KEY_MEDIUM = 'delay.medium_hours';
    public const KEY_GROUP = 'delay.group_threshold_hours';

    /** @var array<string, string|null>|null */
    protected ?array $cache = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $this->load();

        return $this->cache[$key] ?? $default;
    }

    public function set(string $key, mixed $value, ?User $actor = null): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => (string) $value, 'updated_by' => $actor?->id]);
        $this->cache = null;
    }

    /**
     * Delay thresholds in hours.
     *  - low:    delay <= low           => LOW
     *  - medium: low < delay <= medium  => MEDIUM, above => HIGH
     *  - group:  group-specific SLA threshold; a delay >= group is an SLA breach (escalation + KPI).
     *
     * @return array{low:int, medium:int, group:int}
     */
    public function delayThresholds(): array
    {
        return [
            'low' => (int) $this->get(self::KEY_LOW, config('cargotrace.delay_thresholds.low')),
            'medium' => (int) $this->get(self::KEY_MEDIUM, config('cargotrace.delay_thresholds.medium')),
            'group' => (int) $this->get(self::KEY_GROUP, config('cargotrace.delay_thresholds.group_target')),
        ];
    }

    protected function load(): void
    {
        if ($this->cache === null) {
            $this->cache = Setting::query()->pluck('value', 'key')->all();
        }
    }
}
