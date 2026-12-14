@php
  $b = config('arusuvai.brand');
  $paidAt = $p->paid_at ?? $p->created_at;
  $forEmail = $forEmail ?? false;
  $green = '#123566'; $gold = '#C58A45'; $muted = '#6f685b'; $line = '#ebe1cd';
  $loginEmail = $user->email ?? $sub->email;
@endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $p->invoice_number }} · {{ $b['name'] }}</title>
  @unless($forEmail)
  <style>@media print { .no-print { display: none !important; } body { background: #fff !important; } }</style>
  @endunless
</head>
<body style="margin:0;padding:0;background:#f6eddc;font-family:Arial,Helvetica,sans-serif;color:#1c1a15">
@unless($forEmail)
  <div class="no-print" style="max-width:640px;margin:20px auto 0;text-align:right">
    <a href="{{ url()->previous() }}" style="color:{{ $green }};font-weight:bold;text-decoration:none;margin-right:16px">← Back</a>
    <button onclick="window.print()" style="background:{{ $green }};color:#fff;border:0;border-radius:999px;padding:10px 20px;font-weight:bold;cursor:pointer">🖨 Print / Save PDF</button>
  </div>
@endunless
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6eddc;padding:24px 12px">
  <tr><td align="center">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid {{ $line }}">
      {{-- Header --}}
      <tr><td style="background:{{ $green }};padding:26px 30px">
        <table role="presentation" width="100%"><tr>
          <td style="vertical-align:middle">
            <img src="{{ isset($message) ? $message->embed(public_path('assets/img/logo.png')) : asset('assets/img/logo.png') }}" alt="Arusuvai" width="44" height="44" style="border-radius:50%;background:#fff;vertical-align:middle">
            <span style="color:#fff;font-size:20px;font-weight:bold;vertical-align:middle;margin-left:10px">{{ $b['name'] }}</span>
          </td>
          <td align="right" style="color:{{ $gold }};font-size:13px;font-weight:bold;letter-spacing:2px">INVOICE</td>
        </tr></table>
      </td></tr>

      {{-- Greeting --}}
      <tr><td style="padding:28px 30px 8px">
        <p style="margin:0 0 6px;font-size:22px;font-weight:bold;color:{{ $green }}">Hi {{ $sub->name ?? ($user->name ?? 'there') }} 👋</p>
        <p style="margin:0;font-size:15px;line-height:1.6;color:#3a352c">Thank you! We have received your payment and your <b>{{ $sub->plan_name ?? 'meal plan' }}</b> is confirmed. Here is your invoice.</p>
      </td></tr>

      {{-- Invoice meta --}}
      <tr><td style="padding:18px 30px 0">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px">
          <tr>
            <td style="vertical-align:top;padding-bottom:12px;width:50%">
              <div style="color:{{ $muted }};font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:1px">Invoice no.</div>
              <div style="font-weight:bold;font-size:16px">{{ $p->invoice_number }}</div>
              <div style="color:{{ $muted }};font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:1px;margin-top:10px">Date</div>
              <div style="font-weight:bold">{{ $paidAt->format('d M Y, h:i A') }}</div>
              <div style="color:{{ $muted }};font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:1px;margin-top:10px">Booking reference</div>
              <div style="font-weight:bold">{{ $p->reference }}</div>
            </td>
            <td style="vertical-align:top;padding-bottom:12px">
              <div style="color:{{ $muted }};font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:1px">Billed to</div>
              <div style="font-weight:bold">{{ $sub->name ?? ($user->name ?? '') }}</div>
              <div style="color:#3a352c;line-height:1.5">{{ $sub->phone ?? '' }}<br>{{ $sub->email ?? ($user->email ?? '') }}<br>{{ $sub->address ?? '' }}</div>
            </td>
          </tr>
        </table>
      </td></tr>

      {{-- Line items --}}
      <tr><td style="padding:10px 30px 0">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-collapse:collapse">
          <tr style="background:#F7F3E9">
            <th align="left" style="padding:10px 12px;font-size:12px;color:{{ $muted }};text-transform:uppercase;letter-spacing:1px;border-bottom:1px solid {{ $line }}">Description</th>
            <th align="right" style="padding:10px 12px;font-size:12px;color:{{ $muted }};text-transform:uppercase;letter-spacing:1px;border-bottom:1px solid {{ $line }}">Amount</th>
          </tr>
          <tr>
            <td style="padding:14px 12px;border-bottom:1px solid {{ $line }}">
              <b>{{ $sub->plan_name ?? 'Meal plan' }} – 30 days</b><br>
              <span style="color:{{ $muted }};font-size:13px;line-height:1.6">
                {{ $sub ? $sub->schedule_label : '' }} · {{ $sub ? $sub->meals_label : '' }}<br>
                {{ $sub ? $sub->start_date->format('d M Y') . ' → ' . $sub->end_date->format('d M Y') : '' }}
              </span>
            </td>
            <td align="right" style="padding:14px 12px;border-bottom:1px solid {{ $line }};white-space:nowrap">AED {{ number_format($sub->amount ?? $p->amount, 2) }}</td>
          </tr>
          @if($sub && $sub->discount)
          <tr>
            <td style="padding:10px 12px;border-bottom:1px solid {{ $line }};color:#3a352c">Discount{{ $sub->coupon_code ? ' (' . $sub->coupon_code . ')' : '' }}</td>
            <td align="right" style="padding:10px 12px;border-bottom:1px solid {{ $line }};white-space:nowrap;color:#c73a1d">− AED {{ number_format($sub->discount, 2) }}</td>
          </tr>
          @endif
          <tr>
            <td style="padding:14px 12px;font-size:16px;font-weight:bold">Total paid</td>
            <td align="right" style="padding:14px 12px;font-size:22px;font-weight:bold;color:{{ $green }};white-space:nowrap">AED {{ number_format($p->amount, 2) }}</td>
          </tr>
        </table>
        <p style="margin:6px 12px 0;font-size:13px;color:{{ $muted }}">Paid by {{ $p->method === 'stripe' ? 'card / online (Stripe)' : 'cash' }} · Status: <b style="color:#245A96">PAID</b></p>
      </td></tr>

      {{-- Login details --}}
      <tr><td style="padding:24px 30px 0">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef4fb;border-radius:14px">
          <tr><td style="padding:18px 20px">
            <div style="font-size:16px;font-weight:bold;color:{{ $green }};margin-bottom:8px">🔐 Your Arusuvai account</div>
            @if($user)
              <table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.7">
                <tr><td style="color:{{ $muted }};padding-right:14px">Name</td><td><b>{{ $user->name }}</b></td></tr>
                <tr><td style="color:{{ $muted }};padding-right:14px">Login email</td><td><b>{{ $user->email }}</b></td></tr>
                <tr><td style="color:{{ $muted }};padding-right:14px">Password</td><td>the password you chose when you registered</td></tr>
              </table>
              <p style="margin:10px 0 14px;font-size:13.5px;color:#3a352c">Log in to see today's meals, change a meal, pause your plan or download this invoice again.</p>
              <a href="{{ route('login') }}" style="display:inline-block;background:{{ $green }};color:#fff;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:999px">Log in to my account →</a>
            @else
              <p style="margin:0 0 14px;font-size:14px;color:#3a352c;line-height:1.6">Create a free account with <b>{{ $loginEmail ?: 'your email' }}</b> to change meals, pause your plan and see your invoices online.</p>
              <a href="{{ route('register') }}" style="display:inline-block;background:{{ $green }};color:#fff;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:999px">Create my account →</a>
            @endif
          </td></tr>
        </table>
      </td></tr>

      {{-- Footer --}}
      <tr><td style="padding:24px 30px 28px;font-size:13px;color:{{ $muted }};line-height:1.7">
        Questions? Payment & support: <b>{{ $b['support'] }}</b> · Delivery: <b>{{ $b['delivery'] }}</b><br>
        {{ $b['name'] }} · {{ $b['address'] }}<br>
        <span style="font-size:12px">Early stop: inform us 1 day in advance. Used days are charged at AED {{ $sub->early_stop_rate ?? '' }}/day within the 30 days.</span>
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
