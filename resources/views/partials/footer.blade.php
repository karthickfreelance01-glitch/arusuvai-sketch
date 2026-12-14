@php $b = config('arusuvai.brand'); @endphp
<footer class="footer">
  <div class="container">
    <div class="grid">
      <div>
        <a href="{{ route('home') }}" class="brand"><img src="{{ asset('assets/img/logo.png') }}" alt=""><span>Arusuvai Star Restaurant LLC<small>{{ $b['tagline'] }}</small></span></a>
        <p>{{ __('Authentic Kerala & Tamil food. Monthly mess service delivered daily in Dubai.') }}</p>
        <div class="pay-logos"><span>VISA</span><span>Mastercard</span><span>Apple Pay</span><span>G Pay</span><span>stripe</span></div>
      </div>
      <div>
        <h4>{{ __('Explore') }}</h4>
        <a href="{{ route('home') }}#plans">{{ __('Meal Plans') }}</a>
        <a href="{{ route('mess-menu') }}">{{ __('30 Days Mess Menu') }}</a>
        <a href="{{ route('menu') }}">{{ __('Weekly Menu') }}</a>
        <a href="{{ route('book') }}">{{ __('Book Now') }}</a>
        <a href="{{ route('meal-change') }}">{{ __('Meal Change') }}</a>
      </div>
      <div>
        <h4>{{ __('Account') }}</h4>
        @auth
          <a href="{{ route('account.home') }}">{{ __('My Dashboard') }}</a>
          @if(auth()->user()->is_admin)<a href="{{ route('admin.home') }}">{{ __('Admin Panel') }}</a>@endif
        @else
          <a href="{{ route('login') }}">{{ __('Login') }}</a>
          <a href="{{ route('register') }}">{{ __('Register') }}</a>
        @endauth
      </div>
      <div>
        <h4>{{ __('Contact') }}</h4>
        <a href="tel:{{ $b['support'] }}" class="ft-main">📞 {{ $b['support'] }} <small>({{ __('Main number') }})</small></a>
        @foreach(array_slice($b['phones'] ?? [], 1) as $ph)<a href="tel:{{ $ph }}">📞 {{ $ph }}</a>@endforeach
        <a href="https://wa.me/{{ $b['whatsapp'] }}" target="_blank" rel="noopener">💬 WhatsApp</a>
        <a href="https://maps.google.com/?q={{ urlencode($b['address']) }}" target="_blank" rel="noopener">📍 {{ $b['address'] }}</a>
        <p class="ft-areas"><b>🚚 {{ __('Delivery Areas') }}:</b> {{ implode(' · ', $b['delivery_areas'] ?? []) }}</p>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© {{ date('Y') }} Arusuvai Star Restaurant LLC. {{ __('All rights reserved.') }}</span>
      <span>{{ __('Made with love, spice & banana leaves') }} 🍃</span>
    </div>
  </div>
</footer>
