<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * One 30-day meal plan booking.
 *
 * status:          pending (waiting for payment) · active · paused · stopped · cancelled
 * payment_status:  pending · paid · failed · refunded
 * A plan "with Sunday" (mon-sun) delivers every day; "without Sunday" (mon-sat) skips Sundays.
 * Approved pause requests skip those dates and push the end date back.
 */
class Subscription extends Model
{
    public const LENGTH_DAYS = 30;

    protected $fillable = [
        'reference', 'user_id', 'plan_id', 'plan_name', 'meals', 'meal_slots', 'schedule', 'cuisine', 'food_type',
        'start_date', 'end_date', 'name', 'phone', 'whatsapp', 'email', 'room_no', 'building', 'area', 'notes',
        'amount', 'discount', 'coupon_code', 'total', 'early_stop_rate', 'pay_method', 'payment_status', 'status',
        'stripe_session_id', 'paid_at',
    ];

    protected $casts = [
        'meal_slots' => 'array',
        'start_date' => 'date',
        'end_date'   => 'date',
        'paid_at'    => 'datetime',
    ];

    private ?array $pausedDates = null;

    // ---------- relations ----------
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function mealChanges()
    {
        return $this->hasMany(MealChange::class)->latest();
    }

    public function requests()
    {
        return $this->hasMany(SubscriptionRequest::class)->latest();
    }

    // ---------- scopes ----------
    /** Paid and running today or later. */
    public function scopeCurrent(Builder $q): Builder
    {
        return $q->whereIn('status', ['active', 'paused'])->whereDate('end_date', '>=', today());
    }

    /** Subscriptions that deliver on the given date (pauses are checked separately). */
    public function scopeRunningOn(Builder $q, CarbonInterface $date): Builder
    {
        $q->where('status', 'active')->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date);
        if ($date->isSunday()) {
            $q->where('schedule', 'mon-sun');
        }

