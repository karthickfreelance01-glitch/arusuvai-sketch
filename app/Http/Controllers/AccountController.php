<?php

namespace App\Http\Controllers;

use App\Models\MealChange;
use App\Models\SubscriptionRequest;
use App\Support\Menu;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Customer dashboard: overview, subscription, notifications, profile. */
class AccountController extends Controller
{
    public function overview(Request $request)
    {
        $user = $request->user();
        $sub = $user->currentSubscription();
        $today = today();

        $todayMeals = [];
        if ($sub && $sub->status === 'active' && $sub->deliversOn($today)) {
            $defaults = Menu::defaults(Menu::dayName($today));
            $changes = MealChange::with('dish')->where('subscription_id', $sub->id)->whereDate('date', $today)->where('status', 'approved')->get();
            foreach ($sub->meal_slots as $slot) {
                $swap = $changes->first(fn ($c) => $c->type === 'swap' && $c->slot === $slot);
                $skip = $changes->first(fn ($c) => $c->type === 'skip' && (! $c->slot || $c->slot === $slot));
                $todayMeals[$slot] = [
                    'dish'    => $swap?->dish ? ['name' => $swap->dish->name, 'image' => $swap->dish->image_url] : $defaults[$slot],
                    'skipped' => (bool) $skip,
                    'swapped' => (bool) $swap,
                ];
            }
        }

        return view('account.overview', [
            'user'       => $user,
            'sub'        => $sub,
            'todayMeals' => $todayMeals,
            'next'       => $sub ? $this->nextDelivery($sub) : null,
            'pendingChanges' => $sub ? $sub->mealChanges()->where('status', 'pending')->count() : 0,
            'unread'     => $user->customerNotifications()->whereNull('read_at')->take(4)->get(),
        ]);
    }

    public function subscription(Request $request)
    {
        $user = $request->user();
        $sub = $user->currentSubscription();

        return view('account.subscription', [
            'user'     => $user,
            'sub'      => $sub,
            'history'  => $user->subscriptions()->get(),
            'payments' => \App\Models\Payment::with('subscription')->where('user_id', $user->id)->latest()->get(),
            'requests' => $sub ? $sub->requests()->get() : collect(),
        ]);
    }

    public function storeRequest(Request $request)
    {
        $user = $request->user();
        $sub = $user->currentSubscription();
        abort_unless($sub && in_array($sub->status, ['active', 'paused']), 403);

        $data = $request->validate([
            'type'      => 'required|in:pause,stop',
            'from_date' => 'required|date|after:today',
            'to_date'   => 'required_if:type,pause|nullable|date|after_or_equal:from_date',
            'reason'    => 'nullable|string|max:500',
        ]);
        $from = Carbon::parse($data['from_date']);
        if ($from->gt($sub->end_date)) {
            return back()->withErrors(['from_date' => __('That date is after your plan ends.')])->withInput();
        }
        if ($sub->requests()->where('status', 'pending')->where('type', $data['type'])->exists()) {
            return back()->withErrors(['type' => __('You already have a request waiting for approval.')]);
        }

        SubscriptionRequest::create([
            'subscription_id' => $sub->id,
            'user_id'         => $user->id,
            'type'            => $data['type'],
            'from_date'       => $from,
            'to_date'         => $data['type'] === 'pause' ? Carbon::parse($data['to_date'])->min($sub->end_date) : null,
            'reason'          => $data['reason'] ?? null,
            'refund_amount'   => $data['type'] === 'stop' ? $sub->refundIfStoppedOn($from) : 0,
        ]);

        return back()->with('status', __('Request submitted. Our team will confirm on WhatsApp.'));
    }

    public function cancelRequest(Request $request, SubscriptionRequest $subscriptionRequest)
    {
        abort_unless($subscriptionRequest->user_id === $request->user()->id && $subscriptionRequest->status === 'pending', 403);
        $subscriptionRequest->delete();

        return back()->with('status', __('Request cancelled.'));
    }

    public function notifications(Request $request)
    {
        $user = $request->user();

        return view('account.notifications', [
            'user'  => $user,
            'items' => $user->customerNotifications()->take(100)->get(),
            'prefs' => $user->notify_prefs ?? ['whatsapp' => true, 'sms' => true, 'email' => true, 'offers' => true],
        ]);
    }

    public function markRead(Request $request)
    {
        $request->user()->customerNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', __('Marked all as read'));
    }

    public function savePrefs(Request $request)
    {
        $prefs = [];
        foreach (['whatsapp', 'sms', 'email', 'offers'] as $k) {
            $prefs[$k] = $request->boolean($k);
        }
        $request->user()->update(['notify_prefs' => $prefs]);

        return back()->with('status', __('Preferences saved'));
    }

    /** Printable invoice for one of the customer's own payments. */
    public function invoice(Request $request, \App\Models\Payment $payment)
    {
        abort_unless($payment->user_id === $request->user()->id && $payment->status === 'succeeded', 404);
        $payment->load(['subscription', 'user']);

        return view('emails.invoice', ['p' => $payment, 'sub' => $payment->subscription, 'user' => $payment->user]);
    }

    public function profile(Request $request)
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name'               => 'required|string|max:120',
            'email'              => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user->id)],
            'phone'              => 'nullable|string|max:20',
            'whatsapp'           => 'nullable|string|max:20',
            'birthday'           => 'nullable|date|before:today',
            'room_no'            => 'nullable|string|max:50',
            'building'           => 'nullable|string|max:190',
            'area'               => 'nullable|string|max:190',
            'morning_location'   => 'nullable|string|max:190',
            'dinner_location'    => 'nullable|string|max:190',
            'sunday_location'    => 'nullable|string|max:190',
            'food_prefs'         => 'nullable|array',
            'food_prefs.*'       => 'string|max:60',
            'preferred_language' => 'required|in:' . implode(',', array_keys(config('arusuvai.languages'))),
        ]);
        $data['food_prefs'] = array_values($data['food_prefs'] ?? []);
        $data['email'] = strtolower($data['email']);
        $user->update($data);
        session(['locale' => $user->preferred_language]);

        return back()->with('status', __('Profile saved'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password'         => ['required', 'confirmed', Password::min(8)],
        ]);
        $request->user()->update(['password' => $request->password]); // hashed by the model cast

        return back()->with('status', __('Password changed'));
    }

    private function nextDelivery($sub): ?array
    {
        if ($sub->status !== 'active') {
            return null;
        }
        $times = ['breakfast' => '06:30', 'lunch' => '12:00', 'dinner' => '19:30'];
        for ($d = now()->startOfDay(); $d->lte($sub->end_date); $d->addDay()) {
            if (! $sub->deliversOn($d)) {
                continue;
            }
            foreach (array_intersect(array_keys($times), $sub->meal_slots ?? []) as $slot) {
                $at = Carbon::parse($d->toDateString() . ' ' . $times[$slot]);
                if ($at->isFuture()) {
                    $dish = Menu::defaults(Menu::dayName($d))[$slot] ?? null;

                    return ['at' => $at, 'slot' => $slot, 'dish' => $dish['name'] ?? null];
                }
            }
        }

        return null;
    }
}
