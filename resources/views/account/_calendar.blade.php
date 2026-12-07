{{-- Delivery calendar for one subscription: $sub --}}
@php
  $calStart = $sub->start_date->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
  $calEnd = $sub->end_date->copy()->endOfWeek(\Carbon\Carbon::SUNDAY);
  $todayD = today();
@endphp
<div class="cal">
  @foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d)<div class="h">{{ __($d) }}</div>@endforeach
  @for($d = $calStart->copy(); $d->lte($calEnd); $d->addDay())
    @php
      $in = $d->betweenIncluded($sub->start_date, $sub->end_date);
      $cls = !$in ? 'x' : (!$sub->deliversOn($d) ? 'off' : ($d->eq($todayD) ? 'today' : ($d->lt($todayD) ? 'ok' : 'up')));
    @endphp
    <div class="d {{ $cls }}" title="{{ $d->format('D d M') }}">{{ $d->format('j') }}</div>
  @endfor
</div>
