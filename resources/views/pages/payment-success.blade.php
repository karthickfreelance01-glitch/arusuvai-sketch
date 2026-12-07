@extends('layouts.site')
@section('title', __('Booking confirmed'))
@php $b = config('arusuvai.brand'); @endphp
@section('content')
<section class="section kolam" style="padding-top:70px">
  <div class="container success-wrap">
    @if($status === 'pending')
      <div class="success-ico" style="background:var(--turmeric);color:var(--leaf-950)">⏳</div>
      <h1 style="font-size:clamp(38px,5vw,60px);color:var(--leaf-950)">{{ __('Payment is processing') }}</h1>
      <p class="muted" style="font-size:18px">{{ __('We will confirm your plan as soon as Stripe confirms the payment.') }}</p>
    @else
      <div class="success-ico">✓</div>
      <span class="eyebrow">{{ $status === 'cash' ? __('Registration received') : __('Payment successful') }}</span>
      <h1 style="font-size:clamp(38px,5vw,64px);color:var(--leaf-950);margin-top:12px">{{ __('Welcome to the Arusuvai family!') }}</h1>
      <p class="muted" style="font-size:18px">
        {{ $status === 'cash' ? __('Please pay at our office or call us. Your plan starts once the payment is received.') : __('Your 30 days meal plan is confirmed.') }}
      </p>
    @endif

    <div class="receipt">
      <div class="flex between wrap" style="margin-bottom:14px">
        <div><small class="muted" style="font-weight:700">{{ __('Booking reference') }}</small><div style="font-family:var(--f-display);font-size:28px;font-weight:700">{{ $sub->reference }}</div></div>
        <span class="{{ $sub->status_pill }}"><span class="dot"></span> {{ __($sub->status_label) }}</span>
      </div>
      <div class="calc-rows">
        <div><span>{{ __('Plan') }}</span><span>{{ __($sub->plan_name) }}</span></div>
        <div><span>{{ __('Days') }}</span><span>{{ __($sub->schedule_label) }}</span></div>
        <div><span>{{ __('Meals') }}</span><span>{{ $sub->meals_label }}</span></div>
        <div><span>{{ __('Start date') }}</span><span>{{ $sub->start_date->format('d M Y') }} → {{ $sub->end_date->format('d M Y') }}</span></div>
        <div><span>{{ __('Deliver to') }}</span><span>{{ $sub->address }}</span></div>
        @if($sub->discount)<div><span>{{ __('Discount') }} ({{ $sub->coupon_code }})</span><span>− AED {{ $sub->discount }}</span></div>@endif
        <div style="border:0"><span style="font-weight:800">{{ __('Total') }}</span><span style="font-family:var(--f-display);font-size:30px;color:var(--leaf-800)">AED {{ $sub->total }}</span></div>
      </div>
    </div>

    <div class="flex wrap" style="justify-content:center;margin-top:30px">
      @if($status === 'pending' && $sub->pay_method === 'stripe')
        <a href="{{ route('pay', $sub->reference) }}" class="btn btn-spice btn-lg">💳 {{ __('Pay now') }}</a>
      @endif
      <a href="{{ route('account.home') }}" class="btn btn-lg">{{ __('Go to my dashboard') }} <span class="arrow">→</span></a>
      <a href="https://wa.me/{{ $b['whatsapp'] }}?text={{ urlencode('Booking ' . $sub->reference) }}" class="btn btn-ghost btn-lg" target="_blank" rel="noopener">💬 WhatsApp</a>
    </div>
  </div>
</section>
@endsection
@push('scripts')
@if($status === 'paid')<script>window.addEventListener('load', () => setTimeout(confetti, 300));</script>@endif
@endpush
