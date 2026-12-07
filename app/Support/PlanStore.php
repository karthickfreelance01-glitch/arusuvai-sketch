<?php

namespace App\Support;

use App\Models\Plan;
use Illuminate\Support\Str;
use Throwable;

/**
 * Meal plans, managed from Admin → Plans & Prices and stored in the
 * `plans` table. Pages read them as an array keyed by the plan's key:
 *
 *   ['three' => ['name' => '3 Meals Plan', 'prices' => ['mon-sun' => 500, 'mon-sat' => 450], ...]]
 *
 * Until the database is migrated, the defaults in config/arusuvai.php are used.
 */
class PlanStore
{
    public const COLORS = ['turmeric' => 'Gold', 'leaf' => 'Green', 'sky' => 'Blue', 'chilli' => 'Red'];

    /** All plans keyed by key, in display order. */
    public static function all(): array
    {
        try {
            $rows = Plan::orderBy('sort')->orderBy('id')->get();
            if ($rows->isNotEmpty()) {
                return $rows->mapWithKeys(fn (Plan $p) => [$p->key => $p->toPlanArray()])->all();
            }
        } catch (Throwable $e) {
            // Database not ready yet (before php artisan migrate): fall back to config.
        }

        $plans = config('arusuvai.default_plans', []);
        uasort($plans, fn ($a, $b) => ($a['sort'] ?? 99) <=> ($b['sort'] ?? 99));

        return $plans;
    }

    /** Only the plans shown on the website. */
    public static function active(): array
    {
        return array_filter(self::all(), fn ($p) => $p['active'] ?? true);
    }

    public static function create(array $data): string
    {
        $key = self::newKey($data['name']);
        $data['sort'] ??= (int) Plan::max('sort') + 1;
        Plan::create(Plan::attributesFromArray($key, $data));
        self::refresh();

        return $key;
    }

    public static function update(string $key, array $data): void
    {
        $plan = Plan::where('key', $key)->firstOrFail();
        $data['sort'] ??= $plan->sort;
        $plan->update(Plan::attributesFromArray($key, $data));
        self::refresh();
    }

    public static function delete(string $key): void
    {
        Plan::where('key', $key)->delete();
        self::refresh();
    }

    public static function exists(string $key): bool
    {
        return Plan::where('key', $key)->exists();
    }

    public static function count(): int
    {
        return Plan::count();
    }

    /** Keep config('arusuvai.plans') in step for the rest of this request. */
    public static function refresh(): void
    {
        config(['arusuvai.plans' => self::all()]);
    }

    private static function newKey(string $name): string
    {
        $base = Str::slug($name) ?: 'plan';
        $key = $base;
        for ($i = 2; Plan::where('key', $key)->exists(); $i++) {
            $key = "$base-$i";
        }

        return $key;
    }
}
