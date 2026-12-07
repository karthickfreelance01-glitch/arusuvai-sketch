@extends('layouts.dash', ['role' => 'admin'])
@section('title', __('Notifications'))
@section('page_title', __('Notifications'))
@section('page_sub', __('WhatsApp messages and dashboard alerts'))
@php $audiences = \App\Http\Controllers\Admin\MessageController::AUDIENCES; $t = $edit; @endphp
@section('content')
@if ($errors->any())
  <div class="alert">⚠️ {{ $errors->first() }}</div>
@endif
<div class="dgrid g21">
  <div class="card">
    <div class="card-h"><h3>📣 {{ __('Send a message') }}</h3></div>
    @if(!$template)
      <div class="notif-empty">{{ __('Create a template first.') }}</div>
    @else
    <form method="GET" action="{{ route('admin.notifications') }}" class="row-2" id="pick">
      <div class="field"><label>{{ __('Template') }}</label>
        <select class="select" name="template" onchange="this.form.submit()">@foreach($templates as $tp)<option value="{{ $tp->id }}" {{ $tp->id === $template->id ? 'selected' : '' }}>{{ $tp->name }}</option>@endforeach</select>
      </div>
      <div class="field"><label>{{ __('Audience') }}</label>
        <select class="select" name="audience" onchange="this.form.submit()">@foreach($audiences as $k => $l)<option value="{{ $k }}" {{ $audience === $k ? 'selected' : '' }}>{{ __($l) }}</option>@endforeach</select>
      </div>
    </form>
    <div class="label" style="margin:6px 0 10px">{{ $recipients->count() }} {{ __('customers') }} · {{ __('click to open WhatsApp with the message ready') }}</div>
    @forelse($recipients->take(100) as $s)
      <div class="setrow"><div><b>{{ $s->name }}</b><small>{{ $s->phone }} · {{ __($s->plan_name) }} · {{ __('ends') }} {{ $s->end_date->format('d M') }}</small></div>
        <a class="wa-link" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/\D/', '', $s->whatsapp ?: $s->phone) }}?text={{ rawurlencode($template->render($s)) }}">💬 {{ __('Send') }}</a></div>
    @empty
      <div class="notif-empty">{{ __('Nobody in this audience right now.') }}</div>
    @endforelse
    @if($recipients->whereNotNull('user_id')->count())
      <form method="POST" action="{{ route('admin.notifications.send') }}" style="margin-top:18px;padding-top:18px;border-top:1px solid var(--line)" data-confirm="{{ __('Post this message to the dashboards of these customers?') }}">
        @csrf
        <input type="hidden" name="template_id" value="{{ $template->id }}"><input type="hidden" name="audience" value="{{ $audience }}">
        <div class="field"><label>{{ __('Also show on their dashboard') }} — {{ __('title') }}</label><input class="input" name="title" value="{{ $template->name }}" required maxlength="150"></div>
        <button class="btn btn-spice" type="submit">🔔 {{ __('Post to') }} {{ $recipients->whereNotNull('user_id')->unique('user_id')->count() }} {{ __('dashboards') }}</button>
      </form>
    @endif
    @endif
  </div>
  <div class="dgrid" style="align-content:start">
    @if($template)
    <div class="phone">
      <div class="scr">
        <div class="wa-h"><img src="{{ asset('assets/img/logo.png') }}" alt="" style="width:34px;height:34px;border-radius:50%;background:#fff"><div><b style="font-size:14px">Arusuvai Star Restaurant LLC</b><br><small style="opacity:.8">{{ __('Business account') }}</small></div></div>
        <div class="bubble" style="white-space:pre-line">{{ $template->render($recipients->first()) }}</div>
      </div>
    </div>
    @endif
  </div>
</div>

<div class="dgrid g21">
  <div class="card">
    <div class="card-h"><h3>🗂️ {{ __('Templates') }}</h3><a href="{{ route('admin.notifications') }}#tpl-form" class="btn btn-sm">＋ {{ __('New template') }}</a></div>
    @foreach($templates as $tp)
      <div class="setrow"><div><b>{{ $tp->name }}</b><small>{{ \Illuminate\Support\Str::limit(str_replace("\n", ' ', $tp->body), 110) }}</small></div>
        <div class="actions">
          <a href="{{ route('admin.notifications', ['edit' => $tp->id]) }}#tpl-form" class="btn btn-ghost btn-xs">✏️</a>
          <form method="POST" action="{{ route('admin.templates.destroy', $tp) }}" class="inline-form" data-confirm="{{ __('Delete this template?') }}">@csrf @method('DELETE')<button class="btn btn-danger btn-xs" type="submit">🗑️</button></form>
        </div></div>
    @endforeach
  </div>
  <form class="card" id="tpl-form" method="POST" action="{{ $t ? route('admin.templates.update', $t) : route('admin.templates.store') }}">
    @csrf @if($t) @method('PUT') @endif
    <div class="card-h"><h3>{{ $t ? '✏️ ' . __('Edit template') : '＋ ' . __('New template') }}</h3>@if($t)<a href="{{ route('admin.notifications') }}">{{ __('Cancel') }}</a>@endif</div>
    <div class="field"><label>{{ __('Name') }} *</label><input class="input" name="name" value="{{ old('name', $t->name ?? '') }}" required maxlength="80"></div>
    <div class="field"><label>{{ __('Message') }} *</label><textarea class="textarea" name="body" rows="10" required>{{ old('body', $t->body ?? '') }}</textarea>
      <span class="hint">{{ __('Placeholders') }}: {name} {date} {plan} {reference} {total} {book_url} {menu_url} {change_url} {support} {delivery} {location}</span></div>
    <button class="btn btn-spice btn-block" type="submit">{{ $t ? __('Save changes') : __('Save template') }}</button>
  </form>
</div>
@endsection
@push('scripts')
<script>document.querySelectorAll('[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));</script>
@endpush
