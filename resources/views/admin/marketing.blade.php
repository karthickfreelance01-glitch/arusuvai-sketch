@extends('layouts.dash', ['role' => 'admin'])
@section('title', __('Offers & Coupons'))
@section('page_title', __('Offers & Coupons'))
@section('page_sub', __('Coupons used at checkout and birthday offers'))
@php $c = $edit; @endphp
@section('content')
@if ($errors->any())
  <div class="alert">⚠️ {{ $errors->first() }}</div>
@endif
<div class="dgrid g3">
  <div class="card kpi"><span class="ico">🎟️</span><div class="lbl">{{ __('Active coupons') }}</div><div class="val">{{ $coupons->filter->isUsable()->count() }}</div><div class="delta">{{ $coupons->sum('used_count') }} {{ __('times used') }}</div></div>
  <div class="card kpi"><span class="ico">🔁</span><div class="lbl">{{ __('Renewal rate') }}</div><div class="val">{{ $renewalRate === null ? '—' : $renewalRate . '%' }}</div><div class="delta">{{ __('last 90 days') }}</div></div>
  <div class="card kpi"><span class="ico" style="background:var(--turmeric-100)">🎁</span><div class="lbl">{{ __('Discounts this month') }}</div><div class="val">AED {{ number_format($discounts) }}</div></div>
</div>

<div class="dgrid g21">
  <div class="card">
    <div class="card-h"><h3>🎟️ {{ __('Coupons') }}</h3><a href="{{ route('admin.marketing') }}#coupon-form" class="btn btn-sm">＋ {{ __('New coupon') }}</a></div>
    @if($coupons->isEmpty())
      <div class="notif-empty">{{ __('No coupons yet.') }}</div>
    @else
    <div class="table-wrap">
      <table class="t">
        <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Offer') }}</th><th>{{ __('Used') }}</th><th>{{ __('Valid till') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>
          @foreach($coupons as $cp)
            <tr class="{{ $cp->isUsable() ? '' : 'plan-row-off' }}">
              <td><code style="font-weight:800;background:var(--turmeric-50);padding:4px 8px;border-radius:6px">{{ $cp->code }}</code></td>
              <td><b>{{ $cp->type === 'percent' ? $cp->value . '%' : 'AED ' . $cp->value }} {{ __('off') }}</b>@if($cp->label)<br><small class="muted">{{ $cp->label }}</small>@endif</td>
              <td>{{ $cp->used_count }} / {{ $cp->max_uses ?: '∞' }}</td>
              <td>{{ $cp->valid_until ? $cp->valid_until->format('d M Y') : '—' }}</td>
              <td><span class="pill {{ $cp->isUsable() ? '' : 'grey' }}">{{ $cp->isUsable() ? __('Active') : ($cp->active ? __('Ended') : __('Off')) }}</span></td>
              <td><div class="actions">
                <a href="{{ route('admin.marketing', ['edit' => $cp->id]) }}#coupon-form" class="btn btn-ghost btn-xs">✏️</a>
                <form method="POST" action="{{ route('admin.coupons.destroy', $cp) }}" class="inline-form" data-confirm="{{ __('Delete coupon :code?', ['code' => $cp->code]) }}">@csrf @method('DELETE')<button class="btn btn-danger btn-xs" type="submit">🗑️</button></form>
              </div></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  </div>
  <form class="card" id="coupon-form" method="POST" action="{{ $c ? route('admin.coupons.update', $c) : route('admin.coupons.store') }}">
    @csrf @if($c) @method('PUT') @endif
    <div class="card-h"><h3>{{ $c ? '✏️ ' . $c->code : '＋ ' . __('New coupon') }}</h3>@if($c)<a href="{{ route('admin.marketing') }}">{{ __('Cancel') }}</a>@endif</div>
    <div class="field"><label>{{ __('Code') }} *</label><input class="input" name="code" value="{{ old('code', $c->code ?? '') }}" required maxlength="30" style="text-transform:uppercase" placeholder="DIWALI15"></div>
    <div class="row-2">
      <div class="field"><label>{{ __('Type') }}</label><select class="select" name="type"><option value="percent" {{ old('type', $c->type ?? 'percent') === 'percent' ? 'selected' : '' }}>% {{ __('off') }}</option><option value="fixed" {{ old('type', $c->type ?? '') === 'fixed' ? 'selected' : '' }}>AED {{ __('off') }}</option></select></div>
      <div class="field"><label>{{ __('Value') }} *</label><input class="input" type="number" min="1" name="value" value="{{ old('value', $c->value ?? '') }}" required></div>
    </div>
    <div class="field"><label>{{ __('Description') }}</label><input class="input" name="label" value="{{ old('label', $c->label ?? '') }}" maxlength="120" placeholder="{{ __('15% off for Diwali') }}"></div>
    <div class="row-2">
      <div class="field"><label>{{ __('Max uses') }}</label><input class="input" type="number" min="1" name="max_uses" value="{{ old('max_uses', $c->max_uses ?? '') }}" placeholder="∞"></div>
      <div class="field"><label>{{ __('Valid till') }}</label><input class="input" type="date" name="valid_until" value="{{ old('valid_until', optional($c?->valid_until)->toDateString()) }}"></div>
    </div>
    <label class="check" style="margin-bottom:16px"><input type="checkbox" name="active" value="1" {{ old('active', $c->active ?? true) ? 'checked' : '' }}> <span>{{ __('Active') }}</span></label>
    <button class="btn btn-spice btn-block" type="submit">{{ $c ? __('Save changes') : __('Create coupon') }}</button>
  </form>
</div>

<div class="card">
  <div class="card-h"><h3>🎂 {{ __('Upcoming birthdays (30 days)') }}</h3>@php $bt = \App\Models\MessageTemplate::where('name', 'like', '%irthday%')->first(); @endphp</div>
  @forelse($birthdays as $u)
    @php $s = $u->subscriptions()->first(); $msg = $bt ? $bt->render($s) : ''; @endphp
    <div class="setrow"><span style="font-size:20px">🎈</span><div><b>{{ $u->name }}</b><small>{{ $u->next_birthday->format('D d M') }} · {{ $u->next_birthday->isToday() ? __('Today!') : $u->next_birthday->diffForHumans() }}</small></div>
      @if($u->whatsapp || $u->phone)<a class="wa-link" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/\D/', '', $u->whatsapp ?: $u->phone) }}?text={{ rawurlencode($msg) }}">💬 {{ __('Send wish') }}</a>@endif
    </div>
  @empty
    <div class="notif-empty">{{ __('No birthdays in the next 30 days. Customers add their birthday in their profile.') }}</div>
  @endforelse
</div>
@endsection
@push('scripts')
<script>document.querySelectorAll('[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));</script>
@endpush
