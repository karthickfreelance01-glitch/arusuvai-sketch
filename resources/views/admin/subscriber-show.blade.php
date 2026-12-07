@extends('layouts.dash', ['role' => 'admin'])
@section('title', $sub->name)
@section('page_title', $sub->name)
@section('page_sub', $sub->reference . ' · ' . __($sub->plan_name))
@php $slots = config('arusuvai.meal_slots'); @endphp
@section('content')
@if ($errors->any())
  <div class="alert">⚠️ {{ $errors->first() }}</div>
@endif
<div><a href="{{ route('admin.subscribers') }}" class="muted" style="font-weight:700">← {{ __('All subscribers') }}</a></div>

<div class="dgrid g21">
  <div class="card">
    <div class="card-h"><h3>{{ __('Subscription') }}</h3><span class="{{ $sub->status_pill }}"><span class="dot"></span> {{ __($sub->status_label) }}</span></div>
    <dl class="kv">
      <dt>{{ __('Plan') }}</dt><dd>{{ __($sub->plan_name) }} · {{ __($sub->schedule_label) }}</dd>
      <dt>{{ __('Meals') }}</dt><dd>{{ $sub->meals_label }} · {{ $sub->food_type === 'nonveg' ? __('Non-Veg') : __('Vegetarian') }}@if($sub->cuisine) · {{ strtoupper($sub->cuisine) }}@endif</dd>
      <dt>{{ __('Dates') }}</dt><dd>{{ $sub->start_date->format('d M Y') }} → {{ $sub->end_date->format('d M Y') }} · {{ $sub->used_days }}/{{ $sub->total_delivery_days }} {{ __('days used') }}</dd>
      <dt>{{ __('Amount') }}</dt><dd>AED {{ $sub->amount }}@if($sub->discount) − {{ $sub->discount }} ({{ $sub->coupon_code ?: __('discount') }})@endif = <b>AED {{ $sub->total }}</b> · {{ $sub->pay_method === 'stripe' ? __('Online') : __('Cash') }} · {{ __(ucfirst($sub->payment_status)) }}</dd>
      <dt>{{ __('Early stop rate') }}</dt><dd>AED {{ $sub->early_stop_rate }}/{{ __('day') }}</dd>
      <dt>{{ __('Phone') }}</dt><dd>{{ $sub->phone }}@if($sub->whatsapp) · 💬 {{ $sub->whatsapp }}@endif</dd>
      <dt>{{ __('Email') }}</dt><dd>{{ $sub->email ?: '—' }}@if($sub->user) · <span class="pill">{{ __('Registered') }}</span>@endif</dd>
      <dt>{{ __('Deliver to') }}</dt><dd>{{ $sub->address ?: '—' }}</dd>
      @if($sub->user && ($sub->user->morning_location || $sub->user->dinner_location || $sub->user->sunday_location))
        <dt>{{ __('Other locations') }}</dt><dd>☀️ {{ $sub->user->morning_location ?: '—' }} · 🌙 {{ $sub->user->dinner_location ?: '—' }} · 📅 {{ $sub->user->sunday_location ?: '—' }}</dd>
      @endif
      @if($sub->user && $sub->user->food_prefs)<dt>{{ __('Preferences') }}</dt><dd>{{ implode(', ', $sub->user->food_prefs) }}</dd>@endif
      @if($sub->notes)<dt>{{ __('Notes') }}</dt><dd>{{ $sub->notes }}</dd>@endif
    </dl>
    <div class="flex wrap" style="margin-top:22px">
      @if($sub->payment_status !== 'paid')
        <form method="POST" action="{{ route('admin.subscribers.paid', $sub) }}" class="inline-form" data-confirm="{{ __('Mark AED :total as received?', ['total' => $sub->total]) }}">@csrf<button class="btn btn-spice btn-sm" type="submit">💵 {{ __('Mark as paid') }}</button></form>
      @endif
      <a href="{{ route('admin.subscribers.edit', $sub) }}" class="btn btn-ghost btn-sm">✏️ {{ __('Edit') }}</a>
      <a href="https://wa.me/{{ preg_replace('/\D/', '', $sub->whatsapp ?: $sub->phone) }}" target="_blank" rel="noopener" class="wa-link">💬 WhatsApp</a>
      @if($sub->payment_status !== 'paid')
        <form method="POST" action="{{ route('admin.subscribers.destroy', $sub) }}" class="inline-form" data-confirm="{{ __('Delete this unpaid booking?') }}">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">🗑️ {{ __('Delete') }}</button></form>
      @endif
    </div>
    @if($sub->payment_status === 'paid')
      <form method="POST" action="{{ route('admin.subscribers.status', $sub) }}" class="filter-bar" style="margin-top:18px">
        @csrf
        <label class="label" style="margin:0">{{ __('Change status') }}</label>
        <select class="select" name="status" style="width:auto;padding:10px 14px">
          @foreach(['active' => 'Active', 'paused' => 'Paused', 'stopped' => 'Stopped early', 'cancelled' => 'Cancelled'] as $k => $l)<option value="{{ $k }}" {{ $sub->status === $k ? 'selected' : '' }}>{{ __($l) }}</option>@endforeach
        </select>
        <button class="btn btn-ghost btn-sm" type="submit">{{ __('Save') }}</button>
      </form>
    @endif
  </div>
  <div class="card">
    <div class="card-h"><h3>{{ __('Delivery calendar') }}</h3></div>
    @include('account._calendar', ['sub' => $sub])
  </div>
