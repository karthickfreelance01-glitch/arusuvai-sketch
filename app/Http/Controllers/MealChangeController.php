<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use App\Models\MealChange;
use App\Support\Menu;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Customers swap a meal, change the delivery location or skip a day (1 day notice). */
class MealChangeController extends Controller
{
    /** Changes for tomorrow are accepted until this hour today. */
    public const CUTOFF_HOUR = 20;

    public function create(Request $request)
    {
        $sub = $request->user()->currentSubscription();
        $sub = $sub && in_array($sub->status, ['active', 'paused']) && $sub->end_date->gte(today()) ? $sub : null;

        $dates = [];
        $options = [];
        if ($sub) {
            for ($d = $this->firstAllowedDate(); count($dates) < 7 && $d->lte($sub->end_date); $d->addDay()) {
                if ($sub->deliversOn($d)) {
                    $dates[] = $d->copy();
                    foreach ($sub->meal_slots as $slot) {
                        $options[$d->toDateString()][$slot] = Menu::options($d, $slot);
                    }
                }
            }
        }

        return view('pages.meal-change', [
            'sub'      => $sub,
            'dates'    => $dates,
            'options'  => $options,
            'requests' => $sub ? $sub->mealChanges()->with('dish')->take(8)->get() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $sub = $request->user()->currentSubscription();
        abort_unless($sub && in_array($sub->status, ['active', 'paused']), 403);

        $data = $request->validate([
            'type'     => 'required|in:swap,location,skip',
            'date'     => 'required|date',
            'slot'     => 'required|string',
            'dish_id'  => 'required_if:type,swap|nullable|integer',
            'building' => 'required_if:type,location|nullable|string|max:190',
            'room_no'  => 'nullable|string|max:50',
            'note'     => 'nullable|string|max:500',
        ]);

        $date = Carbon::parse($data['date'])->startOfDay();
        if ($date->lt($this->firstAllowedDate()) || ! $sub->deliversOn($date)) {
            return back()->withErrors(['date' => __('Please choose a delivery day from tomorrow onwards (changes close at 8 PM).')])->withInput();
        }
        $slot = $data['slot'] === 'all' ? null : $data['slot'];
        if ($slot && ! in_array($slot, $sub->meal_slots ?? [])) {
            return back()->withErrors(['slot' => __('This meal is not part of your plan.')])->withInput();
        }
        if ($data['type'] === 'swap') {
            if (! $slot) {
                return back()->withErrors(['slot' => __('Choose which meal to swap.')])->withInput();
            }
            $allowed = collect(Menu::options($date, $slot))->pluck('id')->all();
            if (! in_array((int) $data['dish_id'], $allowed) || ! Dish::whereKey($data['dish_id'])->exists()) {
                return back()->withErrors(['dish_id' => __('Please choose a dish from the menu for that day.')])->withInput();
            }
        }

        MealChange::create([
            'subscription_id' => $sub->id,
            'user_id'         => $request->user()->id,
            'type'            => $data['type'],
            'date'            => $date,
            'slot'            => $slot,
            'dish_id'         => $data['type'] === 'swap' ? $data['dish_id'] : null,
            'building'        => $data['type'] === 'location' ? $data['building'] : null,
            'room_no'         => $data['type'] === 'location' ? ($data['room_no'] ?? null) : null,
            'note'            => $data['note'] ?? null,
        ]);

        return redirect()->route('meal-change')->with('status', __('Request sent! We will confirm your change shortly.'));
    }

    private function firstAllowedDate(): Carbon
    {
        return now()->hour >= self::CUTOFF_HOUR ? today()->addDays(2) : today()->addDay();
    }
}
