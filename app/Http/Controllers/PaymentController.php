<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\CustomerNotification;
use App\Models\Payment;
use App\Models\Subscription;
use App\Services\Stripe;
use App\Support\PlanStore;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Book Now → saves the subscription, then pays online with Stripe Checkout
 * or waits for a cash payment that the admin marks as paid.
 * Prices are always calculated here on the server.
 */
class PaymentController extends Controller
{
    public function create(Request $request)
    {
        return view('pages.book-now', [
            'plans'   => PlanStore::active(),
            'coupons' => Coupon::forCheckout(),
            'user'    => $request->user(),
        ]);
    }

    public function checkout(Request $request)
    {
        $plans = PlanStore::active();
        $slots = array_keys(config('arusuvai.meal_slots'));

        $data = $request->validate([
            'plan'       => 'required|in:' . implode(',', array_keys($plans)),
            'schedule'   => 'required|in:' . implode(',', array_keys(config('arusuvai.schedules'))),
            'meals'      => 'required|array|min:1',
            'meals.*'    => 'in:' . implode(',', $slots),
            'cuisine'    => 'nullable|in:mixed,tn,kl',
            'food_type'  => 'nullable|in:veg,nonveg',
            'start_date' => 'required|date|after:today',
            'name'       => 'required|string|max:120',
            'phone'      => 'required|string|max:20',
            'email'      => 'nullable|email|max:190',
            'whatsapp'   => 'nullable|string|max:20',
            'room_no'    => 'nullable|string|max:50',
            'building'   => 'required|string|max:190',
            'area'       => 'nullable|string|max:190',
            'notes'      => 'nullable|string|max:500',
            'pay_method' => 'required|in:stripe,cash',
            'coupon'     => 'nullable|string|max:30',
        ]);

        $plan = $plans[$data['plan']];
        $meals = array_values(array_unique($data['meals']));
        if (count($meals) !== (int) $plan['meals']) {
            return back()->withErrors(['meals' => __('Please select exactly') . ' ' . $plan['meals'] . ' ' . __('meals')])->withInput();
        }
        if (! isset($plan['prices'][$data['schedule']])) {
            return back()->withErrors(['schedule' => __('This plan is not available for the selected days.')])->withInput();
        }
        if ($data['pay_method'] === 'stripe' && ! Stripe::enabled()) {
            return back()->withErrors(['pay_method' => __('Online payment is not set up yet. Please choose cash.')])->withInput();
        }

        $amount = (int) $plan['prices'][$data['schedule']];
        $coupon = Coupon::findValid($data['coupon'] ?? null);
        if (! empty($data['coupon']) && ! $coupon) {
            return back()->withErrors(['coupon' => __('This coupon is not valid.')])->withInput();
        }
        $discount = $coupon ? $coupon->discountFor($amount) : 0;
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $user = $request->user();

        $sub = Subscription::create([
            'reference'       => Subscription::newReference(),
            'user_id'         => $user->id,
            'plan_id'         => \App\Models\Plan::where('key', $data['plan'])->value('id'),
            'plan_name'       => $plan['name'],
            'meals'           => $plan['meals'],
            'meal_slots'      => $meals,
            'schedule'        => $data['schedule'],
            'cuisine'         => $data['cuisine'] ?? null,
            'food_type'       => $data['food_type'] ?? null,
            'start_date'      => $start,
            'end_date'        => Subscription::endDateFor($start),
            'name'            => $data['name'],
            'phone'           => $data['phone'],
            'whatsapp'        => $data['whatsapp'] ?? null,
            'email'           => $data['email'] ?? $user->email,
            'room_no'         => $data['room_no'] ?? null,
            'building'        => $data['building'],
            'area'            => $data['area'] ?? null,
            'notes'           => $data['notes'] ?? null,
            'amount'          => $amount,
            'discount'        => $discount,
            'coupon_code'     => $coupon?->code,
            'total'           => $amount - $discount,
            'early_stop_rate' => (int) $plan['early_stop'],
            'pay_method'      => $data['pay_method'],
        ]);

        Payment::create([
            'subscription_id' => $sub->id, 'user_id' => $user->id, 'reference' => $sub->reference,
            'method' => $data['pay_method'], 'amount' => $sub->total, 'status' => 'pending',
        ]);

        // Remember the delivery details on the profile for next time
        $user->fill(array_filter([
            'phone' => $user->phone ?: $data['phone'],
            'whatsapp' => $user->whatsapp ?: ($data['whatsapp'] ?? null),
            'room_no' => $user->room_no ?: ($data['room_no'] ?? null),
            'building' => $user->building ?: $data['building'],
            'area' => $user->area ?: ($data['area'] ?? null),
        ]))->save();

        if ($data['pay_method'] === 'cash') {
            CustomerNotification::send($user->id, 'account', '🏪', 'Booking received — ' . $sub->reference,
                'Please pay AED ' . $sub->total . ' at our office. Your plan starts after payment.');

            return redirect()->route('payment.success', ['ref' => $sub->reference]);
        }

        return $this->redirectToStripe($sub);
    }