</div>

<div class="dgrid g2">
  <div class="card">
    <div class="card-h"><h3>🔄 {{ __('Meal changes') }}</h3><a href="{{ route('admin.requests') }}">{{ __('All requests') }} →</a></div>
    @forelse($sub->mealChanges as $c)
      <div class="setrow"><span>{{ ['swap' => '🍛', 'location' => '📍', 'skip' => '⏸️'][$c->type] }}</span><div><b>{{ $c->date->format('D d M') }} · {{ __($c->type_label) }}</b><small>{{ $c->summary }}@if($c->note) · “{{ $c->note }}”@endif</small></div><span class="pill {{ ['pending' => 'sky', 'approved' => '', 'rejected' => 'red'][$c->status] }}">{{ __(ucfirst($c->status)) }}</span></div>
    @empty
      <div class="notif-empty">{{ __('No meal changes.') }}</div>
    @endforelse
    @foreach($sub->requests as $r)
      <div class="setrow"><span>{{ $r->type === 'pause' ? '⏸️' : '⏹️' }}</span><div><b>{{ $r->type === 'pause' ? __('Pause') : __('Stop early') }} · {{ $r->from_date->format('d M') }}@if($r->to_date) – {{ $r->to_date->format('d M') }}@endif</b><small>@if($r->type === 'stop')AED {{ $r->refund_amount }} {{ __('refund') }} · @endif{{ $r->reason }}</small></div><span class="pill {{ ['pending' => 'sky', 'approved' => '', 'rejected' => 'red'][$r->status] }}">{{ __(ucfirst($r->status)) }}</span></div>
    @endforeach
  </div>
  <div class="card">
    <div class="card-h"><h3>💳 {{ __('Payments') }}</h3></div>
    @forelse($sub->payments as $p)
      <div class="setrow"><span>{{ $p->method === 'refund' ? '↩️' : ($p->method === 'cash' ? '💵' : '💳') }}</span><div><b>AED {{ $p->amount }} · {{ __($p->method_label) }}</b><small>{{ optional($p->paid_at ?? $p->created_at)->format('d M Y H:i') }}@if($p->note) · {{ $p->note }}@endif</small></div><span class="{{ $p->status_pill }}">{{ __(ucfirst($p->status)) }}</span>
        @if($p->status === 'succeeded')<div class="actions"><a href="{{ route('admin.payments.invoice', $p) }}" target="_blank" class="btn btn-ghost btn-xs">🧾</a><form method="POST" action="{{ route('admin.payments.invoice.send', $p) }}" class="inline-form">@csrf<button class="btn btn-ghost btn-xs" type="submit">✉️ {{ __('Email invoice') }}</button></form></div>@endif
      </div>
    @empty
      <div class="notif-empty">{{ __('No payments.') }}</div>
    @endforelse
  </div>
</div>
@endsection
@push('scripts')
<script>document.querySelectorAll('[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));</script>
@endpush
