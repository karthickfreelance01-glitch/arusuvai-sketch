<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = ['code', 'type', 'value', 'label', 'max_uses', 'used_count', 'valid_until', 'active'];

    protected $casts = ['active' => 'boolean', 'valid_until' => 'date'];

    public static function findValid(?string $code): ?self
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return null;
        }
        $c = static::where('code', $code)->first();

        return $c && $c->isUsable() ? $c : null;
    }

    public function isUsable(): bool
    {
        return $this->active
            && (! $this->valid_until || $this->valid_until->endOfDay()->isFuture())
            && (! $this->max_uses || $this->used_count < $this->max_uses);
    }

    public function discountFor(int $amount): int
    {
        return $this->type === 'percent'
            ? (int) round($amount * $this->value / 100)
            : (int) min($amount, $this->value);
    }

    /** Shape used by the booking page's JavaScript. */
    public static function forCheckout(): array
    {
        return static::all()->filter->isUsable()
            ->mapWithKeys(fn ($c) => [$c->code => ['type' => $c->type, 'value' => $c->value, 'label' => $c->label]])
            ->all();
    }
}
