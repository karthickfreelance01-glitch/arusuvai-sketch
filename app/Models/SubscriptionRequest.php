<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionRequest extends Model
{
    protected $fillable = ['subscription_id', 'user_id', 'type', 'from_date', 'to_date', 'reason', 'refund_amount', 'status', 'admin_note'];

    protected $casts = ['from_date' => 'date', 'to_date' => 'date'];

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }
}
