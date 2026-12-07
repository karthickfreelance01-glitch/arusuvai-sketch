@extends('layouts.dash', ['role' => 'customer'])
@section('title', __('My Subscription'))
@section('page_title', __('My Subscription'))

@section('content')
@if ($errors->any())
  <div class="alert">⚠️ {{ $errors->first() }}</div>
@endif

@if(!$sub)
  <div class="card"><div class="empty-state">
    <div class="ico">📅</div><h3>{{ __('No subscription yet') }}</h3>
    <p class="muted">{{ __('Book a 30 days meal plan to get started.') }}</p>
    <a href="{{ route('book') }}" class="btn btn-spice">{{ __('Book a meal plan') }} →</a>
  </div></div>
@else
<div class="dgrid g21">
  <div class="card">
    <div class="card-h"><h3>{{ __('Current plan') }}</h3><span class="{{ $sub->status_pill }}"><span class="dot"></span> {{ __($sub->status_label) }}</span></div>
    <div class="dgrid g3" style="gap:16px">
      <div style="padding:18px;border-radius:18px;background:var(--leaf-50)"><small class="muted" style="font-weight:700">{{ __('Plan') }}</small><div style="font-family:var(--f-display);font-size:24px;font-weight:700">{{ __($sub->plan_name) }}</div><small class="muted">{{ $sub->meals_label }}</small></div>
      <div style="padding:18px;border-radius:18px;background:var(--turmeric-50)"><small class="muted" style="font-weight:700">{{ __('Days') }}</small><div style="font-family:var(--f-display);font-size:24px;font-weight:700">{{ __($sub->schedule_label) }}</div><small class="muted">{{ config('arusuvai.schedules')[$sub->schedule]['days'] ?? '' }} {{ __('days a week') }}</small></div>
      <div style="padding:18px;border-radius:18px;background:var(--chilli-100)"><small class="muted" style="font-weight:700">{{ $sub->payment_status === 'paid' ? __('Paid') : __('To pay') }}</small><div style="font-family:var(--f-display);font-size:24px;font-weight:700">AED {{ $sub->total }}</div><small class="muted">{{ $sub->pay_method === 'stripe' ? '💳 '.__('Online') : '🏪 '.__('Cash') }} · {{ $sub->reference }}</small></div>
    </div>
    <div style="margin-top:24px">
      <div class="flex between" style="font-weight:700;font-size:14px;margin-bottom:8px"><span>{{ $sub->start_date->format('d M Y') }}</span><span>{{ $sub->used_days }} / {{ $sub->total_delivery_days }} {{ __('days') }}</span><span>{{ $sub->end_date->format('d M Y') }}</span></div>
      <div class="progress" style="height:14px"><span style="width:{{ $sub->progress }}%"></span></div>
    </div>
    <dl class="kv" style="margin-top:22px">
      <dt>{{ __('Deliver to') }}</dt><dd>{{ $sub->address ?: '—' }}</dd>
      <dt>{{ __('Food type') }}</dt><dd>{{ $sub->food_type === 'nonveg' ? __('Non-Veg') : __('Vegetarian') }}</dd>
      @if($sub->notes)<dt>{{ __('Notes') }}</dt><dd>{{ $sub->notes }}</dd>@endif
    </dl>
    <div class="flex wrap" style="margin-top:24px">
      @if($sub->display_status === 'pending')
        <a href="{{ route('pay', $sub->reference) }}" class="btn btn-spice">💳 {{ __('Pay now') }}</a>
      @endif
      <a href="{{ route('book') }}?plan={{ $sub->plan->key ?? '' }}&schedule={{ $sub->schedule }}" class="btn {{ $sub->display_status === 'pending' ? 'btn-ghost' : 'btn-spice' }}">💳 {{ __('Renew for next month') }}</a>
      <a href="{{ route('book') }}" class="btn btn-ghost">⬆️ {{ __('Change plan') }}</a>
      @if(in_array($sub->status, ['active', 'paused']))<a href="{{ route('meal-change') }}" class="btn btn-ghost">🔄 {{ __('Change meal') }}</a>@endif
    </div>
  </div>
  <div class="card">
    <div class="card-h"><h3>{{ __('Delivery calendar') }}</h3></div>
    @include('account._calendar', ['sub' => $sub])
    <div class="legend" style="margin-top:14px"><span><i style="background:var(--leaf-100)"></i>{{ __('Delivered') }}</span><span><i style="background:var(--turmeric)"></i>{{ __('Today') }}</span><span><i style="background:#f1ece2"></i>{{ __('Off day') }}</span></div>
  </div>
