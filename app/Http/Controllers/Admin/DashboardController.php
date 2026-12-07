<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MealChange;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionRequest;
use App\Models\User;
use App\Support\Menu;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $today = today();
        $revenue = fn (Carbon $from, Carbon $to) => (int) Payment::whereIn('status', ['succeeded', 'refunded'])->whereBetween('paid_at', [$from, $to])->sum('amount');

        // Last 12 months revenue
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $months[$m->format('M')] = $revenue($m->copy(), $m->copy()->endOfMonth());
        }
        $thisMonth = end($months);
        $lastMonth = prev($months);

        // Meals to cook today
        $running = Subscription::with('requests')->runningOn($today)->get()->filter(fn ($s) => $s->deliversOn($today));
        $slotCounts = array_fill_keys(array_keys(config('arusuvai.meal_slots')), 0);
        foreach ($running as $s) {
            foreach ($s->meal_slots ?? [] as $slot) {
                if (isset($slotCounts[$slot])) {
                    $slotCounts[$slot]++;
                }
            }
        }
        $skips = MealChange::whereDate('date', $today)->where('status', 'approved')->where('type', 'skip')->count();

        $current = Subscription::current()->get();
        $planMix = $current->groupBy('plan_name')->map->count()->sortDesc();
        $withSunday = $current->where('schedule', 'mon-sun')->count();

        $birthdays = User::whereNotNull('birthday')->get(['birthday'])->filter(function ($u) use ($today) {
            $b = $u->birthday->copy()->year($today->year);
            if ($b->lt($today)) {
                $b->addYear();
            }

            return $b->lte($today->copy()->addDays(7));
        })->count();

        return view('admin.overview', [
            'activeCount'    => $current->where('status', 'active')->count(),
            'newThisMonth'   => Subscription::where('payment_status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->count(),
            'months'         => $months,
            'thisMonth'      => $thisMonth,
            'lastMonth'      => $lastMonth ?: 0,
            'slotCounts'     => $slotCounts,
            'mealsToday'     => array_sum($slotCounts),
            'skipsToday'     => $skips,
            'menuToday'      => Menu::defaults(Menu::dayName($today)),
            'renewals'       => Subscription::renewalDue()->count(),
            'renewalsAmount' => (int) Subscription::renewalDue()->sum('total'),
            'planMix'        => $planMix,
            'currentCount'   => $current->count(),
            'withSundayPct'  => $current->count() ? round($withSunday / $current->count() * 100) : 0,
            'attention'      => [
                'changes'   => MealChange::where('status', 'pending')->count(),
                'requests'  => SubscriptionRequest::where('status', 'pending')->count(),
                'cash'      => Subscription::where('status', 'pending')->where('pay_method', 'cash')->count(),
                'birthdays' => $birthdays,
            ],
            'latest'         => Subscription::latest()->take(6)->get(),
        ]);
    }
}
