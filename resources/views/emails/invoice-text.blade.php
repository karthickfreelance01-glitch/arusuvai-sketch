@php $b = config('arusuvai.brand'); $paidAt = $p->paid_at ?? $p->created_at; @endphp
Hi {{ $sub->name ?? ($user->name ?? 'there') }},

Thank you! We have received your payment and your {{ $sub->plan_name ?? 'meal plan' }} is confirmed.

INVOICE {{ $p->invoice_number }}
Date: {{ $paidAt->format('d M Y, h:i A') }}
Booking reference: {{ $p->reference }}

Billed to: {{ $sub->name ?? ($user->name ?? '') }}
{{ $sub->phone ?? '' }}
{{ $sub->address ?? '' }}

{{ $sub->plan_name ?? 'Meal plan' }} – 30 days ({{ $sub ? $sub->schedule_label . ', ' . $sub->meals_label : '' }})
{{ $sub ? $sub->start_date->format('d M Y') . ' to ' . $sub->end_date->format('d M Y') : '' }}
Amount: AED {{ number_format($sub->amount ?? $p->amount, 2) }}
@if($sub && $sub->discount)
Discount{{ $sub->coupon_code ? ' (' . $sub->coupon_code . ')' : '' }}: - AED {{ number_format($sub->discount, 2) }}
@endif
Total paid: AED {{ number_format($p->amount, 2) }} ({{ $p->method === 'stripe' ? 'card / online' : 'cash' }})

YOUR ARUSUVAI ACCOUNT
@if($user)
Name: {{ $user->name }}
Login email: {{ $user->email }}
Password: the password you chose when you registered
Log in: {{ route('login') }}
@else
Create your account with {{ $sub->email ?? 'your email' }}: {{ route('register') }}
@endif

Questions? Payment & support: {{ $b['support'] }} · Delivery: {{ $b['delivery'] }}
{{ $b['name'] }}, {{ $b['address'] }}
