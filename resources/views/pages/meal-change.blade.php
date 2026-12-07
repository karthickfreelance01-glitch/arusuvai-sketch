@extends('layouts.site')
@section('title', __('Meal Change'))
@php $slots = config('arusuvai.meal_slots'); @endphp

@section('content')
<section class="page-hero kolam" style="padding-bottom:30px">
  <div class="container">
    <div class="crumbs"><a href="{{ route('home') }}">{{ __('Home') }}</a> / {{ __('Meal Change') }}</div>
    <h1>{{ __('Change a meal') }} 🔄</h1>
    <p>{{ __('Swap a dish, change your delivery location or skip a day. Please inform us 1 day in advance (before 8 PM).') }}</p>
  </div>
</section>

<section class="container-sm">
  <div class="wz-card">
    @if ($errors->any())
      <div class="alert">⚠️ {{ $errors->first() }}</div>
    @endif
    @if (session('status'))
      <div class="alert ok">✅ {{ session('status') }}</div>
    @endif

    @if(!$sub)
      <div class="empty-state">
        <div class="ico">🍽️</div>
        <h2>{{ __('No active meal plan') }}</h2>
        <p class="muted">{{ __('You need an active subscription to change meals.') }}</p>
        <a href="{{ route('book') }}" class="btn btn-spice btn-lg">{{ __('Book a plan') }} <span class="arrow">→</span></a>
      </div>
    @elseif(empty($dates))
      <div class="empty-state">
        <div class="ico">📅</div>
        <h2>{{ __('No delivery days left to change') }}</h2>
        <p class="muted">{{ __('Your plan ends on') }} {{ $sub->end_date->format('d M Y') }}.</p>
        <a href="{{ route('book') }}" class="btn btn-spice btn-lg">{{ __('Renew my plan') }} <span class="arrow">→</span></a>
      </div>
    @else
      <div class="card" style="background:var(--leaf-50);border-color:var(--leaf-100);display:flex;gap:16px;align-items:center;flex-wrap:wrap">
        <div class="who"><span class="av" style="background:linear-gradient(135deg,var(--saffron),var(--chilli));width:52px;height:52px;flex-basis:52px">{{ auth()->user()->initials }}</span><div><b style="font-size:18px">{{ $sub->name }}</b><small>{{ $sub->address }}</small></div></div>
        <div style="margin-left:auto" class="flex wrap"><span class="pill">✓ {{ __($sub->plan_name) }}</span><span class="pill gold">{{ __('Valid till') }} {{ $sub->end_date->format('d M') }}</span></div>
      </div>

      <form method="POST" action="{{ route('meal-change.store') }}" id="mc-form">
        @csrf
        <div class="label" style="margin:28px 0 12px">{{ __('What would you like to do?') }}</div>
        <div class="opts c3">
          @foreach(['swap' => ['🍛', 'Swap a meal', 'Choose another dish'], 'location' => ['📍', 'Change location', 'Deliver somewhere else'], 'skip' => ['⏸️', 'Skip a meal', 'Leave or travel day']] as $v => $o)
            <label class="opt"><input type="radio" name="type" value="{{ $v }}" {{ old('type', 'swap') === $v ? 'checked' : '' }}><div class="box"><span class="em">{{ $o[0] }}</span><span class="t">{{ __($o[1]) }}</span><span class="s">{{ __($o[2]) }}</span></div><span class="tick">✓</span></label>
          @endforeach
        </div>

        <div class="label" style="margin:28px 0 12px">{{ __('Date') }}</div>
        <div class="day-tabs" id="mc-dates">
          @foreach($dates as $d)
            <label class="day-tab-radio"><input type="radio" name="date" value="{{ $d->toDateString() }}" {{ old('date', $dates[0]->toDateString()) === $d->toDateString() ? 'checked' : '' }}>
              <span class="day-tab"><small>{{ __($d->format('D')) }}</small><b>{{ $d->format('d') }}</b><small style="letter-spacing:0">{{ __($d->format('M')) }}</small></span></label>
          @endforeach
        </div>

        <div class="label" style="margin:10px 0 12px">{{ __('Meal') }}</div>
        <div class="opts c{{ min(4, count($sub->meal_slots) + 1) }}" id="mc-slots">
          @foreach($sub->meal_slots as $k)
            <label class="opt"><input type="radio" name="slot" value="{{ $k }}" {{ old('slot', $sub->meal_slots[0]) === $k ? 'checked' : '' }}><div class="box" style="text-align:center"><span class="em">{{ $slots[$k]['icon'] }}</span><span class="t">{{ __($slots[$k]['label']) }}</span></div></label>
          @endforeach
          <label class="opt" data-only="location skip"><input type="radio" name="slot" value="all" {{ old('slot') === 'all' ? 'checked' : '' }}><div class="box" style="text-align:center"><span class="em">🍽️</span><span class="t">{{ __('All meals') }}</span></div></label>
        </div>

        <div data-mc="swap" style="margin-top:26px">
          <div class="label" style="margin-bottom:12px">{{ __('Choose your dish') }}</div>
          <div class="opts c3" id="mc-dishes"></div>
          <p class="muted" id="mc-nodish" style="display:none">{{ __('No other dishes on the menu for this meal. Leave a note for the kitchen instead.') }}</p>
        </div>
        <div data-mc="location" style="display:none;margin-top:26px">
          <div class="row-2">
            <div class="field"><label>{{ __('Building / Camp name') }} *</label><input class="input" name="building" value="{{ old('building') }}" placeholder="{{ __('e.g. Site office, Block C') }}"></div>
            <div class="field"><label>{{ __('Room no.') }}</label><input class="input" name="room_no" value="{{ old('room_no') }}" placeholder="—"></div>
          </div>
        </div>
        <div data-mc="skip" style="display:none;margin-top:26px">
          <div class="alert ok">ℹ️ {{ __('Skipped meals are adjusted as per the early stopping policy. Our team will confirm.') }}</div>
        </div>

        <div class="field" style="margin-top:20px"><label>{{ __('Note for the kitchen') }}</label><textarea class="textarea" name="note" rows="2" placeholder="{{ __('Less spicy, extra rice…') }}">{{ old('note') }}</textarea></div>
        <button class="btn btn-spice btn-lg btn-block" type="submit">{{ __('Submit change request') }} <span class="arrow">→</span></button>
      </form>

      @if($requests->isNotEmpty())
        <div class="label" style="margin:34px 0 12px">{{ __('Your recent requests') }}</div>
        @foreach($requests as $r)
          <div class="setrow"><span style="font-size:20px">{{ ['swap' => '🍛', 'location' => '📍', 'skip' => '⏸️'][$r->type] }}</span>
            <div><b>{{ $r->date->format('D d M') }} · {{ __($r->type_label) }}</b><small>{{ $r->summary }}@if($r->admin_note) — {{ $r->admin_note }}@endif</small></div>
            <span class="pill {{ ['pending' => 'sky', 'approved' => '', 'rejected' => 'red'][$r->status] }}">{{ __(ucfirst($r->status)) }}</span></div>
        @endforeach
      @endif
    @endif
  </div>
