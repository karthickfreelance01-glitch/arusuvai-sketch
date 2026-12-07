<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MealChange extends Model
{
    protected $fillable = ['subscription_id', 'user_id', 'type', 'date', 'slot', 'dish_id', 'building', 'room_no', 'note', 'status', 'admin_note'];

    protected $casts = ['date' => 'date'];

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function dish()
    {
        return $this->belongsTo(Dish::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return ['swap' => 'Swap meal', 'location' => 'Change location', 'skip' => 'Skip'][$this->type] ?? $this->type;
    }

    public function getSummaryAttribute(): string
    {
        $slot = $this->slot ? ucfirst($this->slot) : 'All meals';

        return match ($this->type) {
            'swap'     => $slot . ' → ' . ($this->dish->name ?? '—'),
            'location' => $slot . ' → ' . trim(($this->room_no ? 'Room ' . $this->room_no . ', ' : '') . $this->building, ', '),
            default    => 'Skip ' . strtolower($slot),
        };
    }
}
