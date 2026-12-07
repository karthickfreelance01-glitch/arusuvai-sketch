<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerNotification extends Model
{
    protected $fillable = ['user_id', 'type', 'icon', 'title', 'body', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Add a notification to a customer's dashboard (does nothing for guests). */
    public static function send(?int $userId, string $type, string $icon, string $title, ?string $body = null): void
    {
        if ($userId) {
            static::create(['user_id' => $userId, 'type' => $type, 'icon' => $icon, 'title' => $title, 'body' => $body]);
        }
    }
}
