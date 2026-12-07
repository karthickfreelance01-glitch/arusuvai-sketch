@extends('layouts.auth')
@section('title', __('Login'))
@section('art_title', __('Welcome back! Your food is waiting.'))
@section('art_text', __('Log in to see today\'s meals, change meals and renew your plan.'))
@section('form')
<h1>{{ __('Login') }}</h1>
<p class="muted" style="margin-bottom:26px">{{ __('Use the email and password you registered with.') }}</p>

@if ($errors->any())
  <div class="alert">⚠️ {{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('login') }}" novalidate>
  @csrf
  <div class="field"><label for="email">{{ __('Email') }}</label><input class="input" id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required autofocus></div>
  <div class="field"><label for="password">{{ __('Password') }}</label><input class="input" id="password" type="password" name="password" autocomplete="current-password" required></div>
  <label class="check" style="margin-bottom:20px"><input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}> <span>{{ __('Keep me logged in') }}</span></label>
  <button type="submit" class="btn btn-spice btn-lg btn-block">{{ __('Login') }} <span class="arrow">→</span></button>
</form>

<p class="center muted" style="margin-top:26px">{{ __('New to Arusuvai?') }} <a href="{{ route('register') }}" style="color:var(--leaf-700);font-weight:800">{{ __('Create an account') }}</a></p>
@endsection
