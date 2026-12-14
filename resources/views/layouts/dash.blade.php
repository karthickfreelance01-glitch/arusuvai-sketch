<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
  @include('partials.head')
  @stack('head')
</head>
<body>
@php
  $role = $role ?? 'customer';
  $authUser = auth()->user();
  if ($role === 'admin') {
      $pendingChanges = \App\Models\MealChange::where('status', 'pending')->count() + \App\Models\SubscriptionRequest::where('status', 'pending')->count();
      $cashPending = \App\Models\Subscription::where('status', 'pending')->where('pay_method', 'cash')->count();
      $bell = collect()
        ->when($pendingChanges, fn ($c) => $c->push(['🔄', 'var(--turmeric-100)', $pendingChanges . ' ' . __('customer requests waiting'), __('Meal changes, pauses and stops'), route('admin.requests')]))
        ->when($cashPending, fn ($c) => $c->push(['💵', 'var(--sky-100)', $cashPending . ' ' . __('cash payments pending'), __('Collect & mark paid'), route('admin.subscribers', ['status' => 'pending'])]));
      foreach (\App\Models\Payment::with('subscription')->where('status', 'succeeded')->latest('paid_at')->take(3)->get() as $p) {
          $bell->push(['💳', 'var(--leaf-100)', __('Payment received') . ' · AED ' . $p->amount, ($p->subscription->name ?? '') . ' · ' . optional($p->paid_at)->diffForHumans(), $p->subscription ? route('admin.subscribers.show', $p->subscription) : route('admin.payments')]);
      }
      $bellCount = $pendingChanges + $cashPending;
  } else {
      $bellItems = $authUser ? $authUser->customerNotifications()->take(4)->get() : collect();
      $bellCount = $authUser ? $authUser->customerNotifications()->whereNull('read_at')->count() : 0;
  }
  $nav = $role === 'admin' ? [
    __('Overview') => [
      ['admin.home', '📊', __('Dashboard')],
      ['admin.subscribers', '👥', __('Subscribers'), $cashPending ?: null],
      ['admin.requests', '🔄', __('Requests'), $pendingChanges ?: null],
    ],
    __('Kitchen') => [
      ['admin.plans', '💰', __('Plans & Prices')],
      ['admin.menu', '🍛', __('Menu & Meals')],
      ['admin.payments', '💳', __('Payments')],
    ],
    __('Growth') => [
      ['admin.marketing', '🎁', __('Offers & Coupons')],
      ['admin.notifications', '🔔', __('Notifications')],
    ],
  ] : [
    __('My Arusuvai') => [
      ['account.home', '🏠', __('Dashboard')],
      ['account.subscription', '📅', __('My Subscription')],
      ['meal-change', '🔄', __('Meal Change')],
    ],
    __('Account') => [
      ['account.notifications', '🔔', __('Notifications'), $bellCount ?: null],
      ['account.profile', '👤', __('Profile')],
    ],
  ];
  $me = [$authUser?->initials ?? 'A', $authUser?->name ?? 'Admin'];
@endphp
<div class="dash">
  <aside class="side">
    <a href="{{ route('home') }}" class="brand"><img src="{{ asset('assets/img/logo.png') }}" alt=""><span>Arusuvai<small style="color:var(--turmeric)">{{ $role === 'admin' ? __('Admin Panel') : __('My Account') }}</small></span></a>
    @foreach($nav as $grp => $items)
      <div class="grp">{{ $grp }}</div>
      @foreach($items as $it)
        <a href="{{ route($it[0]) }}" class="{{ request()->routeIs($it[0]) ? 'on' : '' }}"><span class="ic">{{ $it[1] }}</span>{{ $it[2] }}@isset($it[3])<span class="n">{{ $it[3] }}</span>@endisset</a>
      @endforeach
    @endforeach
    <div class="grp">{{ __('More') }}</div>
    <a href="{{ route('home') }}"><span class="ic">🌐</span>{{ __('Website') }}</a>
    <form method="POST" action="{{ route('logout') }}" class="logout-form">@csrf<button type="submit"><span class="ic">🚪</span>{{ __('Logout') }}</button></form>

    @if($role === 'admin')
    <div style="flex:1 0 18px"></div>
    @php $todaySubs = \App\Models\Subscription::with('requests')->runningOn(today())->get()->filter(fn ($x) => $x->deliversOn(today())); @endphp
    <a href="{{ route('admin.home') }}#kitchen" class="promo">
      <span class="ic">🍳</span>
      <span><b>{{ __('Today') }}: {{ $todaySubs->sum(fn ($x) => count($x->meal_slots ?? [])) }} {{ __('meals') }}</b><small>{{ $todaySubs->count() }} {{ __('customers to deliver') }}</small></span>
    </a>
    @endif
  </aside>

  <div class="main">
    <header class="dtop">
      <button class="icon-btn dash-mobile-bar" data-side-toggle aria-label="Menu">☰</button>
      <div>
        <h1>@yield('page_title')</h1>
        <div class="sub">@yield('page_sub', now()->format('l, d F Y'))</div>
      </div>
      @if($role === 'admin')
        <form class="search" method="GET" action="{{ route('admin.subscribers') }}">🔍 <input name="q" value="{{ request()->routeIs('admin.subscribers') ? request('q') : '' }}" placeholder="{{ __('Search name, phone, reference…') }}"></form>
      @else
        <span class="search" style="visibility:hidden"></span>
      @endif
      @include('partials.lang')
      <div style="position:relative" data-dropdown>
        <button class="icon-btn" data-dropdown-btn aria-label="Notifications">🔔@if($bellCount)<span class="badge">{{ $bellCount > 99 ? '99+' : $bellCount }}</span>@endif</button>
        <div class="dd" data-dropdown-menu>
          <div class="flex between" style="padding:12px 0 4px"><b>{{ __('Notifications') }}</b><a href="{{ route($role === 'admin' ? 'admin.requests' : 'account.notifications') }}" class="muted" style="font-size:13px;font-weight:700">{{ __('View all') }}</a></div>
          @if($role === 'admin')
            @forelse($bell as $n)
              <a href="{{ $n[4] }}" class="notif"><span class="i" style="background:{{ $n[1] }}">{{ $n[0] }}</span><div><b>{{ $n[2] }}</b><p>{{ $n[3] }}</p></div></a>
            @empty
              <div class="notif-empty">✅ {{ __('Nothing waiting') }}</div>
            @endforelse
          @else
            @forelse($bellItems as $n)
              <a href="{{ route('account.notifications') }}" class="notif {{ $n->read_at ? '' : 'unread' }}"><span class="i" style="background:var(--leaf-100)">{{ $n->icon ?: '🔔' }}</span><div><b>{{ $n->title }}</b><p>{{ \Illuminate\Support\Str::limit($n->body, 70) }}</p></div><time>{{ $n->created_at->diffForHumans(null, true, true) }}</time></a>
            @empty
              <div class="notif-empty">✅ {{ __('You are all caught up.') }}</div>
            @endforelse
          @endif
        </div>
      </div>
      <div class="me"><span class="av">{{ $me[0] }}</span><b>{{ $me[1] }}</b></div>
    </header>

    <div class="dbody">@yield('content')</div>
  </div>
</div>
<script src="{{ asset('assets/js/app.js') }}?v=4"></script>
@stack('scripts')
@if(session('status') && !request()->routeIs('admin.plans'))<script>toast(@json(session('status')), '', '✅');</script>@endif
</body>
</html>