</div>

<div class="dgrid g2">
  <div class="card" id="pause">
    <div class="card-h"><h3>⏸️ {{ __('Pause or stop early') }}</h3></div>
    @if(in_array($sub->status, ['active', 'paused']) && $sub->end_date->gt(today()))
      <p class="muted" style="margin-top:-8px">{{ __('Inform us 1 day in advance. Paused days are added to the end of your plan. If you stop early, used days are charged at AED :rate/day.', ['rate' => $sub->early_stop_rate]) }}</p>
      <form method="POST" action="{{ route('account.request') }}" id="ps-form">
        @csrf
        <div class="opts c2" style="margin-bottom:16px">
          <label class="opt"><input type="radio" name="type" value="pause" {{ old('type', 'pause') === 'pause' ? 'checked' : '' }}><div class="box"><span class="t">⏸️ {{ __('Pause dates') }}</span><span class="s">{{ __('Leave, travel, sick day') }}</span></div><span class="tick">✓</span></label>
          <label class="opt"><input type="radio" name="type" value="stop" {{ old('type') === 'stop' ? 'checked' : '' }}><div class="box"><span class="t">⏹️ {{ __('Stop early') }}</span><span class="s">{{ __('End my plan') }}</span></div><span class="tick">✓</span></label>
        </div>
        <div class="row-2">
          <div class="field"><label>{{ __('From') }}</label><input class="input" type="date" name="from_date" id="ps-from" value="{{ old('from_date', today()->addDay()->toDateString()) }}" min="{{ today()->addDay()->toDateString() }}" max="{{ $sub->end_date->toDateString() }}" required></div>
          <div class="field" id="ps-to-wrap"><label>{{ __('To') }}</label><input class="input" type="date" name="to_date" value="{{ old('to_date', today()->addDays(3)->min($sub->end_date)->toDateString()) }}" min="{{ today()->addDay()->toDateString() }}" max="{{ $sub->end_date->toDateString() }}"></div>
        </div>
        <div class="field"><label>{{ __('Reason') }} <span class="hint">({{ __('optional') }})</span></label><input class="input" name="reason" value="{{ old('reason') }}" maxlength="500"></div>
        <div id="ps-refund" style="padding:16px 18px;border-radius:16px;background:var(--turmeric-50);border:1px dashed var(--line-2);display:none;justify-content:space-between;align-items:center;margin-bottom:16px;gap:12px">
          <span style="font-weight:700">{{ __('Estimated refund') }}</span>
          <b style="font-family:var(--f-display);font-size:28px;color:var(--leaf-800)">AED <span id="ps-amt">0</span></b>
        </div>
        <button class="btn btn-block" type="submit">{{ __('Submit request') }}</button>
      </form>
    @else
      <p class="muted">{{ __('Pause and early stop are available while your plan is running.') }}</p>
    @endif

    @if($requests->isNotEmpty())
      <div class="label" style="margin:22px 0 8px">{{ __('Your requests') }}</div>
      @foreach($requests as $r)
        <div class="setrow"><span style="font-size:20px">{{ $r->type === 'pause' ? '⏸️' : '⏹️' }}</span>
          <div><b>{{ $r->type === 'pause' ? __('Pause') : __('Stop early') }} · {{ $r->from_date->format('d M') }}@if($r->to_date) – {{ $r->to_date->format('d M') }}@endif</b>
            <small>@if($r->type === 'stop'){{ __('Refund') }} AED {{ $r->refund_amount }} · @endif{{ $r->created_at->format('d M Y') }}@if($r->admin_note) · {{ $r->admin_note }}@endif</small></div>
          <span class="pill {{ ['pending' => 'sky', 'approved' => '', 'rejected' => 'red'][$r->status] }}">{{ __(ucfirst($r->status)) }}</span>
          @if($r->status === 'pending')
            <form method="POST" action="{{ route('account.request.cancel', $r) }}" class="inline-form">@csrf @method('DELETE')<button class="btn btn-ghost btn-xs" type="submit">{{ __('Cancel') }}</button></form>
          @endif
        </div>
      @endforeach
    @endif
  </div>
  <div class="card">
    <div class="card-h"><h3>💳 {{ __('Payment history') }}</h3></div>
    @if($payments->isEmpty())
      <div class="notif-empty">{{ __('No payments yet.') }}</div>
    @else
    <div class="table-wrap">
      <table class="t">
        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>
          @foreach($payments as $p)
            <tr><td>{{ ($p->paid_at ?? $p->created_at)->format('d M Y') }}</td><td>{{ __($p->subscription->plan_name ?? '—') }}<br><small class="muted">{{ $p->reference }} · {{ __($p->method_label) }}</small></td><td><b style="color:{{ $p->amount < 0 ? 'var(--chilli)' : 'inherit' }}">AED {{ $p->amount }}</b></td><td><span class="{{ $p->status_pill }}">{{ __(ucfirst($p->status)) }}</span></td><td>@if($p->status === 'succeeded')<a href="{{ route('account.invoice', $p) }}" target="_blank" title="{{ __('Invoice') }}">🧾 {{ __('Invoice') }}</a>@endif</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  </div>
