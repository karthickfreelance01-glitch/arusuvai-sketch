<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'key', 'name', 'subtitle', 'meals', 'price_with_sunday', 'price_without_sunday',
        'early_stop', 'badge', 'icon', 'color', 'perks', 'featured', 'active', 'sort',
    ];

    protected $casts = [
        'perks'    => 'array',
        'featured' => 'boolean',
        'active'   => 'boolean',
    ];

    /** The array shape the views use: prices keyed by schedule (mon-sun / mon-sat). */
    public function toPlanArray(): array
    {
        return [
            'name'       => $this->name,
            'meals'      => (int) $this->meals,
            'subtitle'   => (string) $this->subtitle,
            'badge'      => (string) $this->badge,
            'color'      => $this->color,
            'icon'       => $this->icon ?: '🍛',
            'featured'   => $this->featured,
            'active'     => $this->active,
            'prices'     => ['mon-sun' => (int) $this->price_with_sunday, 'mon-sat' => (int) $this->price_without_sunday],
            'early_stop' => (int) $this->early_stop,
            'perks'      => $this->perks ?? [],
            'sort'       => (int) $this->sort,
        ];
    }

    /** Fill from the array shape used by the admin form and config. */
    public static function attributesFromArray(string $key, array $p): array
    {
        return [
            'key'                  => $key,
            'name'                 => $p['name'],
            'subtitle'             => $p['subtitle'] ?? null,
            'meals'                => $p['meals'],
            'price_with_sunday'    => $p['prices']['mon-sun'] ?? 0,
            'price_without_sunday' => $p['prices']['mon-sat'] ?? ($p['prices']['mon-sun'] ?? 0),
            'early_stop'           => $p['early_stop'] ?? 0,
            'badge'                => $p['badge'] ?? null,
            'icon'                 => $p['icon'] ?? null,
            'color'                => $p['color'] ?? 'leaf',
            'perks'                => array_values($p['perks'] ?? []),
            'featured'             => (bool) ($p['featured'] ?? false),
            'active'               => (bool) ($p['active'] ?? true),
            'sort'                 => (int) ($p['sort'] ?? 0),
        ];
    }
}