        return $q;
    }

    public function scopeRenewalDue(Builder $q, int $days = 7): Builder
    {
        return $q->where('status', 'active')->whereBetween('end_date', [today(), today()->addDays($days)]);
    }

    // ---------- helpers ----------
    public static function newReference(): string
    {
        do {
            $ref = 'ARU-' . strtoupper(Str::random(8));
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }

    public static function endDateFor(CarbonInterface $start): Carbon
    {
        return Carbon::parse($start)->addDays(self::LENGTH_DAYS - 1);
    }

    public function getScheduleLabelAttribute(): string
    {
        return config('arusuvai.schedules')[$this->schedule]['label'] ?? $this->schedule;
    }

    public function getMealsLabelAttribute(): string
    {
        return collect($this->meal_slots ?? [])->map(fn ($s) => ucfirst($s))->implode(' + ');
    }

    /** Dates skipped because of approved pause requests (Y-m-d => true). */
    public function pausedDates(): array
    {
        if ($this->pausedDates !== null) {
            return $this->pausedDates;
        }
        $dates = [];
        foreach ($this->requests->where('type', 'pause')->where('status', 'approved') as $r) {
            $d = $r->from_date->copy();
            $to = ($r->to_date ?? $r->from_date)->copy();
            while ($d->lte($to)) {
                $dates[$d->toDateString()] = true;
                $d->addDay();
            }
        }

        return $this->pausedDates = $dates;
    }

    public function deliversOn(CarbonInterface $date): bool
    {
        $d = Carbon::parse($date)->startOfDay();

        return $d->betweenIncluded($this->start_date, $this->end_date)
            && ! ($this->schedule === 'mon-sat' && $d->isSunday())
            && ! isset($this->pausedDates()[$d->toDateString()]);
    }

    /** Number of delivery days between two dates (inclusive). */
    public function deliveryDaysBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        $n = 0;
        for ($d = Carbon::parse($from)->startOfDay(); $d->lte($to); $d->addDay()) {
            if ($this->deliversOn($d)) {
                $n++;
            }
        }

        return $n;
    }

    public function getTotalDeliveryDaysAttribute(): int
    {
        return $this->deliveryDaysBetween($this->start_date, $this->end_date);
    }

    /** Delivery days already served (before today). */
    public function getUsedDaysAttribute(): int
    {
        if (today()->lte($this->start_date)) {
            return 0;
        }

        return $this->deliveryDaysBetween($this->start_date, min(today()->subDay(), $this->end_date));
    }

    public function getDaysLeftAttribute(): int
    {
        return max(0, $this->total_delivery_days - $this->used_days);
    }

    public function getProgressAttribute(): int
    {
        return $this->total_delivery_days ? (int) round($this->used_days / $this->total_delivery_days * 100) : 0;
    }

    /** Refund if the plan stops before $date: total minus used days at the early-stop rate. */
    public function refundIfStoppedOn(CarbonInterface $date): int
    {
        $used = Carbon::parse($date)->lte($this->start_date) ? 0
            : $this->deliveryDaysBetween($this->start_date, Carbon::parse($date)->subDay());

        return max(0, $this->total - $used * $this->early_stop_rate);
    }

    /** Status shown to people: adds "expired" and "renew soon". */
    public function getDisplayStatusAttribute(): string
    {
        if (in_array($this->status, ['active', 'paused']) && $this->end_date->lt(today())) {
            return 'expired';
        }
        if ($this->status === 'active' && $this->end_date->lte(today()->addDays(7))) {
            return 'renew';
        }
        if ($this->status === 'pending' && $this->pay_method === 'cash') {
            return 'cash';
        }

        return $this->status;
    }

    public static function statusLabels(): array
    {
        return [
            'pending' => ['Awaiting payment', 'pill sky'],
            'cash' => ['Cash pending', 'pill sky'],
            'active' => ['Active', 'pill'],
            'renew' => ['Renew soon', 'pill gold'],
            'paused' => ['Paused', 'pill grey'],
            'stopped' => ['Stopped early', 'pill red'],
            'cancelled' => ['Cancelled', 'pill grey'],
            'expired' => ['Expired', 'pill grey'],
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabels()[$this->display_status][0] ?? ucfirst($this->status);
    }

    public function getStatusPillAttribute(): string
    {
        return self::statusLabels()[$this->display_status][1] ?? 'pill grey';
    }

    public function getAddressAttribute(): string
    {
        return trim(implode(', ', array_filter([$this->room_no ? 'Room ' . $this->room_no : null, $this->building, $this->area])), ', ');
    }

    /** Mark paid and active, record the payment, notify the customer. */
    public function markPaid(string $method, ?string $stripeSession = null, ?string $paymentIntent = null, ?string $note = null): void
    {
        if ($this->payment_status === 'paid') {
            return;
        }
        $this->update(['payment_status' => 'paid', 'status' => 'active', 'paid_at' => now()]);

        $payment = $this->payments()->where('status', 'pending')->where('method', $method)->first();
        $data = ['status' => 'succeeded', 'paid_at' => now(), 'stripe_session_id' => $stripeSession, 'stripe_payment_intent' => $paymentIntent, 'note' => $note];
        if ($payment) {
            $payment->update(array_filter($data, fn ($v) => $v !== null));
        } else {
            $payment = Payment::create($data + ['subscription_id' => $this->id, 'user_id' => $this->user_id, 'reference' => $this->reference, 'method' => $method, 'amount' => $this->total]);
        }

        if ($this->coupon_code) {
            Coupon::where('code', $this->coupon_code)->increment('used_count');
        }

        CustomerNotification::send($this->user_id, 'account', '💳', 'Payment received — AED ' . $this->total,
            'Your ' . $this->plan_name . ' is active from ' . $this->start_date->format('d M') . ' to ' . $this->end_date->format('d M Y') . '. Your invoice has been emailed to you.');

        $payment->sendInvoice();
    }
}