</div>

@if($history->count() > 1)
<div class="card">
  <div class="card-h"><h3>📜 {{ __('All my plans') }}</h3></div>
  <div class="table-wrap"><table class="t">
    <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Dates') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th></tr></thead>
    <tbody>@foreach($history as $h)<tr><td><code>{{ $h->reference }}</code></td><td>{{ __($h->plan_name) }}<br><small class="muted">{{ __($h->schedule_label) }}</small></td><td>{{ $h->start_date->format('d M') }} – {{ $h->end_date->format('d M Y') }}</td><td>AED {{ $h->total }}</td><td><span class="{{ $h->status_pill }}">{{ __($h->status_label) }}</span></td></tr>@endforeach</tbody>
  </table></div>
</div>
@endif
@endif
@endsection

@if($sub && in_array($sub->status, ['active', 'paused']))
@push('scripts')
<script>
(() => {
  const f = document.getElementById('ps-form'); if (!f) return;
  // Same rule as the server: total − used delivery days × early-stop rate
  const start = new Date(@json($sub->start_date->toDateString()) + 'T00:00'), total = {{ $sub->total }}, rate = {{ $sub->early_stop_rate }}, noSun = @json($sub->schedule === 'mon-sat');
  const paused = new Set(@json(array_keys($sub->pausedDates())));
  function used(until) { let n = 0; for (let d = new Date(start); d < until; d.setDate(d.getDate() + 1)) { const iso = d.toLocaleDateString('en-CA'); if (!(noSun && d.getDay() === 0) && !paused.has(iso)) n++; } return n; }
  function sync() {
    const stop = f.querySelector('[name=type]:checked').value === 'stop';
    document.getElementById('ps-to-wrap').style.visibility = stop ? 'hidden' : 'visible';
    document.getElementById('ps-refund').style.display = stop ? 'flex' : 'none';
    const from = new Date(f.from_date.value + 'T00:00');
    if (stop && !isNaN(from)) document.getElementById('ps-amt').textContent = Math.max(0, total - used(from) * rate);
  }
  f.addEventListener('change', sync); f.addEventListener('input', sync); sync();
})();
</script>
@endpush
@endif
