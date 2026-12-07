@extends('layouts.dash', ['role' => 'admin'])
@section('title', $sub ? __('Edit subscriber') : __('Add subscriber'))
@section('page_title', $sub ? __('Edit subscriber') : __('Add subscriber'))
@section('page_sub', $sub ? $sub->reference : __('Walk-in, phone or cash booking'))
@php
  $slots = config('arusuvai.meal_slots');
  $f = fn ($k, $d = '') => old($k, $sub->{$k} ?? $d);
  $chosenMeals = old('meals', $sub->meal_slots ?? ['lunch']);
@endphp
@section('content')
@if ($errors->any())
  <div class="alert">⚠️ {{ $errors->first() }}</div>
@endif
<div><a href="{{ $sub ? route('admin.subscribers.show', $sub) : route('admin.subscribers') }}" class="muted" style="font-weight:700">← {{ __('Back') }}</a></div>
<form class="card" method="POST" action="{{ $sub ? route('admin.subscribers.update', $sub) : route('admin.subscribers.store') }}">
  @csrf
  @if($sub) @method('PUT') @endif
  <div class="card-h"><h3>{{ __('Plan') }}</h3></div>
  @if(!$sub)
    <div class="row-3">
      <div class="field"><label>{{ __('Plan') }} *</label>
        <select class="select" name="plan" id="f-plan">@foreach($plans as $k => $p)<option value="{{ $k }}" data-meals="{{ $p['meals'] }}" data-prices='@json($p['prices'])' {{ old('plan') === $k ? 'selected' : '' }}>{{ $p['name'] }}</option>@endforeach</select>
      </div>
      <div class="field"><label>{{ __('Days') }} *</label>
        <select class="select" name="schedule" id="f-sched">@foreach(config('arusuvai.schedules') as $k => $s)<option value="{{ $k }}" {{ old('schedule') === $k ? 'selected' : '' }}>{{ __($s['label']) }}</option>@endforeach</select>
      </div>
      <div class="field"><label>{{ __('Discount') }} (AED)</label><input class="input" type="number" min="0" name="discount" value="{{ old('discount', 0) }}"><span class="hint">{{ __('Price') }}: AED <b id="f-price">—</b></span></div>
    </div>
  @else
    <p class="muted" style="margin-top:-6px">{{ __($sub->plan_name) }} · {{ __($sub->schedule_label) }} · AED {{ $sub->total }}</p>
  @endif
  <div class="row-2">
    <div class="field"><label>{{ __('Meals') }} *</label>
      <div class="flex wrap">@foreach($slots as $k => $s)<label class="chip" style="cursor:pointer"><input type="checkbox" name="meals[]" value="{{ $k }}" {{ in_array($k, $chosenMeals) ? 'checked' : '' }} style="accent-color:var(--leaf-700)"> {{ $s['icon'] }} {{ __($s['label']) }}</label>@endforeach</div>
    </div>
    <div class="field"><label>{{ __('Food type') }}</label>
      <select class="select" name="food_type"><option value="veg" {{ $f('food_type', 'veg') === 'veg' ? 'selected' : '' }}>{{ __('Vegetarian') }}</option><option value="nonveg" {{ $f('food_type') === 'nonveg' ? 'selected' : '' }}>{{ __('Non-Veg') }}</option></select>
    </div>
  </div>
  <div class="row-2">
    <div class="field"><label>{{ __('Start date') }} *</label><input class="input" type="date" name="start_date" value="{{ old('start_date', $sub ? $sub->start_date->toDateString() : today()->addDay()->toDateString()) }}" required></div>
    @if($sub)<div class="field"><label>{{ __('End date') }} *</label><input class="input" type="date" name="end_date" value="{{ old('end_date', $sub->end_date->toDateString()) }}" required></div>
    @else<div class="field"><label>{{ __('End date') }}</label><input class="input" disabled value="{{ __('30 days from start') }}"></div>@endif
  </div>

  <div class="card-h" style="margin-top:8px"><h3>{{ __('Customer') }}</h3></div>
  <div class="row-3">
    <div class="field"><label>{{ __('Full name') }} *</label><input class="input" name="name" value="{{ $f('name') }}" required></div>
    <div class="field"><label>{{ __('Mobile number') }} *</label><input class="input" name="phone" value="{{ $f('phone') }}" required></div>
    <div class="field"><label>{{ __('WhatsApp number') }}</label><input class="input" name="whatsapp" value="{{ $f('whatsapp') }}"></div>
  </div>
  <div class="field"><label>{{ __('Email') }}</label><input class="input" type="email" name="email" value="{{ $f('email') }}"><span class="hint">{{ __('If the customer has an account with this email, the booking appears in their dashboard.') }}</span></div>
  <div class="row-3">
    <div class="field"><label>{{ __('Room no.') }}</label><input class="input" name="room_no" value="{{ $f('room_no') }}"></div>
    <div class="field"><label>{{ __('Building / Camp name') }} *</label><input class="input" name="building" value="{{ $f('building') }}" required></div>
    <div class="field"><label>{{ __('Area') }}</label><input class="input" name="area" value="{{ $f('area') }}"></div>
  </div>
  <div class="field"><label>{{ __('Notes') }}</label><textarea class="textarea" name="notes" rows="2">{{ $f('notes') }}</textarea></div>
  @if(!$sub)<label class="check" style="margin-bottom:18px"><input type="checkbox" name="paid" value="1" {{ old('paid') ? 'checked' : '' }}> <span>{{ __('Payment already received (cash) — start the plan now') }}</span></label>@endif
  <button class="btn btn-spice" type="submit">{{ $sub ? __('Save changes') : __('Add subscriber') }}</button>
</form>
@endsection
@if(!$sub)
@push('scripts')
<script>
(() => {
  const plan = document.getElementById('f-plan'), sched = document.getElementById('f-sched'), out = document.getElementById('f-price');
  const sync = () => { const p = JSON.parse(plan.selectedOptions[0].dataset.prices); out.textContent = p[sched.value] ?? '—'; };
  plan.addEventListener('change', sync); sched.addEventListener('change', sync); sync();
})();
</script>
@endpush
@endif
