<?php

namespace App\Models;

use App\Mail\InvoiceMail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class Payment extends Model
{
    protected $fillable = ['subscription_id', 'user_id', 'reference', 'method', 'amount', 'status', 'stripe_session_id', 'stripe_payment_intent', 'note', 'paid_at'];

    protected $casts = ['paid_at' => 'datetime'];

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getMethodLabelAttribute(): string
    {
        return ['stripe' => 'Card / Online', 'cash' => 'Cash', 'refund' => 'Refund'][$this->method] ?? ucfirst($this->method);
    }

    public function getStatusPillAttribute(): string
    {
        return ['succeeded' => 'pill', 'pending' => 'pill sky', 'failed' => 'pill grey', 'refunded' => 'pill red'][$this->status] ?? 'pill grey';
    }

    /** e.g. INV-2026-00042 */
    public function getInvoiceNumberAttribute(): string
    {
        return 'INV-' . ($this->paid_at ?? $this->created_at)->format('Y') . '-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /** Where the invoice goes: the booking email, else the account email. */
    public function invoiceEmail(): ?string
    {
        return $this->subscription?->email ?: $this->user?->email;
    }

    /** Email the invoice. Never breaks the payment flow: failures are logged. */
    public function sendInvoice(): bool
    {
        $to = $this->invoiceEmail();
        if (! $to || $this->status !== 'succeeded') {
            return false;
        }
        try {
            Mail::to($to)->send(new InvoiceMail($this->fresh(['subscription', 'user'])));

            return true;
        } catch (\Throwable $e) {
            Log::error('Invoice email failed for ' . $this->reference . ': ' . $e->getMessage());

            return false;
        }
    }
}
