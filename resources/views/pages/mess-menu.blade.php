@extends('layouts.site')
@section('title', __('30 Days Monthly Mess Menu'))
@php
  $b = config('arusuvai.brand');
  $plans = \App\Support\PlanStore::active();
  $schedules = config('arusuvai.schedules');
  $items = \App\Models\MessMenuItem::grouped();
  $slotInfo = [
    'breakfast' => ['☀️', __('Breakfast'), 'mc-breakfast', config('arusuvai.meal_slots.breakfast.time')],
    'lunch'     => ['🍛', __('Lunch'),     'mc-lunch',     config('arusuvai.meal_slots.lunch.time')],
    'dinner'    => ['🌙', __('Dinner'),    'mc-dinner',    config('arusuvai.meal_slots.dinner.time')],
  ];
  $mealLabel = [1 => __('1 Time Meal'), 2 => __('2 Time Meal'), 3 => __('3 Time Meal')];
  $hasCard = file_exists(public_path('assets/img/menu-card.jpg'));
@endphp

@section('content')
{{-- ============ HERO ============ --}}
<section class="page-hero mc-hero">
  <div class="container">
    <div class="crumbs"><a href="{{ route('home') }}">{{ __('Home') }}</a> / {{ __('Mess Menu') }}</div>
    <div class="mc-hero-grid">
      <div>
        <span class="mc-tag">✦ {{ __('Authentic Kerala & Tamil Food') }} ✦</span>
        <h1>{{ __('30 Days Monthly Mess Menu') }}</h1>
        <p>{{ __('Monthly mess service available. Fresh breakfast, lunch and dinner from Arusuvai Star Restaurant LLC, delivered daily.') }}</p>
        <div class="flex wrap" style="margin-top:24px">
          <a href="{{ route('book') }}" class="btn btn-spice btn-lg">{{ __('Register Now') }} <span class="arrow">→</span></a>
          <a href="#plans-table" class="btn btn-ghost btn-lg">{{ __('View Plans') }}</a>
          @if($hasCard)<a href="{{ asset('assets/img/menu-card.jpg') }}" download="Arusuvai-Menu-Card.jpg" class="btn btn-ghost btn-lg">⬇ {{ __('Menu Card') }}</a>@endif
        </div>
      </div>
      <div class="mc-stats">
        @foreach($slotInfo as $slot => $s)
          <a href="#{{ $slot }}" class="mc-stat {{ $s[2] }}"><i>{{ $s[0] }}</i><b>{{ count($items[$slot]) }}</b><span>{{ __('Varieties of') }} {{ $s[1] }}</span></a>
        @endforeach
        <div class="mc-stat mc-24"><i>🕑</i><b>24</b><span>{{ __('Hours Customer Service') }}</span></div>
      </div>
    </div>
  </div>
</section>

{{-- ============ PLANS ============ --}}
<section class="container" id="plans-table">
  <div class="mc-card">
    <div class="mc-head"><span class="mc-badge">📅 {{ __('30 Days Subscription Plan') }}</span><small>{{ __('All prices in AED per month') }}</small></div>
    <div class="mc-plans">
      @foreach($plans as $k => $p)
        <div class="mc-plan mc-plan-{{ $p['meals'] }}">
          <div class="mc-plan-name"><b>{{ $mealLabel[$p['meals']] ?? __($p['name']) }}</b><small>{{ __($p['subtitle']) }}</small></div>
          @foreach(['mon-sat', 'mon-sun'] as $sk)
            @if(isset($p['prices'][$sk]))
              <a class="mc-price" href="{{ route('book') }}?plan={{ $k }}&schedule={{ $sk }}">
                <small>{{ $sk === 'mon-sat' ? __('Monday to Saturday') : __('Monday to Sunday') }}</small>
                <b>{{ $p['prices'][$sk] }} <span>AED</span></b>
              </a>
            @endif
          @endforeach
        </div>
      @endforeach
    </div>
    <div class="mc-stop">
      <div class="mc-stop-title">{{ __('Per day charge for customers who stop before end date') }}</div>
      <div class="mc-stop-row">
        @foreach(collect($plans)->sortBy('meals') as $p)
          <div><span>{{ $p['meals'] }} {{ $p['meals'] == 1 ? __('Meal') : __('Times Meals') }}</span><b>{{ $p['early_stop'] }} <small>AED / {{ __('day') }}</small></b></div>
        @endforeach
      </div>
    </div>
  </div>
