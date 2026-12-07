<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerNotification;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Support\PlanStore;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Admin → Subscribers: list, add (walk-in / cash), view, edit, change status, mark paid. */
class SubscriptionController extends Controller
{
    public const FILTERS = ['all' => 'All', 'active' => 'Active', 'renew' => 'Renew soon', 'pending' => 'Awaiting payment', 'paused' => 'Paused', 'stopped' => 'Stopped', 'expired' => 'Expired'];

    public function index(Request $request)
    {
        $filter = array_key_exists($request->query('status'), self::FILTERS) ? $request->query('status') : 'all';
        $q = trim((string) $request->query('q'));

        $query = Subscription::query()->latest();
        match ($filter) {
            'active'  => $query->where('status', 'active')->whereDate('end_date', '>=', today()),
            'renew'   => $query->renewalDue(),
            'pending' => $query->where('status', 'pending'),
            'paused'  => $query->where('status', 'paused'),
            'stopped' => $query->whereIn('status', ['stopped', 'cancelled']),
            'expired' => $query->whereIn('status', ['active', 'paused'])->whereDate('end_date', '<', today()),
            default   => null,
        };
        if ($q !== '') {
            $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")
                ->orWhere('reference', 'like', "%$q%")->orWhere('building', 'like', "%$q%")->orWhere('email', 'like', "%$q%"));
        }

        return view('admin.subscribers', [
            'subs'   => $query->paginate(20)->withQueryString(),
            'filter' => $filter,
            'q'      => $q,
            'counts' => [
                'active'  => Subscription::where('status', 'active')->whereDate('end_date', '>=', today())->count(),
                'renew'   => Subscription::renewalDue()->count(),
                'paused'  => Subscription::where('status', 'paused')->count(),
                'pending' => Subscription::where('status', 'pending')->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('admin.subscriber-form', ['sub' => null, 'plans' => PlanStore::all()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $plan = PlanStore::all()[$data['plan']];
        $amount = (int) $plan['prices'][$data['schedule']];
        $discount = min($amount, (int) ($data['discount'] ?? 0));
        $start = Carbon::parse($data['start_date']);
        $user = $data['email'] ? User::where('email', strtolower($data['email']))->first() : null;

        $sub = Subscription::create([
            'reference' => Subscription::newReference(),
            'user_id' => $user?->id,
            'plan_id' => Plan::where('key', $data['plan'])->value('id'),
            'plan_name' => $plan['name'],
            'meals' => $plan['meals'],
            'meal_slots' => array_values($data['meals']),
            'schedule' => $data['schedule'],
            'food_type' => $data['food_type'] ?? null,
            'start_date' => $start,
            'end_date' => Subscription::endDateFor($start),
            'name' => $data['name'], 'phone' => $data['phone'], 'whatsapp' => $data['whatsapp'] ?? null,
            'email' => $data['email'] ?? null, 'room_no' => $data['room_no'] ?? null,
            'building' => $data['building'], 'area' => $data['area'] ?? null, 'notes' => $data['notes'] ?? null,
            'amount' => $amount, 'discount' => $discount, 'total' => $amount - $discount,
            'early_stop_rate' => (int) $plan['early_stop'],
            'pay_method' => 'cash',
        ]);
        Payment::create(['subscription_id' => $sub->id, 'user_id' => $user?->id, 'reference' => $sub->reference, 'method' => 'cash', 'amount' => $sub->total, 'status' => 'pending']);
        if ($request->boolean('paid')) {
            $sub->markPaid('cash', note: 'Added by admin');
        }

        return redirect()->route('admin.subscribers.show', $sub)->with('status', __('Subscriber added'));
    }

    public function show(Subscription $subscription)
    {
        $subscription->load(['payments', 'mealChanges.dish', 'requests', 'user']);

        return view('admin.subscriber-show', ['sub' => $subscription]);
    }

    public function edit(Subscription $subscription)
    {
        return view('admin.subscriber-form', ['sub' => $subscription, 'plans' => PlanStore::all()]);
    }

    public function update(Request $request, Subscription $subscription)
    {
        $data = $this->validated($request, false);
        $subscription->update([
            'meal_slots' => array_values($data['meals']),
            'food_type' => $data['food_type'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'name' => $data['name'], 'phone' => $data['phone'], 'whatsapp' => $data['whatsapp'] ?? null,
            'email' => $data['email'] ?? null, 'room_no' => $data['room_no'] ?? null,
            'building' => $data['building'], 'area' => $data['area'] ?? null, 'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('admin.subscribers.show', $subscription)->with('status', __('Saved'));
    }

    public function status(Request $request, Subscription $subscription)
    {
        $data = $request->validate(['status' => 'required|in:active,paused,stopped,cancelled']);
        if ($data['status'] === 'active' && $subscription->payment_status !== 'paid') {
            return back()->withErrors(['status' => __('Mark the payment as received first.')]);
        }
        $subscription->update(['status' => $data['status']]);
        $labels = ['active' => 'is active again', 'paused' => 'is paused', 'stopped' => 'has been stopped', 'cancelled' => 'has been cancelled'];
        CustomerNotification::send($subscription->user_id, 'account', 'ℹ️', 'Your ' . $subscription->plan_name . ' ' . $labels[$data['status']], 'Reference ' . $subscription->reference);

        return back()->with('status', __('Status updated'));
    }

    public function markPaid(Request $request, Subscription $subscription)
    {
        $subscription->markPaid($subscription->pay_method === 'stripe' ? 'stripe' : 'cash', note: 'Marked paid by admin');

        return back()->with('status', __('Marked as paid'));
    }

    public function destroy(Subscription $subscription)
    {
        abort_if($subscription->payment_status === 'paid', 403, 'Paid subscriptions cannot be deleted. Cancel it instead.');
        $subscription->delete();

        return redirect()->route('admin.subscribers')->with('status', __('Booking deleted'));
    }

    private function validated(Request $request, bool $creating): array
    {
        $slots = array_keys(config('arusuvai.meal_slots'));
        $rules = [
            'meals'      => 'required|array|min:1',
            'meals.*'    => 'in:' . implode(',', $slots),
            'food_type'  => 'nullable|in:veg,nonveg',
            'start_date' => 'required|date',
            'name'       => 'required|string|max:120',
            'phone'      => 'required|string|max:20',
            'whatsapp'   => 'nullable|string|max:20',
            'email'      => 'nullable|email|max:190',
            'room_no'    => 'nullable|string|max:50',
            'building'   => 'required|string|max:190',
            'area'       => 'nullable|string|max:190',
            'notes'      => 'nullable|string|max:500',
        ];
        if ($creating) {
            $rules += [
                'plan'     => 'required|in:' . implode(',', array_keys(PlanStore::all())),
                'schedule' => 'required|in:' . implode(',', array_keys(config('arusuvai.schedules'))),
                'discount' => 'nullable|integer|min:0',
            ];
        } else {
            $rules['end_date'] = 'required|date|after_or_equal:start_date';
        }

        return $request->validate($rules);
    }
}
