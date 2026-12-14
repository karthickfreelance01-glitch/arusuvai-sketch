{{-- Subscriptions table: $rows (collection or paginator) --}}
@php $colors = ['#c73a1d','#245A96','#C58A45','#2b78c4','#a82e15','#1a4a85','#9a6a2c','#5f584b','#2f6fb8','#17518a']; @endphp
@if($rows->isEmpty())
  <div class="empty-state"><div class="ico">👥</div><h3>{{ __('No subscribers found') }}</h3><p class="muted">{{ __('Bookings from the website and ones you add appear here.') }}</p></div>
@else
<div class="table-wrap">
  <table class="t" id="subs">
    <thead><tr><th>{{ __('Customer') }}</th><th>{{ __('Address') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Dates') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
    <tbody>
    @foreach($rows as $r)
      <tr>
        <td><a href="{{ route('admin.subscribers.show', $r) }}" class="who"><span class="av" style="background:{{ $colors[$r->id % count($colors)] }}">{{ collect(preg_split('/\s+/', trim($r->name)))->filter()->take(2)->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('') }}</span><div><b>{{ $r->name }}</b><small>{{ $r->phone }} · {{ $r->reference }}</small></div></a></td>
        <td class="muted" style="white-space:normal;min-width:160px">{{ $r->address }}</td>
        <td><b>{{ __($r->plan_name) }}</b><br><small class="muted">{{ __($r->schedule_label) }}</small></td>
        <td><b>AED {{ $r->total }}</b><br><small class="muted">{{ $r->pay_method === 'stripe' ? __('Online') : __('Cash') }}</small></td>
        <td>{{ $r->start_date->format('d M') }} – {{ $r->end_date->format('d M') }}</td>
        <td><span class="{{ $r->status_pill }}"><span class="dot"></span> {{ __($r->status_label) }}</span></td>
        <td style="white-space:nowrap"><a href="https://wa.me/{{ preg_replace('/\D/', '', $r->whatsapp ?: $r->phone) }}" target="_blank" rel="noopener" title="WhatsApp">💬</a> &nbsp;<a href="{{ route('admin.subscribers.show', $r) }}" title="{{ __('Open') }}">→</a></td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
@endif
