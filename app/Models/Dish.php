<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dish extends Model
{
    protected $fillable = ['name', 'image', 'region', 'food_type', 'active'];

    protected $casts = ['active' => 'boolean'];

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class);
    }

    /** Full URL of the dish photo (uploads/… or a bundled image in assets/img). */
    public function getImageUrlAttribute(): string
    {
        $img = $this->image ?: 'dosa.jpg';

        return str_starts_with($img, 'uploads/') ? asset($img) : asset('assets/img/' . $img);
    }

    public function getRegionLabelAttribute(): string
    {
        return $this->region === 'KL' ? 'Kerala' : 'Tamil Nadu';
    }
}
