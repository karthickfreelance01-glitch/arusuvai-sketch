<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
  @include('partials.head')
  @stack('head')
</head>
<body>
@php $b = config('arusuvai.brand'); @endphp
<div class="topbar-strip">
  <div class="container">
    <div class="ticker">
      <span>🍃 {{ __('Fresh & homely food, cooked daily') }}</span>
      <span class="hide-sm tb-areas">🚚 {{ __('Delivery') }}: {{ implode(' · ', $b['delivery_areas'] ?? []) }}</span>
    </div>
    <div class="tb-phones">
      <a href="tel:{{ $b['support'] }}" class="tb-main"><svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2z"/></svg>{{ $b['support'] }}</a>
      @foreach(array_slice($b['phones'] ?? [], 1) as $ph)<a href="tel:{{ $ph }}" class="hide-sm tb-alt">{{ $ph }}</a>@endforeach
    </div>
  </div>
</div>

<header class="nav">
  <div class="container">
    <a href="{{ route('home') }}" class="brand">
      <img src="{{ asset('assets/img/logo.png') }}" alt="Arusuvai">
      <span>Arusuvai<small>{{ __('Star Restaurant LLC') }}</small></span>
    </a>
    <nav class="nav-links">
      <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">{{ __('Home') }}</a>
      <a href="{{ route('home') }}#plans">{{ __('Plans') }}</a>
      <a href="{{ route('mess-menu') }}" class="{{ request()->routeIs('mess-menu') ? 'active' : '' }}">{{ __('Mess Menu') }}</a>
      <a href="{{ route('menu') }}" class="{{ request()->routeIs('menu') ? 'active' : '' }}">{{ __('Menu') }}</a>
      <a href="{{ route('meal-change') }}" class="{{ request()->routeIs('meal-change') ? 'active' : '' }}">{{ __('Meal Change') }}</a>
    </nav>
    <div class="nav-actions">
      @include('partials.lang')
      @auth
        <a href="{{ auth()->user()->is_admin ? route('admin.home') : route('account.home') }}" class="btn btn-ghost btn-sm">👤 {{ __('My Account') }}</a>
      @else
        <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">{{ __('Login') }}</a>
      @endauth
      <a href="{{ route('book') }}" class="btn btn-spice btn-sm">{{ __('Book Now') }} <span class="arrow">→</span></a>
      <button class="burger" data-burger aria-label="Menu"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M4 7h16M4 12h16M4 17h10"/></svg></button>
    </div>
  </div>
</header>
<div class="mobile-menu">
  <a href="{{ route('home') }}">{{ __('Home') }}</a>
  <a href="{{ route('home') }}#plans">{{ __('Plans') }}</a>
  <a href="{{ route('mess-menu') }}">{{ __('Mess Menu') }}</a>
  <a href="{{ route('menu') }}">{{ __('Menu') }}</a>
  <a href="{{ route('meal-change') }}">{{ __('Meal Change') }}</a>
  @auth<a href="{{ auth()->user()->is_admin ? route('admin.home') : route('account.home') }}">{{ __('My Account') }}</a>@else<a href="{{ route('login') }}">{{ __('Login') }}</a>@endauth
  <a href="{{ route('book') }}" class="btn btn-spice btn-block" style="margin-top:16px;color:#fff">{{ __('Book Now') }}</a>
</div>

<main>@yield('content')</main>

@include('partials.footer')

<a class="wa-fab" href="https://wa.me/{{ $b['whatsapp'] }}?text={{ urlencode('Hi Arusuvai Star Restaurant, I would like to know about the 30 days meal plan.') }}" target="_blank" rel="noopener" aria-label="WhatsApp">
  <svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1s-1.2-.5-2.4-1.5c-.9-.8-1.5-1.8-1.6-2.1-.2-.3 0-.5.1-.6l.4-.5.3-.5c.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 21.8c-1.8 0-3.5-.5-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1 1 12 21.8zm0-21.6A11.8 11.8 0 0 0 1.9 18l-1.7 6 6.2-1.6A11.8 11.8 0 1 0 12 .2z"/></svg>
</a>

<script src="{{ asset('assets/js/app.js') }}?v=4"></script>
@stack('scripts')
</body>
</html>
