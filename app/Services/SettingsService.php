<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Editable store settings backed by the `settings` table. The definitions below are the single
 * source of truth for keys, defaults and their public/private flag; anything not listed is ignored.
 * Values fall back to config so a fresh install works without any rows.
 */
class SettingsService
{
    private const CACHE_KEY = 'settings.all';

    /** @var array<string, mixed>|null per-request memo */
    private ?array $memo = null;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array<string, array{group: string, default: mixed, public: bool}>
     */
    public function definitions(): array
    {
        return [
            'store.name' => ['group' => 'store', 'default' => config('app.name'), 'public' => true],
            'store.tagline' => ['group' => 'store', 'default' => null, 'public' => true],
            'store.phone' => ['group' => 'store', 'default' => null, 'public' => true],
            'store.email' => ['group' => 'store', 'default' => null, 'public' => true],
            'store.address' => ['group' => 'store', 'default' => null, 'public' => true],
            'seo.description' => ['group' => 'seo', 'default' => 'Mua sắm trực tuyến: sản phẩm chọn lọc, giá rõ ràng, giao hàng nhanh.', 'public' => true],
            'shipping.flat_rate' => ['group' => 'shipping', 'default' => (int) config('shop.shipping.flat_rate'), 'public' => true],
            'shipping.free_threshold' => ['group' => 'shipping', 'default' => (int) config('shop.shipping.free_threshold'), 'public' => true],
        ];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $stored = $this->all();

        return array_key_exists($key, $stored) && $stored[$key] !== null && $stored[$key] !== ''
            ? $stored[$key]
            : ($this->definitions()[$key]['default'] ?? $default);
    }

    public function int(string $key): int
    {
        return (int) $this->get($key, 0);
    }

    /**
     * @param  array<string, mixed>  $values  key => new value (unknown keys are ignored)
     * @return int number of settings that actually changed
     */
    public function update(array $values, User $by): int
    {
        $definitions = $this->definitions();
        $changed = 0;

        DB::transaction(function () use ($values, $definitions, &$changed): void {
            foreach (array_intersect_key($values, $definitions) as $key => $value) {
                $value = is_string($value) ? trim($value) : $value;
                $value = $value === '' ? null : $value;
                [$group, $name] = explode('.', $key, 2);

                $row = Setting::where(['group' => $group, 'key' => $name])->first();
                $old = $row?->value;

                if ($old === $value || ($row === null && $value === null)) {
                    continue;
                }

                $row ??= new Setting(['group' => $group, 'key' => $name]);
                $row->forceFill(['value' => $value, 'is_public' => $definitions[$key]['public']])->save();

                $this->audit->record('settings_change', $row, ['key' => $key, 'value' => $old], ['key' => $key, 'value' => $value]);
                $changed++;
            }
        });

        $this->flush();

        return $changed;
    }

    public function flush(): void
    {
        $this->memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, mixed> */
    private function all(): array
    {
        return $this->memo ??= Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->get()
            ->mapWithKeys(fn (Setting $s) => ["{$s->group}.{$s->key}" => $s->value])->all());
    }
}
