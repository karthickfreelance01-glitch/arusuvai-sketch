@extends('layouts.dash', ['role' => 'customer'])
@section('title', __('Notifications'))
@section('page_title', __('Notifications'))
@php $bg = ['delivery' => 'var(--turmeric-100)', 'offer' => 'var(--chilli-100)', 'account' => 'var(--leaf-100)']; @endphp

@section('content')
<div class="dgrid g21">
  <div class="card">
    <div class="card-h">
      <div class="seg" id="nf-seg"><span class="thumb"></span><button class="on" data-value="all">{{ __('All') }}</button><button data-value="delivery">🍛 {{ __('Meals') }}</button><button data-value="offer">🎁 {{ __('Offers') }}</button><button data-value="account">💳 {{ __('Account') }}</button></div>
      @if($items->whereNull('read_at')->count())
        <form method="POST" action="{{ route('account.notifications.read') }}" class="inline-form">@csrf<button type="submit" class="btn btn-ghost btn-sm">✓ {{ __('Mark all read') }}</button></form>
      @endif
    </div>
    @forelse($items as $n)
      <div class="notif {{ $n->read_at ? '' : 'unread' }}" data-type="{{ $n->type }}"><span class="i" style="background:{{ $bg[$n->type] ?? 'var(--cream-2)' }}">{{ $n->icon ?: '🔔' }}</span><div><b>{{ $n->title }}</b><p style="white-space:pre-line">{{ $n->body }}</p></div><time title="{{ $n->created_at->format('d M Y H:i') }}">{{ $n->created_at->diffForHumans(null, true, true) }}</time></div>
    @empty
      <div class="empty-state"><div class="ico">🔔</div><h3>{{ __('No notifications yet') }}</h3><p class="muted">{{ __('Payment receipts, meal change confirmations and offers will appear here.') }}</p></div>
    @endforelse
  </div>
  <div class="card" style="align-self:start">
    <div class="card-h"><h3>{{ __('How we reach you') }}</h3></div>
    <form method="POST" action="{{ route('account.notifications.prefs') }}">
      @csrf
      @foreach([['whatsapp','💬','WhatsApp',__('Delivery & renewal alerts')],['sms','📱','SMS',__('Important updates')],['email','✉️',__('Email'),__('Receipts & invoices')],['offers','🎁',__('Offers'),__('Birthday, festival offers')]] as $p)
        <div class="setrow"><span style="font-size:22px">{{ $p[1] }}</span><div><b>{{ $p[2] }}</b><small>{{ $p[3] }}</small></div><label class="switch"><input type="checkbox" name="{{ $p[0] }}" value="1" {{ ($prefs[$p[0]] ?? true) ? 'checked' : '' }}><span></span></label></div>
      @endforeach
      <button type="submit" class="btn btn-block" style="margin-top:16px">{{ __('Save preferences') }}</button>
    </form>
    <p class="muted" style="font-size:13px;margin-top:12px">{{ __('WhatsApp') }}: {{ $user->whatsapp ?: $user->phone ?: '—' }} · {{ __('Email') }}: {{ $user->email }}</p>
  </div>
</div>
@endsection
@push('scripts')
<script>initSeg(document.getElementById('nf-seg'), v => document.querySelectorAll('.notif[data-type]').forEach(n => n.style.display = v === 'all' || n.dataset.type === v ? 'flex' : 'none'));</script>
@endpush