</section>
@endsection

@if($sub && !empty($dates))
@push('scripts')
<script>
(() => {
  const options = @json($options);
  const oldDish = @json((int) old('dish_id'));
  const f = document.getElementById('mc-form');
  const val = n => (f.querySelector(`[name="${n}"]:checked`) || {}).value;
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

  function sync() {
    const type = val('type');
    document.querySelectorAll('[data-mc]').forEach(el => el.style.display = el.dataset.mc === type ? 'block' : 'none');
    document.querySelectorAll('[data-only]').forEach(el => {
      const ok = el.dataset.only.split(' ').includes(type);
      el.style.display = ok ? '' : 'none';
      if (!ok && el.querySelector('input').checked) f.querySelector('[name=slot]').checked = true;
    });
    if (type !== 'swap') return;
    const list = (options[val('date')] || {})[val('slot')] || [];
    const wrap = document.getElementById('mc-dishes');
    const chosen = val('dish_id') ? +val('dish_id') : oldDish;
    wrap.innerHTML = list.map((d, i) => `
      <label class="opt"><input type="radio" name="dish_id" value="${d.id}" ${(chosen ? chosen === d.id : i === 0) ? 'checked' : ''}>
        <div class="box" style="padding:10px"><img src="${esc(d.image)}" alt="" style="border-radius:12px;aspect-ratio:16/10;object-fit:cover;width:100%">
        <span class="t" style="font-size:14.5px;margin-top:4px">${esc(d.name)}</span>${d.default ? `<span class="s">{{ __('Main dish') }}</span>` : ''}</div><span class="tick">✓</span></label>`).join('');
    document.getElementById('mc-nodish').style.display = list.length ? 'none' : 'block';
  }
  f.addEventListener('change', e => { if (e.target.name !== 'dish_id') sync(); });
  sync();
})();
</script>
@endpush
@endif
