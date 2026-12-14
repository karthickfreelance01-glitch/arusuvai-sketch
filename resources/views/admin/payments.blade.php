@extends('layouts.dash', ['role' => 'admin'])
@section('title', __('Payments'))
@section('page_title', __('Payments'))
@section('page_sub', __('Online (Stripe) and cash'))
@php $live = \App\Services\Stripe::enabled(); $testMode = str_starts_with((string) config('arusuvai.stripe.secret'), 'sk_test_'); @endphp
@section('content')
@if ($errors->any())
  <div class="alert">⚠️ {{ $errors->first() }}</div>
@endif
<div class="card hero-card" style="padding:28px">
  <div class="flex between wrap" style="position:relative;z-index:1">
    <div><span class="stripe-badge">stripe</span><h2 style="margin-top:14px">AED {{ number_format($collected) }}</h2><p style="color:#b9cfe8;margin:0">{{ __('Collected this month') }} · {{ $count }} {{ __('payments') }}</p></div>
    <div class="flex wrap">
      <span class="pill {{ $live ? ($testMode ? 'gold' : '') : 'gold' }}"><span class="dot"></span> {{ $live ? ($testMode ? __('Stripe test mode') : __('Stripe connected')) : __('Online payment off — add STRIPE_SECRET in .env') }}</span>
      <a href="https://dashboard.stripe.com{{ $testMode ? '/test' : '' }}/payments" target="_blank" rel="noopener" class="btn btn-gold btn-sm">{{ __('Open Stripe') }} ↗</a>
    </div>
  </div>
</div>
<div class="dgrid g4">
  <div class="card kpi"><span class="ico">💳</span><div class="lbl">{{ __('Online this month') }}</div><div class="val">AED {{ number_format($online) }}</div><div class="delta">{{ $collected ? round($online / $collected * 100) : 0 }}% {{ __('of collected') }}</div></div>
  <a href="{{ route('admin.payments', ['status' => 'pending']) }}" class="card kpi" style="display:block"><span class="ico" style="background:var(--sky-100)">💵</span><div class="lbl">{{ __('Cash pending') }}</div><div class="val">AED {{ number_format($cashPending) }}</div><div class="delta down">{{ $cashCount }} {{ __('customers') }}</div></a>
  <a href="{{ route('admin.payments', ['status' => 'refunded']) }}" class="card kpi" style="display:block"><span class="ico" style="background:var(--chilli-100)">↩️</span><div class="lbl">{{ __('Refunds this month') }}</div><div class="val">AED {{ number_format($refunds) }}</div><div class="delta">{{ __('Early stops') }}</div></a>
  <a href="{{ route('admin.marketing') }}" class="card kpi" style="display:block"><span class="ico" style="background:var(--turmeric-100)">🎁</span><div class="lbl">{{ __('Discounts this month') }}</div><div class="val">AED {{ number_format($discounts) }}</div><div class="delta">{{ __('Coupons used') }}</div></a>
</div>
<div class="card">
  <div class="card-h wrap">
    <div class="tabs-link">
      @foreach([null => 'All', 'succeeded' => 'Succeeded', 'pending' => 'Pending', 'refunded' => 'Refunded', 'failed' => 'Failed'] as $k => $l)
        <a href="{{ route('admin.payments', array_filter(['status' => $k])) }}" class="{{ $status === ($k ?: null) ? 'on' : '' }}">{{ __($l) }}</a>
      @endforeach
    </div>
    <a href="{{ route('admin.payments.export') }}" class="btn btn-ghost btn-sm">📥 {{ __('Export CSV') }}</a>
  </div>
  @if($payments->isEmpty())
    <div class="empty-state"><div class="ico">💳</div><h3>{{ __('No payments yet') }}</h3><p class="muted">{{ __('Online and cash payments appear here.') }}</p></div>
  @else
  <div class="table-wrap">
    <table class="t">
      <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Method') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Date') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
      <tbody>
        @foreach($payments as $p)
          <tr>
            <td><code style="font-weight:700">{{ $p->reference }}</code></td>
            <td>@if($p->subscription)<a href="{{ route('admin.subscribers.show', $p->subscription) }}"><b>{{ $p->subscription->name }}</b></a><br><small class="muted">{{ $p->subscription->phone }}</small>@else — @endif</td>
            <td>{{ __($p->subscription->plan_name ?? '—') }}</td>
            <td>{{ __($p->method_label) }}@if($p->note)<br><small class="muted">{{ \Illuminate\Support\Str::limit($p->note, 40) }}</small>@endif</td>
            <td><b style="color:{{ $p->amount < 0 ? 'var(--chilli)' : 'inherit' }}">AED {{ $p->amount }}</b></td>
            <td class="muted">{{ ($p->paid_at ?? $p->created_at)->format('d M, H:i') }}</td>
            <td><span class="{{ $p->status_pill }}"><span class="dot"></span> {{ __(ucfirst($p->status)) }}</span></td>
            <td style="white-space:nowrap">@if($p->status === 'succeeded')<a href="{{ route('admin.payments.invoice', $p) }}" target="_blank" title="{{ __('Invoice') }}">🧾</a> <form method="POST" action="{{ route('admin.payments.invoice.send', $p) }}" class="inline-form">@csrf<button class="btn btn-ghost btn-xs" type="submit" title="{{ __('Email invoice') }}">✉️</button></form>@endif @if($p->status === 'pending' && $p->method === 'cash')<form method="POST" action="{{ route('admin.payments.paid', $p) }}" class="inline-form" data-confirm="{{ __('Mark AED :amount as received?', ['amount' => $p->amount]) }}">@csrf<button class="btn btn-xs" type="submit">{{ __('Mark paid') }}</button></form>@endif</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @include('partials.pager', ['p' => $payments])
  @endif
</div>
<div class="card">
  <div class="card-h"><h3>⚙️ {{ __('Stripe setup') }}</h3></div>
  <div class="dgrid g3" style="gap:16px">
    <div class="setrow" style="border:0"><span>🔑</span><div><b>STRIPE_SECRET</b><small>{{ __('Secret key in .env') }}</small></div><span class="pill {{ $live ? '' : 'gold' }}">{{ $live ? '✓' : '—' }}</span></div>
    <div class="setrow" style="border:0"><span>🔔</span><div><b>STRIPE_WEBHOOK_SECRET</b><small>{{ __('Webhook') }}: {{ route('stripe.webhook') }}</small></div><span class="pill {{ config('arusuvai.stripe.webhook_secret') ? '' : 'gold' }}">{{ config('arusuvai.stripe.webhook_secret') ? '✓' : __('Optional') }}</span></div>
    <div class="setrow" style="border:0"><span>🔒</span><div><b>{{ __('Server-side pricing') }}</b><small>{{ __('Amounts are calculated on the server') }}</small></div><span class="pill">✓</span></div>
  </div>
</div>
@endsection
@push('scripts')
<script>document.querySelectorAll('[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));</script>
@endpush
