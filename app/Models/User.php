<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'whatsapp',
        'birthday',
        'room_no',
        'building',
        'area',
        'morning_location',
        'dinner_location',
        'sunday_location',
        'food_prefs',
        'notify_prefs',
        'preferred_language',
        'password',
        'is_admin',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_admin' => 'boolean',
        'birthday' => 'date',
        'food_prefs' => 'array',
        'notify_prefs' => 'array',
    ];

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class)->latest('start_date');
    }

    public function customerNotifications()
    {
        return $this->hasMany(CustomerNotification::class)->latest();
    }

    /** The subscription to show on the dashboard: running now, else the next one, else the latest. */
    public function currentSubscription(): ?Subscription
    {
        return $this->subscriptions()->whereIn('status', ['active', 'paused'])->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->first()
            ?? $this->subscriptions()->whereIn('status', ['active', 'pending'])->whereDate('end_date', '>=', today())->reorder('start_date')->first()
            ?? $this->subscriptions()->first();
    }

    public function getInitialsAttribute(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'A';
    }
}
