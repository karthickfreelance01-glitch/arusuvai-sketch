@extends('layouts.dash', ['role' => 'admin'])
@section('title', __('Menu & Meals'))
@section('page_title', __('Menu & Meals'))
@section('page_sub', __('Weekly menu and dishes'))
@php
  $slots = config('arusuvai.meal_slots');
  $days = \App\Models\MenuItem::DAYS;
  $activeDishes = $dishes->where('active', true);
  $d = $editDish;
@endphp
@section('content')
@if ($errors->any())
  <div class="alert">⚠️ {{ $errors->first() }}</div>
@endif
<div class="card">
  <div class="card-h wrap">
    <div><h3>📅 {{ __('Weekly menu') }}</h3><small class="muted" style="font-weight:600">⭐ {{ __('= main dish (served unless the customer changes it). Other dishes are choices for meal change.') }}</small></div>
    <div class="seg" id="slot-seg"><span class="thumb"></span><button class="on" data-value="all">{{ __('All') }}</button>@foreach($slots as $k => $s)<button data-value="{{ $k }}">{{ $s['icon'] }} {{ __($s['label']) }}</button>@endforeach</div>
  </div>
  <div class="table-wrap">
    <table class="t">
      <thead><tr><th>{{ __('Day') }}</th>@foreach($slots as $k => $s)<th data-col="{{ $k }}">{{ $s['icon'] }} {{ __($s['label']) }}</th>@endforeach</tr></thead>
      <tbody>
        @foreach($days as $no => $day)
          <tr><td style="vertical-align:top"><b style="font-family:var(--f-display);font-size:18px">{{ __($day) }}</b></td>
            @foreach($slots as $slot => $s)
              <td data-col="{{ $slot }}" style="vertical-align:top">
                <div class="menu-cell">
                  @foreach($items[$no . '.' . $slot] ?? [] as $it)
                    <div class="menu-chip {{ $it->is_default ? 'primary' : '' }} {{ $it->dish->active ? '' : 'plan-row-off' }}">
                      <img src="{{ $it->dish->image_url }}" alt=""><span>@if($it->is_default)⭐ @endif{{ $it->dish->name }}</span>
                      <span class="x">
                        @unless($it->is_default)<form method="POST" action="{{ route('admin.menu-items.default', $it) }}" class="inline-form">@csrf<button type="submit" title="{{ __('Make main dish') }}">⭐</button></form>@endunless
                        <form method="POST" action="{{ route('admin.menu-items.destroy', $it) }}" class="inline-form">@csrf @method('DELETE')<button type="submit" title="{{ __('Remove') }}">✕</button></form>
                      </span>
                    </div>
                  @endforeach
                  <form method="POST" action="{{ route('admin.menu-items.store') }}" class="menu-add">
                    @csrf<input type="hidden" name="day" value="{{ $no }}"><input type="hidden" name="slot" value="{{ $slot }}">
                    <select name="dish_id" required aria-label="{{ __('Add dish') }}"><option value="">＋ {{ __('Add dish…') }}</option>@foreach($activeDishes as $dish)<option value="{{ $dish->id }}">{{ $dish->name }}</option>@endforeach</select>
                    <button type="submit">{{ __('Add') }}</button>
                  </form>
                </div>
              </td>
            @endforeach
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

