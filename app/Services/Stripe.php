<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Small wrapper around Stripe's REST API (no composer package needed). */
class Stripe
{
    public static function enabled(): bool
    {
        return (bool) config('arusuvai.stripe.secret');
    }

    private static function client()
    {
        return Http::withToken(config('arusuvai.stripe.secret'))
            ->withOptions(['verify' => filter_var(config('arusuvai.stripe.verify_ssl'), FILTER_VALIDATE_BOOLEAN)])
            ->asForm()
            ->timeout(30);
    }

    public static function createCheckout(array $payload): Response
    {
        return self::client()->post('https://api.stripe.com/v1/checkout/sessions', $payload);
    }

    public static function getCheckout(string $id): Response
    {
        return self::client()->get('https://api.stripe.com/v1/checkout/sessions/' . urlencode($id));
    }

    public static function refund(string $paymentIntent, int $amountAed): Response
    {
        return self::client()->post('https://api.stripe.com/v1/refunds', [
            'payment_intent' => $paymentIntent,
            'amount'         => $amountAed * 100,
        ]);
    }

    /** Check the Stripe-Signature header of a webhook. */
    public static function validSignature(string $payload, ?string $header, string $secret, int $tolerance = 300): bool
    {
        if (! $header) {
            return false;
        }
        $parts = [];
        foreach (explode(',', $header) as $kv) {
            [$k, $v] = array_pad(explode('=', trim($kv), 2), 2, '');
            $parts[$k][] = $v;
        }
        $t = (int) ($parts['t'][0] ?? 0);
        if (! $t || abs(time() - $t) > $tolerance) {
            return false;
        }
        $expected = hash_hmac('sha256', $t . '.' . $payload, $secret);
        foreach ($parts['v1'] ?? [] as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }
}
