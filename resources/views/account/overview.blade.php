@extends('layouts.dash', ['role' => 'customer'])
@section('title', __('My Dashboard'))
@section('page_title', __('Dashboard'))
@php
  $slots = config('arusuvai.meal_slots');
  $hour = now()->hour; $greet = $hour < 12 ? __('Good morning') : ($hour < 17 ? __('Good afternoon') : __('Good evening'));
  $first = explode(' ', trim($user->name))[0];
  $bdayCoupon = \App\Models\Coupon::findValid('BDAY20');
  $bdayThisMonth = $user->birthday && $user->birthday->month === now()->month;
@endphp

@section('content')
@if(!$sub)
  <div class="card hero-card" style="padding:36px">
    <div style="position:relative;z-index:1;max-width:620px">
      <h2>{{ $greet }}, {{ $first }} 👋</h2>
      <p style="color:#b9cfe8;margin-bottom:22px">{{ __('You don\'t have a meal plan yet. Pick a plan and we will start delivering fresh, homely food from the date you choose.') }}</p>
      <div class="flex wrap">
        <a href="{{ route('book') }}" class="btn btn-gold">🍛 {{ __('Book a meal plan') }}</a>
        <a href="{{ route('menu') }}" class="btn btn-ghost-light">📖 {{ __('See the menu') }}</a>
      </div>
    </div>
  </div>
  <div class="dgrid g3">
    @foreach(\App\Support\PlanStore::active() as $k => $p)
      <a href="{{ route('book') }}?plan={{ $k }}" class="card kpi" style="display:block">
        <span class="ico">{{ $p['icon'] ?? '🍛' }}</span><div class="lbl">{{ __($p['name']) }}</div>
        <div class="val" style="font-size:30px">AED {{ $p['prices']['mon-sun'] ?? '' }}</div>
        <div class="delta">{{ __('Without Sunday') }}: AED {{ $p['prices']['mon-sat'] ?? '—' }}</div>
      </a>
    @endforeach
  </div>
@else
<div class="dgrid {{ $bdayThisMonth && $bdayCoupon ? 'g21' : '' }}">
  <div class="card hero-card" style="padding:32px">
    <div class="flex between wrap" style="gap:26px;position:relative;z-index:1">
      <div style="flex:1;min-width:260px">
        <span class="pill gold">{{ __($sub->plan_name) }} · {{ __($sub->schedule_label) }}</span>
        <h2 style="margin-top:16px">{{ $greet }}, {{ $first }} 👋</h2>
        <p style="color:#b9cfe8;margin-bottom:22px">
          @switch($sub->display_status)
            @case('pending') {{ __('Your booking is waiting for payment.') }} @break
            @case('cash') {{ __('Please pay AED :total at our office. Your plan starts once we receive it.', ['total' => $sub->total]) }} @break
            @case('paused') {{ __('Your plan is paused.') }} @break
            @case('stopped') {{ __('Your plan was stopped early.') }} @break
            @case('cancelled') @case('expired') {{ __('Your last plan ended on :date.', ['date' => $sub->end_date->format('d M Y')]) }} @break
            @default
              @if($sub->start_date->isFuture()) {{ __('Your plan starts on :date.', ['date' => $sub->start_date->format('d M Y')]) }}
              @else {{ __('Your plan runs until :date.', ['date' => $sub->end_date->format('d M Y')]) }} @endif
          @endswitch
        </p>
        <div class="flex wrap">
          @if($sub->display_status === 'pending')
            <a href="{{ route('pay', $sub->reference) }}" class="btn btn-gold">💳 {{ __('Pay now') }} · AED {{ $sub->total }}</a>
          @elseif(in_array($sub->display_status, ['active', 'renew', 'paused']))
            <a href="{{ route('meal-change') }}" class="btn btn-gold">🔄 {{ __('Change meal') }}</a>
            <a href="{{ route('account.subscription') }}#pause" class="btn btn-ghost-light">⏸️ {{ __('Pause') }}</a>
          @else
            <a href="{{ route('book') }}" class="btn btn-gold">💳 {{ __('Renew my plan') }}</a>
          @endif
        </div>
      </div>
      <div class="ring" style="--p:{{ $sub->progress }}"><div><b>{{ $sub->days_left }}</b><small>{{ __('days left') }}</small></div></div>
    </div>
  </div>
  @if($bdayThisMonth && $bdayCoupon)
    <div class="card bday">
      <span class="pill" style="background:rgba(255,255,255,.2);color:#fff">🎂 {{ __('Birthday month') }}</span>
      <div class="big" style="margin-top:16px">{{ $bdayCoupon->type === 'percent' ? $bdayCoupon->value.'%' : 'AED '.$bdayCoupon->value }} OFF</div>
      <p style="color:#ffe1e6;margin:8px 0 18px">{{ __('Happy birthday! Use code :code on your next renewal.', ['code' => $bdayCoupon->code]) }}</p>
      <a href="{{ route('book') }}?coupon={{ $bdayCoupon->code }}" class="btn btn-white btn-sm">{{ __('Renew with offer') }} →</a>
    </div>
  @endif
</div>