    /** Pay again for a booking that is still waiting for online payment. */
    public function pay(Request $request, string $reference)
    {
        $sub = Subscription::where('reference', $reference)->where('user_id', $request->user()->id)->firstOrFail();
        if ($sub->payment_status === 'paid') {
            return redirect()->route('account.subscription');
        }
        if (! Stripe::enabled()) {
            return back()->with('status', __('Online payment is not set up yet. Please pay at our office.'));
        }
        $sub->update(['pay_method' => 'stripe']);
        $sub->payments()->where('status', 'pending')->update(['method' => 'stripe']);

        return $this->redirectToStripe($sub);
    }

    private function redirectToStripe(Subscription $sub)
    {
        $payload = [
            'mode'                => 'payment',
            'success_url'         => route('payment.success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'          => route('payment.cancel', ['ref' => $sub->reference]),
            'client_reference_id' => $sub->reference,
            'line_items' => [[
                'quantity'   => 1,
                'price_data' => [
                    'currency'     => config('arusuvai.stripe.currency'),
                    'unit_amount'  => $sub->total * 100,
                    'product_data' => [
                        'name'        => 'Arusuvai – ' . $sub->plan_name . ' (30 days)',
                        'description' => $sub->schedule_label . ' · ' . $sub->meals_label . ' · starts ' . $sub->start_date->format('d M Y'),
                    ],
                ],
            ]],
            'metadata' => ['subscription_id' => $sub->id, 'reference' => $sub->reference],
        ];
        if ($sub->email) {
            $payload['customer_email'] = $sub->email;
        }

        try {
            $res = Stripe::createCheckout($payload);
        } catch (\Throwable $e) {
            Log::error('Stripe connection failed: ' . $e->getMessage());

            return redirect()->route('account.subscription')->with('status', __('Could not reach the payment gateway. Please try again.'));
        }
        if ($res->failed()) {
            Log::error('Stripe error', $res->json() ?? []);

            return redirect()->route('account.subscription')->with('status', $res->json('error.message') ?? __('Payment could not be started.'));
        }

        $sub->update(['stripe_session_id' => $res->json('id')]);
        $sub->payments()->where('status', 'pending')->update(['stripe_session_id' => $res->json('id')]);

        return redirect()->away($res->json('url'));
    }

    public function success(Request $request)
    {
        $user = $request->user();
        $sub = null;

        if ($sessionId = $request->query('session_id')) {
            $sub = Subscription::where('stripe_session_id', $sessionId)->where('user_id', $user->id)->first();
            if ($sub && $sub->payment_status !== 'paid' && Stripe::enabled()) {
                try {
                    $res = Stripe::getCheckout($sessionId);
                    if ($res->ok() && $res->json('payment_status') === 'paid') {
                        $sub->markPaid('stripe', $sessionId, $res->json('payment_intent'));
                    }
                } catch (\Throwable $e) {
                    Log::warning('Stripe verify failed: ' . $e->getMessage());
                }
            }
        } elseif ($ref = $request->query('ref')) {
            $sub = Subscription::where('reference', $ref)->where('user_id', $user->id)->first();
        }

        abort_unless($sub, 404);
        $sub->refresh();
        $status = $sub->payment_status === 'paid' ? 'paid' : ($sub->pay_method === 'cash' ? 'cash' : 'pending');

        return view('pages.payment-success', ['sub' => $sub, 'status' => $status]);
    }

    public function cancel(Request $request)
    {
        $sub = Subscription::where('reference', $request->query('ref'))->where('user_id', $request->user()->id)->first();

        return view('pages.payment-cancel', ['sub' => $sub]);
    }

    /** Stripe → POST /stripe/webhook (event: checkout.session.completed). Set STRIPE_WEBHOOK_SECRET in .env. */
    public function webhook(Request $request)
    {
        $secret = config('arusuvai.stripe.webhook_secret');
        $payload = $request->getContent();
        if (! $secret || ! Stripe::validSignature($payload, $request->header('Stripe-Signature'), $secret)) {
            return response('Invalid signature', 400);
        }
        $event = json_decode($payload, true);
        $obj = $event['data']['object'] ?? [];
        if (in_array($event['type'] ?? '', ['checkout.session.completed', 'checkout.session.async_payment_succeeded']) && ($obj['payment_status'] ?? '') === 'paid') {
            $sub = Subscription::where('stripe_session_id', $obj['id'] ?? '')->first()
                ?? Subscription::where('reference', $obj['client_reference_id'] ?? '')->first();
            $sub?->markPaid('stripe', $obj['id'] ?? null, $obj['payment_intent'] ?? null);
        }

        return response('ok');
    }
}
