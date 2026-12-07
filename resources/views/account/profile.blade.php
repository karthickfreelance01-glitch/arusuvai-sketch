@extends('layouts.dash', ['role' => 'customer'])
@section('title', __('Profile'))
@section('page_title', __('Profile'))
@php
  $prefOptions = ['Vegetarian', 'Less spicy', 'Extra rice', 'Kerala matta rice', 'No onion & garlic', 'No egg'];
  $myPrefs = old('food_prefs', $user->food_prefs ?? []);
  $v = fn ($k) => old($k, $user->{$k});
@endphp

@section('content')
@if ($errors->any())
  <div class="alert">⚠️ {{ $errors->first() }}</div>
@endif
<div class="dgrid g12">
  <div class="dgrid" style="align-content:start">
    <div class="card" style="text-align:center">
      <div style="width:110px;height:110px;border-radius:50%;margin:6px auto 14px;background:linear-gradient(135deg,var(--saffron),var(--chilli));display:grid;place-items:center;color:#fff;font-family:var(--f-display);font-size:40px;font-weight:700;box-shadow:0 0 0 6px var(--turmeric-100)">{{ $user->initials }}</div>
      <h3 style="font-size:24px">{{ $user->name }}</h3>
      <p class="muted" style="margin:4px 0 12px">{{ $user->email }}@if($user->phone)<br>{{ $user->phone }}@endif</p>
      <div class="flex wrap" style="justify-content:center"><span class="pill">✓ {{ __('Member since') }} {{ $user->created_at->format('M Y') }}</span></div>
    </div>
    <div class="card">
      <div class="card-h"><h3>🔒 {{ __('Change password') }}</h3></div>
      <form method="POST" action="{{ route('account.profile.password') }}">
        @csrf @method('PUT')
        <div class="field"><label>{{ __('Current password') }}</label><input class="input" type="password" name="current_password" autocomplete="current-password" required></div>
        <div class="field"><label>{{ __('New password') }}</label><input class="input" type="password" name="password" autocomplete="new-password" minlength="8" required></div>
        <div class="field"><label>{{ __('Confirm password') }}</label><input class="input" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></div>
        <button class="btn btn-block" type="submit">{{ __('Update password') }}</button>
      </form>
    </div>
  </div>
  <form class="card" method="POST" action="{{ route('account.profile.update') }}">
    @csrf @method('PUT')
    <div class="card-h"><h3>{{ __('Personal details') }}</h3></div>
    <div class="row-2">
      <div class="field"><label>{{ __('Full name') }} *</label><input class="input" name="name" value="{{ $v('name') }}" required maxlength="120"></div>
      <div class="field"><label>🎂 {{ __('Birthday') }}</label><input class="input" type="date" name="birthday" value="{{ old('birthday', optional($user->birthday)->toDateString()) }}" max="{{ today()->subDay()->toDateString() }}"><span class="hint">{{ __('Get a birthday treat!') }}</span></div>
    </div>
    <div class="row-3">
      <div class="field"><label>{{ __('Mobile number') }}</label><div class="input-group"><span class="pre">🇦🇪</span><input name="phone" value="{{ $v('phone') }}" maxlength="20"></div></div>
      <div class="field"><label>{{ __('WhatsApp number') }}</label><div class="input-group"><span class="pre">💬</span><input name="whatsapp" value="{{ $v('whatsapp') }}" maxlength="20"></div></div>
      <div class="field"><label>{{ __('Email') }} *</label><input class="input" type="email" name="email" value="{{ $v('email') }}" required></div>
    </div>
    <div class="field"><label>{{ __('Preferred language') }}</label>
      <select class="select" name="preferred_language">@foreach(config('arusuvai.languages') as $code => $l)<option value="{{ $code }}" {{ $v('preferred_language') === $code ? 'selected' : '' }}>{{ $l['native'] }} · {{ $l['label'] }}</option>@endforeach</select>
    </div>
    <div class="card-h" style="margin-top:12px"><h3>{{ __('Delivery address') }}</h3></div>
    <div class="row-3">
      <div class="field"><label>{{ __('Room no.') }}</label><input class="input" name="room_no" value="{{ $v('room_no') }}"></div>
      <div class="field" style="grid-column:span 2"><label>{{ __('Building / Camp name') }}</label><input class="input" name="building" value="{{ $v('building') }}"></div>
    </div>
    <div class="field"><label>{{ __('Area') }}</label><input class="input" name="area" value="{{ $v('area') }}" placeholder="Al Quoz Industrial Area 1"></div>
    <div class="row-3">
      <div class="field"><label>☀️ {{ __('Morning location') }}</label><input class="input" name="morning_location" value="{{ $v('morning_location') }}" placeholder="{{ __('Same as room') }}"></div>
      <div class="field"><label>🌙 {{ __('Dinner location') }}</label><input class="input" name="dinner_location" value="{{ $v('dinner_location') }}" placeholder="{{ __('Same as room') }}"></div>
      <div class="field"><label>📅 {{ __('Sunday location') }}</label><input class="input" name="sunday_location" value="{{ $v('sunday_location') }}" placeholder="{{ __('Same as room') }}"></div>
    </div>
    <div class="card-h" style="margin-top:12px"><h3>{{ __('Food preferences') }}</h3></div>
    <div class="flex wrap" style="margin-bottom:22px">
      @foreach($prefOptions as $t)
        <label class="chip" style="cursor:pointer"><input type="checkbox" name="food_prefs[]" value="{{ $t }}" {{ in_array($t, $myPrefs) ? 'checked' : '' }} style="accent-color:var(--leaf-700)"> {{ __($t) }}</label>
      @endforeach
    </div>
    <div class="flex"><button class="btn btn-spice" type="submit">{{ __('Save changes') }}</button><a href="{{ route('account.profile') }}" class="btn btn-ghost">{{ __('Cancel') }}</a></div>
  </form>
</div>
@endsection
