@extends('layouts.dash', ['role' => 'admin'])
@section('title', __('Admin Dashboard'))
@section('page_title', __('Dashboard'))
@php
  $max = max(1, max($months));
  $delta = $lastMonth ? round(($thisMonth - $lastMonth) / $lastMonth * 100, 1) : null;
  $slots = config('arusuvai.meal_slots');
  $mixColors = ['#2e8b4e', '#d99a06', '#2b78c4', '#c73a1d', '#5f584b'];
@endphp

@section('content')
<div class="dgrid g4">
  <a href="{{ route('admin.subscribers', ['status' => 'active']) }}" class="card kpi dark" style="display:block"><span class="ico">👥</span><div class="lbl">{{ __('Active subscribers') }}</div><div class="val" data-count="{{ $activeCount }}">0</div><div class="delta">+{{ $newThisMonth }} {{ __('paid this month') }}</div></a>
  <a href="{{ route('admin.payments') }}" class="card kpi" style="display:block"><span class="ico">💰</span><div class="lbl">{{ __('Revenue this month') }}</div><div class="val">AED <span data-count="{{ $thisMonth }}">0</span></div><div class="delta {{ $delta !== null && $delta < 0 ? 'down' : '' }}">@if($delta !== null){{ $delta >= 0 ? '↑' : '↓' }} {{ abs($delta) }}% {{ __('vs last month') }}@else{{ __('net of refunds') }}@endif</div></a>
  <a href="#kitchen" class="card kpi" style="display:block"><span class="ico" style="background:var(--turmeric-100)">🍛</span><div class="lbl">{{ __('Meals today') }}</div><div class="val" data-count="{{ $mealsToday }}">0</div><div class="delta">@foreach($slotCounts as $s => $n){{ mb_substr(__($slots[$s]['label']), 0, 1) }} {{ $n }}@if(!$loop->last) · @endif @endforeach</div></a>
  <a href="{{ route('admin.subscribers', ['status' => 'renew']) }}" class="card kpi" style="display:block"><span class="ico" style="background:var(--chilli-100)">⏰</span><div class="lbl">{{ __('Renewals due (7 days)') }}</div><div class="val" data-count="{{ $renewals }}">0</div><div class="delta down">AED {{ number_format($renewalsAmount) }} {{ __('at stake') }}</div></a>
</div>

<div class="dgrid g21">
  <div class="card">
    <div class="card-h"><div><h3>{{ __('Monthly revenue') }}</h3><small class="muted" style="font-weight:600">AED · {{ __('last 12 months') }}</small></div><div class="seg" id="rv-seg"><span class="thumb"></span><button class="on" data-value="rev">{{ __('Chart') }}</button><button data-value="table">{{ __('Table') }}</button></div></div>
    <div class="bars" id="rv-bars" role="img" aria-label="{{ __('Monthly revenue') }}">
      @foreach($months as $m => $v)
        <div class="b {{ $loop->last ? 'hi' : '' }}" title="{{ __($m) }}: AED {{ number_format($v) }}">
          @if($loop->last || $v === max($months))<b style="font-size:12px">{{ $v >= 1000 ? round($v / 1000, 1) . 'k' : $v }}</b>@endif
          <span style="height:{{ max(2, round(max(0, $v) / $max * 100)) }}%"></span><small>{{ __($m) }}</small>
        </div>
      @endforeach
    </div>
    <div class="table-wrap" id="rv-table" style="display:none"><table class="t"><thead><tr>@foreach($months as $m => $v)<th>{{ __($m) }}</th>@endforeach</tr></thead><tbody><tr>@foreach($months as $v)<td>{{ number_format($v) }}</td>@endforeach</tr></tbody></table></div>
  </div>
  <div class="card">
    <div class="card-h"><h3>{{ __('Plan mix') }}</h3><small class="muted" style="font-weight:700">{{ $currentCount }} {{ __('current') }}</small></div>
    @if($currentCount)
      <div style="display:flex;height:18px;border-radius:6px;overflow:hidden;gap:2px;margin-bottom:22px">
        @foreach($planMix as $name => $n)<span style="width:{{ $n / $currentCount * 100 }}%;background:{{ $mixColors[$loop->index % 5] }}" title="{{ $name }}"></span>@endforeach
      </div>
      @foreach($planMix as $name => $n)
        <div class="setrow"><i style="width:12px;height:12px;border-radius:4px;background:{{ $mixColors[$loop->index % 5] }}"></i><div><b>{{ __($name) }}</b><small>{{ $n }} {{ __('subscribers') }}</small></div><b>{{ round($n / $currentCount * 100) }}%</b></div>
      @endforeach
      <div class="setrow"><span>📅</span><div><b>{{ __('With Sunday') }}</b><small>{{ __('Without Sunday') }}: {{ 100 - $withSundayPct }}%</small></div><b>{{ $withSundayPct }}%</b></div>
    @else
      <div class="notif-empty">{{ __('No running subscriptions yet.') }}</div>
    @endif
  </div>
