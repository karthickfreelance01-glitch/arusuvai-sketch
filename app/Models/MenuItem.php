<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    protected $fillable = ['day', 'slot', 'dish_id', 'is_default', 'sort'];

    protected $casts = ['is_default' => 'boolean'];

    public function dish()
    {
        return $this->belongsTo(Dish::class);
    }
}
