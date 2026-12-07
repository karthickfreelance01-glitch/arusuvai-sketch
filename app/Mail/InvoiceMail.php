<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Invoice sent to the customer after a payment, with their login details. */
class InvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Arusuvai invoice ' . $this->payment->invoice_number . ' – ' . ($this->payment->subscription->plan_name ?? 'Meal plan'),
            replyTo: [new \Illuminate\Mail\Mailables\Address(config('mail.from.address'), config('arusuvai.brand.name'))],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invoice', text: 'emails.invoice-text', with: ['p' => $this->payment, 'sub' => $this->payment->subscription, 'user' => $this->payment->user, 'forEmail' => true]);
    }
}
