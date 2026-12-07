@extends('layouts.dash', ['role' => 'admin'])
@section('title', __('Requests'))
@section('page_title', __('Customer requests'))
@section('page_sub', __('Meal changes, pauses and early stops'))
@php $slots = config('arusuvai.meal_slots'); $pill = ['pending' => 'pill sky', 'approved' => 'pill', 'rejected' => 'pill red']; @endphp
@section('content')
<div class="tabs-link">
  <a href="{{ route('admin.requests') }}" class="{{ $show === 'pending' ? 'on' : '' }}">{{ __('Waiting') }}</a>
  <a href="{{ route('admin.requests', ['show' => 'all']) }}" class="{{ $show === 'all' ? 'on' : '' }}">{{ __('All') }}</a>
</div>

<div class="dgrid g21">
  <div class="card">
    <div class="card-h"><h3>🔄 {{ __('Meal changes') }}</h3><span class="muted" style="font-weight:700">{{ $changes->count() }}</span></div>
    @if($changes->isEmpty())
      <div class="notif-empty">✅ {{ __('No meal change requests.') }}</div>
    @else
    <div class="table-wrap"><table class="t">
      <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Change') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
      <tbody>
      @foreach($changes as $c)
        <tr>
          <td><b>{{ $c->date->format('D d M') }}</b><br><small class="muted">{{ $c->created_at->diffForHumans() }}</small></td>
          <td>@if($c->subscription)<a href="{{ route('admin.subscribers.show', $c->subscription) }}"><b>{{ $c->subscription->name }}</b></a><br><small class="muted">{{ $c->subscription->address }}</small>@endif</td>
          <td style="white-space:normal;min-width:200px"><b>{{ __($c->type_label) }}</b>: {{ $c->summary }}@if($c->note)<br><small class="muted">“{{ $c->note }}”</small>@endif @if($c->admin_note)<br><small class="muted">{{ __('Reply') }}: {{ $c->admin_note }}</small>@endif</td>
          <td><span class="{{ $pill[$c->status] }}">{{ __(ucfirst($c->status)) }}</span></td>
          <td>
            @if($c->status === 'pending')
              <div class="actions">
                <form method="POST" action="{{ route('admin.meal-changes.action', [$c, 'approve']) }}" class="inline-form">@csrf<button class="btn btn-xs" type="submit">✓ {{ __('Approve') }}</button></form>
                <form method="POST" action="{{ route('admin.meal-changes.action', [$c, 'reject']) }}" class="inline-form" data-reason="{{ __('Reason for the customer (optional)') }}">@csrf<input type="hidden" name="admin_note"><button class="btn btn-danger btn-xs" type="submit">✕</button></form>
              </div>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    @endif
  </div>

  <div class="card" style="align-self:start" id="tomorrow">
    <div class="card-h"><h3>🧾 {{ __('Tomorrow\'s changes') }}</h3><small class="muted" style="font-weight:700">{{ today()->addDay()->format('D d M') }}</small></div>
    @forelse($tomorrow as $c)
      <div class="setrow"><span>{{ ['swap' => '🍛', 'location' => '📍', 'skip' => '⏸️'][$c->type] }}</span><div><b>{{ $c->subscription->name ?? '' }}</b><small>{{ $c->summary }}</small></div></div>
    @empty
      <div class="notif-empty">{{ __('No approved changes for tomorrow.') }}</div>
    @endforelse
  </div>
</div>

<div class="card">
  <div class="card-h"><h3>⏸️ {{ __('Pause & early stop') }}</h3></div>
  @if($requests->isEmpty())
    <div class="notif-empty">✅ {{ __('No pause or stop requests.') }}</div>
  @else
  <div class="table-wrap"><table class="t">
    <thead><tr><th>{{ __('Customer') }}</th><th>{{ __('Request') }}</th><th>{{ __('Dates') }}</th><th>{{ __('Refund') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
    <tbody>
    @foreach($requests as $r)
      @php $paidOnline = $r->subscription && $r->subscription->payments()->where('status', 'succeeded')->whereNotNull('stripe_payment_intent')->exists(); @endphp
      <tr>
        <td>@if($r->subscription)<a href="{{ route('admin.subscribers.show', $r->subscription) }}"><b>{{ $r->subscription->name }}</b></a><br><small class="muted">{{ __($r->subscription->plan_name) }} · {{ $r->subscription->reference }}</small>@endif</td>
        <td><b>{{ $r->type === 'pause' ? '⏸️ '.__('Pause') : '⏹️ '.__('Stop early') }}</b>@if($r->reason)<br><small class="muted">“{{ $r->reason }}”</small>@endif</td>
        <td>{{ $r->from_date->format('d M') }}@if($r->to_date) – {{ $r->to_date->format('d M') }}@endif</td>
        <td>{{ $r->type === 'stop' ? 'AED '.($r->status === 'pending' && $r->subscription ? $r->subscription->refundIfStoppedOn($r->from_date) : $r->refund_amount) : '—' }}</td>
        <td><span class="{{ $pill[$r->status] }}">{{ __(ucfirst($r->status)) }}</span>@if($r->admin_note)<br><small class="muted">{{ $r->admin_note }}</small>@endif</td>
        <td>
          @if($r->status === 'pending')
            <div class="actions">
              <form method="POST" action="{{ route('admin.requests.action', [$r, 'approve']) }}" class="inline-form" data-confirm="{{ $r->type === 'stop' ? __('Stop this plan and record the refund?') : __('Approve this pause? The end date moves back.') }}">@csrf
                @if($r->type === 'stop' && $paidOnline)<label class="check" style="font-size:12.5px;margin-bottom:6px"><input type="checkbox" name="stripe_refund" value="1" checked> {{ __('Refund to card (Stripe)') }}</label>@endif
                <button class="btn btn-xs" type="submit">✓ {{ __('Approve') }}</button></form>
              <form method="POST" action="{{ route('admin.requests.action', [$r, 'reject']) }}" class="inline-form" data-reason="{{ __('Reason for the customer (optional)') }}">@csrf<input type="hidden" name="admin_note"><button class="btn btn-danger btn-xs" type="submit">✕</button></form>
            </div>
          @endif
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
  @endif
</div>
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
document.querySelectorAll('[data-reason]').forEach(f => f.addEventListener('submit', e => {
  const r = prompt(f.dataset.reason, '');
  if (r === null) { e.preventDefault(); return; }
  f.querySelector('[name=admin_note]').value = r;
}));
</script>
@endpush