</div>

<div class="dgrid g2">
  <div class="card" id="kitchen">
    <div class="card-h"><h3>🍳 {{ __('Kitchen today') }}</h3><span class="pill gold">{{ __(now()->format('l')) }}</span></div>
    @foreach($slotCounts as $slot => $n)
      <div style="padding:12px 0;border-bottom:1px solid #f2ebdc">
        <div class="flex between"><b>{{ $slots[$slot]['icon'] }} {{ __($slots[$slot]['label']) }} · {{ $n }}</b><small class="muted">{{ $slots[$slot]['time'] }}</small></div>
        <small class="muted">{{ $menuToday[$slot]['name'] ?? __('No dish on the menu') }}</small>
        <div class="progress" style="margin-top:8px"><span style="width:{{ $mealsToday ? round($n / $mealsToday * 100) : 0 }}%"></span></div>
      </div>
    @endforeach
    @if($skipsToday)<p class="muted" style="margin:12px 0 0">⏸️ {{ $skipsToday }} {{ __('skipped meal(s) today') }}</p>@endif
    <a href="{{ route('admin.requests') }}#tomorrow" class="btn btn-ghost btn-sm" style="margin-top:14px">🧾 {{ __('Tomorrow\'s changes') }}</a>
  </div>
  <div class="card">
    <div class="card-h"><h3>⚡ {{ __('Needs attention') }}</h3></div>
    @php
      $att = [
        ['🔄','var(--turmeric-100)',$attention['changes'],__('meal change requests'),__('Approve before tonight'),route('admin.requests')],
        ['⏸️','var(--cream-2)',$attention['requests'],__('pause / stop requests'),__('Approve and refund'),route('admin.requests')],
        ['⏰','var(--chilli-100)',$renewals,__('renewals due'),__('Send WhatsApp reminder'),route('admin.notifications', ['audience' => 'renew'])],
        ['💵','var(--sky-100)',$attention['cash'],__('cash payments pending'),__('Collect & mark paid'),route('admin.subscribers', ['status' => 'pending'])],
        ['🎂','var(--leaf-100)',$attention['birthdays'],__('birthdays this week'),__('Send a birthday offer'),route('admin.marketing')],
      ];
    @endphp
    @foreach($att as $a)
      <a href="{{ $a[5] }}" class="notif" style="padding:12px 0;{{ $a[2] ? '' : 'opacity:.55' }}"><span class="i" style="background:{{ $a[1] }}">{{ $a[0] }}</span><div><b>{{ $a[2] }} {{ $a[3] }}</b><p>{{ $a[4] }}</p></div><time>→</time></a>
    @endforeach
  </div>
</div>

<div class="card">
  <div class="card-h"><h3>{{ __('Latest bookings') }}</h3><a href="{{ route('admin.subscribers') }}">{{ __('View all') }} →</a></div>
  @include('admin._subs_table', ['rows' => $latest])
</div>
@endsection

@push('scripts')
<script>initSeg(document.getElementById('rv-seg'), v => { document.getElementById('rv-bars').style.display = v === 'rev' ? 'flex' : 'none'; document.getElementById('rv-table').style.display = v === 'table' ? 'block' : 'none'; });</script>
@endpush
