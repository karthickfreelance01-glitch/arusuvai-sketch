@extends('layouts.auth')
@section('title', __('Register'))
@section('art_title', __('Join 1,200+ people eating like home.'))
@section('art_text', __('Create your account to book a plan, change meals and manage your subscription.'))
@section('form')
<h1>{{ __('Create account') }}</h1>
<p class="muted" style="margin-bottom:24px">{{ __('Takes less than a minute.') }}</p>

@if ($errors->any())
  <div class="alert">⚠️ {{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('register') }}" novalidate>
  @csrf
  <div class="field"><label for="name">{{ __('Full name') }} *</label><input class="input" id="name" name="name" value="{{ old('name') }}" placeholder="{{ __('e.g. Karthik Ramesh') }}" autocomplete="name" required maxlength="120"></div>
  <div class="field"><label for="email">{{ __('Email') }} *</label><input class="input" id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required></div>
  <div class="row-2">
    <div class="field"><label for="phone">{{ __('Mobile number') }} <span class="hint">({{ __('optional') }})</span></label><div class="input-group"><span class="pre">🇦🇪 +971</span><input id="phone" name="phone" inputmode="tel" value="{{ old('phone') }}" placeholder="56 619 9944" autocomplete="tel" maxlength="20"></div></div>
    <div class="field"><label for="lang">{{ __('Preferred language') }}</label>
      <select class="select" id="lang" name="preferred_language">@foreach(config('arusuvai.languages') as $code => $l)<option value="{{ $code }}" {{ old('preferred_language', app()->getLocale()) === $code ? 'selected' : '' }}>{{ $l['native'] }}</option>@endforeach</select>
    </div>
  </div>
  <div class="row-2">
    <div class="field"><label for="password">{{ __('Password') }} *</label><input class="input" id="password" type="password" name="password" autocomplete="new-password" required minlength="8"><span class="hint">{{ __('At least 8 characters') }}</span></div>
    <div class="field"><label for="password_confirmation">{{ __('Confirm password') }} *</label><input class="input" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8"></div>
  </div>
  <button type="submit" class="btn btn-spice btn-lg btn-block">{{ __('Create account') }} <span class="arrow">→</span></button>
</form>
<p class="center muted" style="margin-top:24px">{{ __('Already have an account?') }} <a href="{{ route('login') }}" style="color:var(--leaf-700);font-weight:800">{{ __('Login') }}</a></p>
@endsection
