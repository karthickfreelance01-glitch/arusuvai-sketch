<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Throwable;

/** One line of the printed "30 Days Monthly Mess Menu" (breakfast / lunch / dinner varieties). */
class MessMenuItem extends Model
{
    public const SLOTS = ['breakfast', 'lunch', 'dinner'];

    protected $fillable = ['slot', 'name', 'food_type', 'region', 'sort', 'active'];

    protected $casts = ['active' => 'boolean'];

    /** Active items grouped by slot, in menu-card order: ['breakfast' => [...], 'lunch' => [...], 'dinner' => [...]]. */
    public static function grouped(): array
    {
        $out = array_fill_keys(self::SLOTS, []);
        try {
            foreach (self::where('active', true)->orderBy('sort')->orderBy('id')->get() as $item) {
                if (isset($out[$item->slot])) {
                    $out[$item->slot][] = $item;
                }
            }
        } catch (Throwable $e) {
            // Table not created yet.
        }

        return $out;
    }
}
