@extends('layouts.dash', ['role' => 'admin'])
@section('title', __('Plans & Prices'))
@section('page_title', __('Plans & Prices'))
@section('page_sub', __('Monthly prices with and without Sunday'))
@php
  $schedules = config('arusuvai.schedules');
  $colors = \App\Support\PlanStore::COLORS;
  $f = $editing ?? ['name' => '', 'subtitle' => '', 'meals' => 1, 'badge' => '', 'icon' => '🍛', 'color' => 'leaf', 'featured' => false, 'active' => true, 'prices' => [], 'early_stop' => 0, 'perks' => [], 'sort' => null];
  $v = fn ($k, $d = '') => old($k, $d);
@endphp
@section('content')
@if ($errors->any())
  <div class="alert">⚠️ {{ $errors->first() }}</div>
@endif

<div class="card">
  <div class="card-h">
    <h3>🍽️ {{ __('Meal plans') }}</h3>
    <a href="{{ route('admin.plans') }}#plan-form" class="btn btn-sm">＋ {{ __('Add plan') }}</a>
  </div>
  <div class="table-wrap">
    <table class="t">
      <thead><tr>
        <th>{{ __('Plan') }}</th><th>{{ __('Meals / day') }}</th>
        @foreach($schedules as $s)<th>{{ __($s['label']) }}</th>@endforeach
        <th>{{ __('Early stop') }}</th><th>{{ __('Status') }}</th><th></th>
      </tr></thead>
      <tbody>
        @foreach($plans as $k => $p)
          <tr class="{{ ($p['active'] ?? true) ? '' : 'plan-row-off' }}">
            <td><div class="who"><span class="av" style="background:var(--cream-2,#f4efe4);font-size:20px">{{ $p['icon'] ?? '🍛' }}</span><div><b>{{ $p['name'] }}</b><small>{{ $p['subtitle'] }}@if(!empty($p['featured'])) · ⭐ {{ __('Featured') }}@endif</small></div></div></td>
            <td><b>{{ $p['meals'] }}</b></td>
            @foreach($schedules as $sk => $s)<td><b>{{ isset($p['prices'][$sk]) ? 'AED '.$p['prices'][$sk] : '—' }}</b></td>@endforeach
            <td>AED {{ $p['early_stop'] }}/{{ __('day') }}</td>
            <td><span class="pill {{ ($p['active'] ?? true) ? '' : 'grey' }}">{{ ($p['active'] ?? true) ? __('Shown') : __('Hidden') }}</span></td>
            <td style="white-space:nowrap">
              <a href="{{ route('admin.plans', ['edit' => $k]) }}#plan-form" class="btn btn-ghost btn-sm">✏️ {{ __('Edit') }}</a>
              <form method="POST" action="{{ route('admin.plans.destroy', $k) }}" style="display:inline" data-confirm="{{ __('Delete this plan?') }} {{ $p['name'] }}">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-ghost btn-sm" style="color:var(--chilli-600)">🗑️ {{ __('Delete') }}</button>
              </form>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

<div class="card plan-form" id="plan-form">
  <div class="card-h">
    <h3>{{ $editKey ? '✏️ '.__('Edit plan').' · '.$f['name'] : '＋ '.__('Add plan') }}</h3>
    @if($editKey)<a href="{{ route('admin.plans') }}#plan-form">{{ __('Cancel') }}</a>@endif
  </div>
  <form method="POST" action="{{ $editKey ? route('admin.plans.update', $editKey) : route('admin.plans.store') }}">
    @csrf
    @if($editKey) @method('PUT') @endif
    <div class="row-2">
      <div class="field"><label>{{ __('Plan name') }} *</label><input class="input" name="name" required maxlength="60" value="{{ $v('name', $f['name']) }}" placeholder="3 Meals Plan"></div>
      <div class="field"><label>{{ __('Subtitle') }}</label><input class="input" name="subtitle" maxlength="80" value="{{ $v('subtitle', $f['subtitle']) }}" placeholder="Breakfast + Lunch + Dinner"></div>
    </div>
    <div class="row-3">
      <div class="field"><label>{{ __('Meals per day') }} *</label>
        <select class="select" name="meals">@foreach([1,2,3] as $m)<option value="{{ $m }}" {{ (int) $v('meals', $f['meals']) === $m ? 'selected' : '' }}>{{ $m }}</option>@endforeach</select>
      </div>
      <div class="field"><label>{{ __('With Sunday') }} (AED) *</label><input class="input" type="number" min="1" name="price_with_sun" required value="{{ $v('price_with_sun', $f['prices']['mon-sun'] ?? '') }}"></div>
      <div class="field"><label>{{ __('Without Sunday') }} (AED) *</label><input class="input" type="number" min="1" name="price_no_sun" required value="{{ $v('price_no_sun', $f['prices']['mon-sat'] ?? '') }}"></div>
    </div>
    <div class="row-3">
      <div class="field"><label>{{ __('Early stop rate') }} (AED / {{ __('day') }}) *</label><input class="input" type="number" min="0" name="early_stop" required value="{{ $v('early_stop', $f['early_stop']) }}"></div>
      <div class="field"><label>{{ __('Badge') }}</label><input class="input" name="badge" maxlength="30" value="{{ $v('badge', $f['badge']) }}" placeholder="Most loved"></div>
      <div class="field"><label>{{ __('Display order') }}</label><input class="input" type="number" min="0" name="sort" value="{{ $v('sort', $f['sort']) }}"></div>
    </div>
    <div class="row-2">
      <div class="field"><label>{{ __('Icon') }}</label><input class="input" name="icon" maxlength="8" value="{{ $v('icon', $f['icon'] ?? '🍛') }}"></div>
      <div class="field"><label>{{ __('Colour') }}</label>
        <select class="select" name="color">@foreach($colors as $ck => $cl)<option value="{{ $ck }}" {{ $v('color', $f['color'] ?? 'leaf') === $ck ? 'selected' : '' }}>{{ __($cl) }}</option>@endforeach</select>
      </div>
    </div>
    <div class="field"><label>{{ __('Features') }} <span class="hint">({{ __('one per line') }})</span></label>
      <textarea class="textarea" name="perks" rows="4">{{ $v('perks', implode("\n", $f['perks'] ?? [])) }}</textarea>
    </div>
    <div class="checks">
      <label class="check"><input type="checkbox" name="active" value="1" {{ old('active', $f['active'] ?? true) ? 'checked' : '' }}> <span>{{ __('Show on website') }}</span></label>
      <label class="check"><input type="checkbox" name="featured" value="1" {{ old('featured', $f['featured'] ?? false) ? 'checked' : '' }}> <span>{{ __('Highlight as featured') }}</span></label>
    </div>
    <button type="submit" class="btn btn-spice">{{ $editKey ? __('Save changes') : __('Add plan') }}</button>
  </form>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
@if(session('status'))
  toast(@json(session('status')), '', '✅');
@endif
</script>
@endpush
