<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerNotification;
use App\Models\MealChange;
use App\Models\Payment;
use App\Models\SubscriptionRequest;
use App\Services\Stripe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Admin → Requests: meal changes, pauses and early stops from customers. */
class RequestController extends Controller
{
    public function index(Request $request)
    {
        $show = $request->query('show') === 'all' ? 'all' : 'pending';
        $changes = MealChange::with(['subscription', 'dish'])->orderByRaw("status = 'pending' desc")->orderBy('date')->latest('id');
        $reqs = SubscriptionRequest::with('subscription')->orderByRaw("status = 'pending' desc")->latest();
        if ($show === 'pending') {
            $changes->where('status', 'pending');
            $reqs->where('status', 'pending');
        }

        return view('admin.requests', [
            'show'     => $show,
            'changes'  => $changes->take(200)->get(),
            'requests' => $reqs->take(100)->get(),
            'tomorrow' => MealChange::with(['subscription', 'dish'])->where('status', 'approved')->whereDate('date', today()->addDay())->get(),
        ]);
    }

    public function mealChange(Request $request, MealChange $mealChange, string $action)
    {
        abort_unless(in_array($action, ['approve', 'reject']) && $mealChange->status === 'pending', 400);
        $mealChange->update(['status' => $action === 'approve' ? 'approved' : 'rejected', 'admin_note' => $request->input('admin_note')]);
        CustomerNotification::send($mealChange->user_id, 'delivery', $action === 'approve' ? '🔄' : '⚠️',
            $action === 'approve' ? 'Meal change confirmed' : 'Meal change not possible',
            $mealChange->date->format('D d M') . ': ' . $mealChange->summary . ($request->filled('admin_note') ? ' — ' . $request->input('admin_note') : ''));

        return back()->with('status', $action === 'approve' ? __('Approved') : __('Rejected'));
    }

    public function subscriptionRequest(Request $request, SubscriptionRequest $subscriptionRequest, string $action)
    {
        abort_unless(in_array($action, ['approve', 'reject']) && $subscriptionRequest->status === 'pending', 400);
        $r = $subscriptionRequest;
        $sub = $r->subscription()->with('requests')->first();

        if ($action === 'reject') {
            $r->update(['status' => 'rejected', 'admin_note' => $request->input('admin_note')]);
            CustomerNotification::send($r->user_id, 'account', '⚠️', ucfirst($r->type) . ' request not approved', $request->input('admin_note'));

            return back()->with('status', __('Rejected'));
        }

        if ($r->type === 'pause') {
            // Days that would have been delivered are added to the end of the plan
            $missed = $sub->deliveryDaysBetween($r->from_date, $r->to_date ?? $r->from_date);
            $r->update(['status' => 'approved', 'admin_note' => $request->input('admin_note')]);
            $end = $sub->end_date->copy();
            for ($added = 0; $added < $missed;) {
                $end->addDay();
                if (! ($sub->schedule === 'mon-sat' && $end->isSunday())) {
                    $added++;
                }
            }
            $sub->update(['end_date' => $end]);
            CustomerNotification::send($r->user_id, 'account', '⏸️', 'Pause confirmed',
                'No delivery ' . $r->from_date->format('d M') . ' – ' . ($r->to_date ?? $r->from_date)->format('d M') . '. Your plan now ends on ' . $end->format('d M Y') . '.');

            return back()->with('status', __('Pause approved'));
        }

        // Stop early: refund = total − used days × early-stop rate
        $refund = $sub->refundIfStoppedOn($r->from_date);
        $r->update(['status' => 'approved', 'refund_amount' => $refund, 'admin_note' => $request->input('admin_note')]);
        $sub->update(['status' => 'stopped', 'end_date' => $r->from_date->copy()->subDay()->max($sub->start_date)]);

        $note = 'Early stop refund';
        $paid = $sub->payments()->where('status', 'succeeded')->whereNotNull('stripe_payment_intent')->first();
        if ($refund > 0 && $paid && $request->boolean('stripe_refund') && Stripe::enabled()) {
            try {
                $res = Stripe::refund($paid->stripe_payment_intent, $refund);
                $note = $res->ok() ? 'Refunded to card via Stripe (' . $res->json('id') . ')' : 'Stripe refund failed: ' . $res->json('error.message');
            } catch (\Throwable $e) {
                Log::error('Stripe refund failed: ' . $e->getMessage());
                $note = 'Stripe refund failed — refund manually';
            }
        }
        if ($refund > 0) {
            Payment::create(['subscription_id' => $sub->id, 'user_id' => $sub->user_id, 'reference' => $sub->reference, 'method' => 'refund',
                'amount' => -$refund, 'status' => 'refunded', 'note' => $note, 'paid_at' => now()]);
        }
        CustomerNotification::send($r->user_id, 'account', '⏹️', 'Early stop confirmed',
            'Last delivery ' . $sub->end_date->format('d M') . '. Refund: AED ' . $refund . '.');

        return back()->with('status', __('Early stop approved') . ' · AED ' . $refund . ' · ' . $note);
    }
}
