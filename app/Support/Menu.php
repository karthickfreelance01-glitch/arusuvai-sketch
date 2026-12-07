<?php

namespace App\Support;

use App\Models\MenuItem;
use Carbon\CarbonInterface;
use Throwable;

/**
 * The weekly menu from the menu_items table.
 *
 * week():  ['Monday' => ['breakfast' => [dish, dish…], 'lunch' => […], 'dinner' => […]], …]
 * Each dish: ['id', 'name', 'image', 'region', 'food_type', 'default']. The first dish of a slot is the default.
 */
class Menu
{
    private static ?array $week = null;

    public static function week(): array
    {
        if (self::$week !== null) {
            return self::$week;
        }
        $slots = array_keys(config('arusuvai.meal_slots'));
        $week = [];
        foreach (MenuItem::DAYS as $name) {
            $week[$name] = array_fill_keys($slots, []);
        }

        try {
            $items = MenuItem::with('dish')->whereHas('dish', fn ($q) => $q->where('active', true))
                ->orderBy('day')->orderByDesc('is_default')->orderBy('sort')->orderBy('id')->get();
            foreach ($items as $it) {
                $day = MenuItem::DAYS[$it->day] ?? null;
                if ($day && isset($week[$day][$it->slot])) {
                    $week[$day][$it->slot][] = [
                        'id'        => $it->dish->id,
                        'name'      => $it->dish->name,
                        'image'     => $it->dish->image_url,
                        'region'    => $it->dish->region,
                        'food_type' => $it->dish->food_type,
                        'default'   => $it->is_default,
                    ];
                }
            }
        } catch (Throwable $e) {
            // Database not migrated yet: empty menu.
        }

        return self::$week = $week;
    }

    /** Main dish per slot for a weekday name, e.g. ['breakfast' => dish|null, …]. */
    public static function defaults(string $dayName): array
    {
        return array_map(fn ($dishes) => $dishes[0] ?? null, self::week()[$dayName] ?? []);
    }

    public static function dayName(CarbonInterface $date): string
    {
        return MenuItem::DAYS[$date->dayOfWeekIso];
    }

    /** Dishes a customer can choose for a date and slot. */
    public static function options(CarbonInterface $date, string $slot): array
    {
        return self::week()[self::dayName($date)][$slot] ?? [];
    }
}