<div class="dgrid g3">
  <div class="card kpi"><span class="ico">🍛</span><div class="lbl">{{ __('Meals delivered') }}</div><div class="val" data-count="{{ $sub->used_days * $sub->meals }}">0</div><div class="delta">{{ $sub->used_days }} / {{ $sub->total_delivery_days }} {{ __('days') }}</div></div>
  <div class="card kpi"><span class="ico" style="background:var(--turmeric-100)">⏰</span><div class="lbl">{{ __('Next delivery') }}</div>
    @if($next)
      <div class="val">{{ $next['at']->format('g:i') }}<small style="font-size:18px"> {{ $next['at']->format('A') }}</small></div>
      <div class="delta">{{ $next['at']->isToday() ? __('Today') : ($next['at']->isTomorrow() ? __('Tomorrow') : __($next['at']->format('D')) . ' ' . $next['at']->format('d M')) }} · {{ __(ucfirst($next['slot'])) }}@if($next['dish']) · {{ $next['dish'] }}@endif</div>
    @else
      <div class="val">—</div><div class="delta">{{ __('No upcoming delivery') }}</div>
    @endif
  </div>
  <div class="card kpi"><span class="ico" style="background:var(--chilli-100)">💳</span><div class="lbl">{{ __('Plan amount') }}</div><div class="val">AED <span data-count="{{ $sub->total }}">0</span></div><div class="delta">{{ $sub->payment_status === 'paid' ? __('Paid') . ' · ' . optional($sub->paid_at)->format('d M') : __('Not paid yet') }}</div></div>
</div>

<div class="dgrid g21">
  <div class="card">
    <div class="card-h"><h3>{{ __('Today\'s meals') }} · {{ __(now()->format('l')) }}</h3><a href="{{ route('menu') }}">{{ __('Full menu') }} →</a></div>
    @if($todayMeals)
      <div class="today">
        @foreach($todayMeals as $slot => $m)
          <div class="m">
            <img src="{{ $m['dish']['image'] ?? asset('assets/img/dosa.jpg') }}" alt="">
            <div><small>{{ $slots[$slot]['icon'] }} {{ __($slots[$slot]['label']) }} · {{ $slots[$slot]['time'] }}</small><b>{{ $m['dish']['name'] ?? __('Chef\'s special') }}</b></div>
            @if($m['skipped'])<span class="pill grey">⏸️ {{ __('Skipped') }}</span>
            @elseif($m['swapped'])<span class="pill gold">🔄 {{ __('Changed') }}</span>
            @else<span class="pill">✓ {{ __('Scheduled') }}</span>@endif
          </div>
        @endforeach
      </div>
    @else
      <div class="notif-empty">{{ __('No delivery today.') }}</div>
    @endif
  </div>
  <div class="card">
    <div class="card-h"><h3>{{ __('Updates') }}</h3><a href="{{ route('account.notifications') }}">{{ __('View all') }} →</a></div>
    @forelse($unread as $n)
      <div class="notif unread"><span class="i" style="background:var(--leaf-100)">{{ $n->icon ?: '🔔' }}</span><div><b>{{ $n->title }}</b><p>{{ $n->body }}</p></div><time>{{ $n->created_at->diffForHumans(null, true, true) }}</time></div>
    @empty
      <div class="notif-empty">✅ {{ __('You are all caught up.') }}</div>
    @endforelse
    @if($pendingChanges)<div class="setrow"><span>🔄</span><div><b>{{ $pendingChanges }} {{ __('meal change request(s) waiting') }}</b><small>{{ __('We will confirm soon') }}</small></div></div>@endif
  </div>
</div>

<div class="dgrid g12">
  <div class="card">
    <div class="card-h"><h3>{{ __('Quick actions') }}</h3></div>
    <div class="dgrid" style="gap:12px">
      @foreach([[route('meal-change'),'🔄',__('Change a meal'),__('Before 8 PM for tomorrow')],[route('account.subscription').'#pause','⏸️',__('Pause / early stop'),__('1 day notice')],[route('book').'?plan='.($sub->plan->key ?? '').'&schedule='.$sub->schedule,'💳',__('Renew my plan'),__('Ends').' '.$sub->end_date->format('d M')],['tel:'.config('arusuvai.brand.support'),'📞',__('Call support'),config('arusuvai.brand.support')]] as $q)
        <a href="{{ $q[0] }}" class="today"><div class="m"><span style="width:46px;height:46px;border-radius:14px;background:var(--leaf-100);display:grid;place-items:center;font-size:20px">{{ $q[1] }}</span><div><b>{{ $q[2] }}</b><small>{{ $q[3] }}</small></div><span style="margin-left:auto;color:var(--muted)">→</span></div></a>
      @endforeach
    </div>
  </div>
  <div class="card">
    <div class="card-h"><h3>{{ __('Delivery calendar') }}</h3><div class="legend"><span><i style="background:var(--leaf-100)"></i>{{ __('Delivered') }}</span><span><i style="background:var(--turmeric)"></i>{{ __('Today') }}</span><span><i style="background:#f1ece2"></i>{{ __('Off day') }}</span></div></div>
    @include('account._calendar', ['sub' => $sub])
  </div>
</div>
@endif
@endsection
