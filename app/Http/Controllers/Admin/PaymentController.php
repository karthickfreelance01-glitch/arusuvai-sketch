<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Http\Request;

/** Admin → Payments: every payment and refund, cash collection, CSV export. */
class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['succeeded', 'pending', 'refunded', 'failed']) ? $request->query('status') : null;
        $q = Payment::with('subscription')->latest();
        if ($status) {
            $q->where('status', $status);
        }
        $month = [now()->startOfMonth(), now()->endOfMonth()];

        return view('admin.payments', [
            'payments'  => $q->paginate(25)->withQueryString(),
            'status'    => $status,
            'collected' => (int) Payment::where('status', 'succeeded')->whereBetween('paid_at', $month)->sum('amount'),
            'count'     => Payment::where('status', 'succeeded')->whereBetween('paid_at', $month)->count(),
            'online'    => (int) Payment::where('status', 'succeeded')->where('method', 'stripe')->whereBetween('paid_at', $month)->sum('amount'),
            'cashPending' => (int) Payment::where('status', 'pending')->where('method', 'cash')->sum('amount'),
            'cashCount' => Payment::where('status', 'pending')->where('method', 'cash')->count(),
            'refunds'   => (int) -Payment::where('status', 'refunded')->whereBetween('paid_at', $month)->sum('amount'),
            'discounts' => (int) Subscription::where('payment_status', 'paid')->whereBetween('paid_at', $month)->sum('discount'),
        ]);
    }

    public function markPaid(Payment $payment)
    {
        abort_unless($payment->status === 'pending', 400);
        if ($payment->subscription) {
            $payment->subscription->markPaid($payment->method, note: 'Marked paid by admin');
        } else {
            $payment->update(['status' => 'succeeded', 'paid_at' => now()]);
        }

        return back()->with('status', __('Marked as paid'));
    }

    public function invoice(Payment $payment)
    {
        abort_unless($payment->status === 'succeeded', 404);
        $payment->load(['subscription', 'user']);

        return view('emails.invoice', ['p' => $payment, 'sub' => $payment->subscription, 'user' => $payment->user]);
    }

    public function sendInvoice(Payment $payment)
    {
        $to = $payment->invoiceEmail();
        if (! $to) {
            return back()->withErrors(['email' => __('This customer has no email address.')]);
        }

        return $payment->sendInvoice()
            ? back()->with('status', __('Invoice sent to') . ' ' . $to)
            : back()->withErrors(['email' => __('The invoice email could not be sent. Check the mail settings (MAIL_*) in .env.')]);
    }

    public function export()
    {
        $rows = Payment::with('subscription')->latest()->get();
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['Date', 'Reference', 'Customer', 'Phone', 'Plan', 'Method', 'Amount (AED)', 'Status', 'Note']);
        foreach ($rows as $p) {
            fputcsv($out, [
                optional($p->paid_at ?? $p->created_at)->format('Y-m-d H:i'), $p->reference, $p->subscription->name ?? '', $p->subscription->phone ?? '',
                $p->subscription->plan_name ?? '', $p->method, $p->amount, $p->status, $p->note,
            ]);
        }
        rewind($out);

        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="arusuvai-payments-' . now()->format('Y-m-d') . '.csv"',
        ]);
    }
}