<div class="dgrid g21">
  <div class="card">
    <div class="card-h"><h3>🍛 {{ __('Dishes') }}</h3><span class="muted" style="font-weight:700">{{ $dishes->count() }}</span></div>
    <div class="table-wrap"><table class="t">
      <thead><tr><th>{{ __('Dish') }}</th><th>{{ __('Region') }}</th><th>{{ __('Type') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
      <tbody>
      @foreach($dishes as $dish)
        <tr class="{{ $dish->active ? '' : 'plan-row-off' }}">
          <td><div class="who"><img src="{{ $dish->image_url }}" alt="" style="width:46px;height:46px;border-radius:12px;object-fit:cover"><b>{{ $dish->name }}</b></div></td>
          <td><span class="pill {{ $dish->region === 'KL' ? 'gold' : '' }}">{{ __($dish->region_label) }}</span></td>
          <td>{{ $dish->food_type === 'nonveg' ? '🍗 '.__('Non-Veg') : '🥗 '.__('Veg') }}</td>
          <td>{{ $dish->active ? __('Shown') : __('Hidden') }}</td>
          <td style="white-space:nowrap"><div class="actions">
            <a href="{{ route('admin.menu', ['dish' => $dish->id]) }}#dish-form" class="btn btn-ghost btn-xs">✏️ {{ __('Edit') }}</a>
            <form method="POST" action="{{ route('admin.dishes.destroy', $dish) }}" class="inline-form" data-confirm="{{ __('Delete this dish? It is removed from the weekly menu too.') }}">@csrf @method('DELETE')<button class="btn btn-danger btn-xs" type="submit">🗑️</button></form>
          </div></td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
  </div>
  <div class="dgrid" style="align-content:start">
    <form class="card" id="dish-form" method="POST" action="{{ $d ? route('admin.dishes.update', $d) : route('admin.dishes.store') }}" enctype="multipart/form-data">
      @csrf @if($d) @method('PUT') @endif
      <div class="card-h"><h3>{{ $d ? '✏️ '.__('Edit dish') : '＋ '.__('Add dish') }}</h3>@if($d)<a href="{{ route('admin.menu') }}#dish-form">{{ __('Cancel') }}</a>@endif</div>
      @if($d)<img src="{{ $d->image_url }}" alt="" style="width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:16px;margin-bottom:14px">@endif
      <div class="field"><label>{{ __('Dish name') }} *</label><input class="input" name="name" value="{{ old('name', $d->name ?? '') }}" required maxlength="150"></div>
      <div class="row-2">
        <div class="field"><label>{{ __('Region') }}</label><select class="select" name="region"><option value="TN" {{ old('region', $d->region ?? 'TN') === 'TN' ? 'selected' : '' }}>{{ __('Tamil Nadu') }}</option><option value="KL" {{ old('region', $d->region ?? '') === 'KL' ? 'selected' : '' }}>{{ __('Kerala') }}</option></select></div>
        <div class="field"><label>{{ __('Type') }}</label><select class="select" name="food_type"><option value="veg" {{ old('food_type', $d->food_type ?? 'veg') === 'veg' ? 'selected' : '' }}>{{ __('Veg') }}</option><option value="nonveg" {{ old('food_type', $d->food_type ?? '') === 'nonveg' ? 'selected' : '' }}>{{ __('Non-Veg') }}</option></select></div>
      </div>
      <div class="field"><label>{{ __('Photo') }}</label><input class="input" type="file" name="photo" accept="image/*"><span class="hint">{{ __('Upload a photo, or pick one below') }}</span></div>
      <div class="field"><select class="select" name="image"><option value="">{{ $d ? __('Keep current photo') : __('Choose a photo…') }}</option>@foreach($images as $img)<option value="{{ $img }}">{{ $img }}</option>@endforeach</select></div>
      <label class="check" style="margin-bottom:16px"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" {{ old('active', $d->active ?? true) ? 'checked' : '' }}> <span>{{ __('Show on menu') }}</span></label>
      <button class="btn btn-spice btn-block" type="submit">{{ $d ? __('Save changes') : __('Add dish') }}</button>
    </form>
    <div class="card"><div class="card-h"><h3>🔄 {{ __('Most swapped to (30 days)') }}</h3></div>
      @forelse($swapped as $s)<div class="setrow"><div><b>{{ $s['dish'] ?? '—' }}</b><small>{{ $s['count'] }} {{ __('requests') }}</small></div></div>
      @empty<div class="notif-empty">{{ __('No meal changes yet.') }}</div>@endforelse
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>
initSeg(document.getElementById('slot-seg'), v => document.querySelectorAll('[data-col]').forEach(c => c.style.display = v === 'all' || c.dataset.col === v ? '' : 'none'));
document.querySelectorAll('[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
</script>
@endpush
