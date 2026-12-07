@extends('layouts.dash', ['role' => 'admin'])
@section('title', __('Subscribers'))
@section('page_title', __('Subscribers'))
@section('page_sub', $counts['active'] . ' ' . __('active') . ' · ' . $counts['renew'] . ' ' . __('renewals due'))
@section('content')
<div class="dgrid g4">
  @foreach([['active','✅',__('Active')],['renew','⏰',__('Renew soon')],['paused','⏸️',__('Paused')],['pending','💵',__('Awaiting payment')]] as $k)
    <a href="{{ route('admin.subscribers', ['status' => $k[0]]) }}" class="card kpi" style="display:block"><span class="ico">{{ $k[1] }}</span><div class="lbl">{{ $k[2] }}</div><div class="val">{{ $counts[$k[0]] }}</div></a>
  @endforeach
</div>
<div class="card">
  <div class="toolbar">
    <div class="tabs-link">
      @foreach(\App\Http\Controllers\Admin\SubscriptionController::FILTERS as $v => $l)
        <a href="{{ route('admin.subscribers', array_filter(['status' => $v === 'all' ? null : $v, 'q' => $q])) }}" class="{{ $filter === $v ? 'on' : '' }}">{{ __($l) }}</a>
      @endforeach
    </div>
    <div class="toolbar-row">
      <form method="GET" action="{{ route('admin.subscribers') }}" class="search-box" role="search">
        <span aria-hidden="true">🔍</span>
        @if($filter !== 'all')<input type="hidden" name="status" value="{{ $filter }}">@endif
        <input name="q" value="{{ $q }}" placeholder="{{ __('Name, phone, reference, building') }}" aria-label="{{ __('Search subscribers') }}">
        @if($q !== '')<a href="{{ route('admin.subscribers', array_filter(['status' => $filter === 'all' ? null : $filter])) }}" class="clear" title="{{ __('Clear') }}">✕</a>@endif
        <button class="btn btn-sm" type="submit">{{ __('Search') }}</button>
      </form>
      <a href="{{ route('admin.subscribers.create') }}" class="btn btn-spice btn-sm">＋ {{ __('Add subscriber') }}</a>
    </div>
  </div>
  @include('admin._subs_table', ['rows' => $subs])
  @include('partials.pager', ['p' => $subs])
</div>
@endsection