</section>

{{-- ============ MENU ============ --}}
<section class="container">
  <div class="mc-title"><span>❧</span><h2>{{ __('30 Days Monthly Mess Menu') }}</h2><span>❧</span></div>
  <div class="mc-legend"><span><i class="dot veg"></i>{{ __('Veg') }}</span><span><i class="dot nonveg"></i>{{ __('Non-Veg') }}</span><span>🥥 {{ __('Kerala') }}</span><span>🌶️ {{ __('Tamil Nadu') }}</span></div>
  <div class="mc-menus">
    @foreach($slotInfo as $slot => $s)
      <div class="mc-menu {{ $s[2] }}" id="{{ $slot }}">
        <div class="mc-menu-head"><i>{{ $s[0] }}</i><div><b>{{ $s[1] }}</b><small>{{ count($items[$slot]) }} {{ __('Varieties') }} · {{ $s[3] }}</small></div></div>
        @if(empty($items[$slot]))
          <p class="muted" style="padding:18px">{{ __('Menu coming soon.') }}</p>
        @else
          <ol>
            @foreach($items[$slot] as $it)
              <li><span class="n">{{ $it->sort }}.</span><i class="dot {{ $it->food_type }}" title="{{ $it->food_type === 'nonveg' ? __('Non-Veg') : __('Veg') }}"></i><span class="t">{{ $it->name }}</span><span class="r" title="{{ $it->region === 'KL' ? __('Kerala') : __('Tamil Nadu') }}">{{ $it->region === 'KL' ? '🥥' : '🌶️' }}</span></li>
            @endforeach
          </ol>
        @endif
      </div>
    @endforeach
  </div>
  <p class="mc-note">🔄 {{ __('Want a different dish? Log in and use the Meal Change page.') }} <a href="{{ route('meal-change') }}">{{ __('Meal Change') }} →</a></p>
</section>

{{-- ============ CONTACT ============ --}}
<section class="container">
  <div class="mc-contact">
    <div class="mc-addr">
      <small>{{ __('Address') }}</small>
      <h3>{{ $b['name'] }}</h3>
      <p>{{ $b['address'] }}</p>
      <a href="https://maps.google.com/?q={{ urlencode($b['address']) }}" target="_blank" rel="noopener" class="btn btn-white btn-sm">📍 {{ __('Open in Maps') }}</a>
    </div>
    <div class="mc-phones">
      <small>{{ __('Contact Us') }}</small>
      <div class="mc-phone-grid">
        @foreach($b['phones'] ?? [$b['support']] as $ph)
          <a href="tel:{{ $ph }}" class="{{ $loop->first ? 'main' : '' }}">📞 {{ $ph }}</a>
        @endforeach
      </div>
      <a href="https://wa.me/{{ $b['whatsapp'] }}" target="_blank" rel="noopener" class="mc-wa">💬 WhatsApp {{ $b['support'] }}</a>
    </div>
    <div class="mc-areas">
      <small>🚚 {{ __('Available Delivery Areas') }}</small>
      <div>@foreach($b['delivery_areas'] ?? [] as $a)<span>{{ $a }}</span>@endforeach</div>
    </div>
  </div>
  <div class="mc-foot">
    <a href="{{ route('register') }}">📝 {{ __('Register Now') }}</a>
    <a href="https://www.arusuvai.ae" target="_blank" rel="noopener">🌐 www.arusuvai.ae</a>
    <span>🕑 {{ __('24 Hrs Customer Service') }}</span>
    <span>🌿 {{ __('Authentic Kerala & Tamil Food') }}</span>
  </div>
</section>
@endsection
