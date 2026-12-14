@extends('layouts.site')
@section('title', __('30 Days Meal Plan'))

@php
  $b = config('arusuvai.brand');
  $plans = \App\Support\PlanStore::active();
  $planColors = ['turmeric' => ['gold', 'rgba(197,138,69,.18)'], 'leaf' => ['', 'var(--leaf-100)'], 'sky' => ['sky', 'var(--sky-100)'], 'chilli' => ['red', 'var(--chilli-100)']];
  $schedules = config('arusuvai.schedules');
  $menu = \App\Support\Menu::week();
  $menuJs = collect($menu)->map(fn ($slots) => collect($slots)->filter()->map(fn ($dishes) => [$dishes[0]['name'], $dishes[0]['image'], $dishes[0]['region']]))->all();
  $minPrice = collect($plans)->flatMap(fn ($p) => $p['prices'])->min() ?? 0;
  $rates = collect($plans)->sortBy('meals')->map(fn ($p) => $p['early_stop']);
  $slots = config('arusuvai.meal_slots');
  $today = now()->format('l');
@endphp

@section('content')
{{-- ============ HERO BANNER ============ --}}
@php
  $heroSlides = [
    ['storefront.jpg', 'Arusuvai Star Restaurant storefront, Al Quoz', '50% 18%'],
    ['mural.jpg',      'Tamil village mural in our dining area',        '35% 45%'],
    ['dining.jpg',     'Our dining hall',                               '50% 55%'],
    ['kitchen.jpg',    'Our kitchen team cooking fresh',                '60% 45%'],
  ];
@endphp
<section class="hero-banner">
    <div class="hb-stage" data-hero-slider>
      @foreach($heroSlides as $i => $s)
        <figure class="hb-slide{{ $i === 0 ? ' is-active' : '' }}">
          <img src="{{ asset('assets/img/hero/'.$s[0]) }}" alt="{{ $s[1] }}" style="object-position:{{ $s[2] }}" decoding="async" @if($i === 0) fetchpriority="high" @endif>
        </figure>
      @endforeach
      <button type="button" class="hb-arrow hb-prev" data-hero-prev aria-label="Previous photo"><svg viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg></button>
      <button type="button" class="hb-arrow hb-next" data-hero-next aria-label="Next photo"><svg viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"/></svg></button>
      <div class="hb-dots">
        @foreach($heroSlides as $i => $s)
          <button type="button" class="hb-dot{{ $i === 0 ? ' is-active' : '' }}" aria-label="Show photo {{ $i + 1 }}"><span><i></i></span></button>
        @endforeach
      </div>
    </div>
</section>

{{-- ============ PLANS ============ --}}
<section class="section" id="plans">
  <div class="container">
    <div class="section-head center reveal">
      <span class="eyebrow">{{ __('30 Days Meal Plan') }}</span>
      <h2>{{ __('Pick a plan that fits your week') }}</h2>
      <p>{{ __('One month payment in advance. Choose the days you need — we cook, pack and deliver.') }}</p>
    </div>

    <div class="plans">
      @foreach($plans as $k => $p)
        @php $pc = $planColors[$p['color'] ?? 'leaf'] ?? $planColors['leaf']; $feat = !empty($p['featured']); @endphp
        <article class="plan {{ $feat ? 'featured' : '' }} reveal d{{ min($loop->iteration, 4) }}" data-plan="{{ $k }}">
          @if(!empty($p['badge']))<span class="pill {{ $pc[0] }} tag">{{ __($p['badge']) }}</span>@endif
          <div class="icon" style="background:{{ $pc[1] }}">{{ $p['icon'] ?? '🍛' }}</div>
          <h3>{{ __($p['name']) }}</h3>
          <div class="sub">{{ __($p['subtitle']) }}</div>
          <div class="prices">
            @foreach($schedules as $sk => $s)
              @if(isset($p['prices'][$sk]))
                <a href="{{ route('book') }}?plan={{ $k }}&schedule={{ $sk }}" class="pr">
                  <small>{{ __($s['label']) }}</small>
                  <b><span>AED</span>{{ $p['prices'][$sk] }}</b>
                  <em>{{ $s['short'] }}</em>
                </a>
              @endif
            @endforeach
          </div>
          <div class="per">{{ __('per month') }} · <b>{{ __('Early stop') }}: AED {{ $p['early_stop'] }}/{{ __('day') }}</b></div>
          <ul>@foreach($p['perks'] ?? [] as $perk)<li>{{ __($perk) }}</li>@endforeach</ul>
          <a href="{{ route('book') }}?plan={{ $k }}" class="btn {{ $feat ? 'btn-gold' : 'btn-ghost' }} btn-block">{{ __('Choose this plan') }} <span class="arrow">→</span></a>
        </article>
      @endforeach
    </div>
    <div class="plans-note reveal">
      <span>💳 {{ __('Pay securely by card, Apple Pay or Google Pay') }}</span>
      <span>🔄 {{ __('Change your meal any time') }}</span>
      <span>⏸️ {{ __('Early stop with 1 day notice') }}</span>
    </div>
    <div class="areas-band reveal">
      <div class="ab-head"><span class="ab-ico">🚚</span><div><b>{{ __('Available Delivery Areas') }}</b><small>{{ __('Monthly mess service delivered daily to') }}</small></div></div>
      <div class="ab-list">@foreach($b['delivery_areas'] ?? [] as $area)<span>📍 {{ $area }}</span>@endforeach</div>
      <a href="tel:{{ $b['support'] }}" class="btn btn-sm">📞 {{ $b['support'] }}</a>
    </div>
  </div>
</section>

{{-- ============ HOW IT WORKS ============ --}}
<section class="section bg-leaf kolam" style="background-color:var(--leaf-900)">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow" style="color:var(--turmeric)">{{ __('How it works') }}</span>
      <h2>{{ __('From our kitchen to your room in four easy steps') }}</h2>
    </div>
    <div class="steps">
      <div class="step reveal d1"><span class="ico">📝</span><h3>{{ __('Register') }}</h3><p>{{ __('Sign up with your mobile number or email in under a minute.') }}</p></div>
      <div class="step reveal d2"><span class="ico">🍽️</span><h3>{{ __('Choose your plan') }}</h3><p>{{ __('Pick 1, 2 or 3 meals and the days of the week you need.') }}</p></div>
      <div class="step reveal d3"><span class="ico">💳</span><h3>{{ __('Pay online') }}</h3><p>{{ __('Pay the month in advance securely with Stripe.') }}</p></div>
      <div class="step reveal d4"><span class="ico">🛵</span><h3>{{ __('Enjoy your meals') }}</h3><p>{{ __('Hot, homely food delivered to your door every day.') }}</p></div>
    </div>
  </div>
</section>

{{-- ============ MENU PREVIEW ============ --}}
<section class="section">
  <div class="container">
    <div class="flex between wrap" style="align-items:flex-end;margin-bottom:34px">
      <div class="section-head reveal" style="margin:0">
        <span class="eyebrow">{{ __('This week\'s menu') }}</span>
        <h2>{{ __('A different taste every day') }}</h2>
      </div>
      <a href="{{ route('menu') }}" class="btn btn-ghost reveal">{{ __('Full weekly menu') }} <span class="arrow">→</span></a>
    </div>
    <div class="day-tabs reveal" id="day-tabs">
      @foreach($menu as $day => $meals)
        <button type="button" class="day-tab {{ $day === $today ? 'on' : '' }}" data-day="{{ $day }}"><small>{{ __(substr($day,0,3)) }}</small><b>{{ __($day) }}</b></button>
      @endforeach
    </div>
    <div class="meal-cards" id="meal-cards"></div>
  </div>
</section>

{{-- ============ FEATURES BENTO ============ --}}
<section class="section bg-paper">
  <div class="container">
    <div class="section-head center reveal">
      <span class="eyebrow">{{ __('More than a restaurant') }}</span>
      <h2>{{ __('Everything you need, in one simple app') }}</h2>
    </div>
    <div class="bento">
      <div class="tile t-a reveal">
        <div class="ico" style="background:rgba(255,255,255,.1)">🍛</div>
        <h3>{{ __('Fresh, home-style meals') }}</h3>
        <p>{{ __('Tamil Nadu and Kerala dishes cooked fresh in our Al Quoz kitchen every day.') }}</p>
        <a href="{{ route('menu') }}" class="btn btn-gold" style="margin-top:22px">{{ __('See the menu') }} <span class="arrow">→</span></a>
        <div class="kitchen-mini"><img src="{{ asset('assets/img/sadya.jpg') }}" alt="Kerala sadya"></div>
      </div>
      <div class="tile t-b reveal d1">
        <div class="ico" style="background:rgba(255,255,255,.4)">💳</div>
        <h3>{{ __('Easy payments') }}</h3>
        <p>{{ __('Pay the month in advance securely online.') }}</p>
      </div>
      <div class="tile t-c reveal d2">
        <div class="ico" style="background:rgba(255,255,255,.15)">🎂</div>
        <h3>{{ __('Birthday treat') }}</h3>
        <p>{{ __('A special sweet and 20% off on your birthday month — on us.') }}</p>
      </div>
      <div class="tile t-d reveal">
        <div class="ico">🗣️</div>
        <h3>{{ __('Your language') }}</h3>
        <p>{{ __('Use the app in the language you are most comfortable with.') }}</p>
        <div class="lang-pills"><span>English</span><span>தமிழ்</span><span>മലയാളം</span><span>हिन्दी</span></div>
      </div>
      <div class="tile t-e reveal d1">
        <div class="ico" style="background:var(--turmeric-100)">🔔</div>
        <h3>{{ __('Smart notifications') }}</h3>
        <p>{{ __('WhatsApp, SMS and app alerts for delivery, renewal and offers.') }}</p>
      </div>
      <div class="tile t-f reveal d2">
        <div class="ico" style="background:var(--chilli-100)">🔄</div>
        <h3>{{ __('Flexible plans') }}</h3>
        <p>{{ __('Change meals, pause on leave days, or stop early with 1 day notice.') }}</p>
      </div>
    </div>
  </div>
</section>

{{-- ============ EARLY STOP CALCULATOR ============ --}}
<section class="section">
  <div class="container-sm">
    <div class="section-head center reveal">
      <span class="eyebrow">{{ __('Early Stopping Policy') }}</span>
      <h2>{{ __('Need to stop early? It\'s fair and simple.') }}</h2>
      <p>{{ __('Inform us 1 day in advance. Days you used are charged at the per-day rate and the balance is returned to you.') }}</p>
    </div>
    <div class="calc reveal">
      <div class="l">
        <div class="label" style="margin-bottom:10px">{{ __('Your plan') }}</div>
        <div class="opts c3" style="margin-bottom:26px">
          @foreach($plans as $k => $cp)
            <label class="opt"><input type="radio" name="calc-plan" value="{{ $k }}" {{ $loop->first ? 'checked' : '' }}><div class="box"><span class="t">{{ __($cp['name']) }}</span><span class="s">AED {{ $plans[$k]['early_stop'] }}/{{ __('day') }}</span></div></label>
          @endforeach
        </div>
        <div class="flex between"><span class="label">{{ __('Days used before stopping') }}</span><b id="calc-days-lbl" style="font-family:var(--f-display);font-size:26px">10</b></div>
        <input type="range" class="range" id="calc-days" min="1" max="29" value="10" style="margin-top:14px">
        <div class="flex between muted" style="font-size:12px;font-weight:700;margin-top:6px"><span>1</span><span>29</span></div>
      </div>
      <div class="r">
        <span class="muted" style="font-weight:700">{{ __('Estimated refund') }}</span>
        <div class="big-num">AED <span id="calc-refund">0</span></div>
        <div class="calc-rows">
          <div><span>{{ __('Monthly plan (with Sunday)') }}</span><span id="calc-paid">0</span></div>
          <div><span>{{ __('Used days × per-day rate') }}</span><span id="calc-used">0</span></div>
        </div>
        <p class="muted" style="font-size:13px;margin-top:16px">{{ __('Applies within the 30 days subscription. Final amount confirmed by our team.') }}</p>
      </div>
    </div>
  </div>
</section>

{{-- ============ TESTIMONIALS ============ --}}
<section class="section bg-paper">
  <div class="container">
    <div class="section-head center reveal">
      <span class="eyebrow">{{ __('Loved by our customers') }}</span>
      <h2>{{ __('Tastes like home, they say') }}</h2>
    </div>
    <div class="quotes">
      <div class="quote reveal d1"><div class="stars">★★★★★</div><p>“{{ __('The sambar and poriyal taste exactly like my amma\'s cooking. Delivery is always on time before my shift.') }}”</p><div class="who"><span style="background:#245A96">SK</span><div><b>Senthil Kumar</b><br><small class="muted">{{ __('3 Meals Plan · 8 months') }}</small></div></div></div>
      <div class="quote reveal d2"><div class="stars">★★★★★</div><p>“{{ __('Sunday sadya is the highlight of my week! Very clean packing and the price is very fair.') }}”</p><div class="who"><span style="background:#C58A45">AM</span><div><b>Anoop Menon</b><br><small class="muted">{{ __('2 Meals Plan · 1 year') }}</small></div></div></div>
      <div class="quote reveal d3"><div class="stars">★★★★★</div><p>“{{ __('I can change my meal from my phone. Very professional service.') }}”</p><div class="who"><span style="background:#1a4a85">RJ</span><div><b>Rahul Joshi</b><br><small class="muted">{{ __('1 Meal Plan · 4 months') }}</small></div></div></div>
    </div>
  </div>
</section>

{{-- ============ FAQ ============ --}}
<section class="section">
  <div class="container-sm">
    <div class="section-head center reveal"><span class="eyebrow">FAQ</span><h2>{{ __('Questions? We have answers.') }}</h2></div>
    <div class="faq reveal">
      <details open><summary>{{ __('How do I pay for my plan?') }}</summary><p>{{ __('One month payment should be made in advance at the time of registration. Pay online by card, Apple Pay or Google Pay through our secure Stripe checkout, or contact us on 0566199944.') }}</p></details>
      <details><summary>{{ __('Which areas do you deliver to?') }}</summary><p>{{ __('We deliver our monthly mess service to these areas:') }} <b>{{ implode(', ', $b['delivery_areas'] ?? []) }}</b>. {{ __('For delivery enquiries call') }} {{ implode(' / ', $b['phones'] ?? [$b['support']]) }}.</p></details>
      <details><summary>{{ __('Can I change my meal?') }}</summary><p>{{ __('Yes. Use the Meal Change page or your dashboard to swap a meal or change the delivery location for the next day.') }}</p></details>
      <details><summary>{{ __('What if I want to stop early?') }}</summary><p>{{ __('Inform us 1 day in advance. Used days are charged at the plan\'s per-day rate, within the 30 days subscription:') }} {{ collect($plans)->sortBy('meals')->map(fn ($p) => __($p['name']).' AED '.$p['early_stop'])->implode(' · ') }}.</p></details>
    </div>
  </div>
</section>

{{-- ============ CTA ============ --}}
<section class="container">
  <div class="cta-band reveal">
    <div>
      <h2>{{ __('Ready for real home food?') }}</h2>
      <p>{{ __('Tell us your preferred meal plan and starting date. We look forward to serving you!') }} 😊</p>
      <div class="flex wrap" style="margin-top:26px">
        <a href="{{ route('book') }}" class="btn btn-white btn-lg">{{ __('Book Now') }} <span class="arrow">→</span></a>
        <a href="{{ route('menu') }}" class="btn btn-ghost-light btn-lg">{{ __('View Menu') }}</a>
      </div>
    </div>
    <div class="contact-cards">
      <a class="cc" href="tel:{{ $b['support'] }}"><i>📞</i><div><small>{{ __('Main Number · Orders & Support') }}</small><b>{{ $b['support'] }}</b></div></a>
      <div class="cc"><i>☎️</i><div><small>{{ __('Other Contact Numbers') }}</small><b>@foreach(array_slice($b['phones'] ?? [], 1) as $ph)<a href="tel:{{ $ph }}">{{ $ph }}</a>@if(!$loop->last) · @endif @endforeach</b></div></div>
      <div class="cc"><i>🚚</i><div><small>{{ __('Available Delivery Areas') }}</small><b>{{ implode(' · ', $b['delivery_areas'] ?? []) }}</b></div></div>
      <a class="cc" href="https://maps.google.com/?q={{ urlencode($b['address']) }}" target="_blank" rel="noopener"><i>📍</i><div><small>{{ __('Address') }}</small><b>{{ $b['address'] }}</b></div></a>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
(() => {
  const plans = @json($plans);
  const menu = @json($menuJs);
  const slots = @json(collect($slots)->map(fn($s) => ['label' => __($s['label']), 'time' => $s['time'], 'icon' => $s['icon']]));
  const img = name => `${@json(asset('assets/img'))}/${name}`;
  // Day tabs -> meal cards
  const wrap = document.getElementById('meal-cards');
  const render = day => {
    wrap.innerHTML = Object.entries(menu[day]).map(([slot, m], i) => `
      <article class="meal-card" style="animation-delay:${i * 80}ms">
        <div class="ph"><img src="${m[1]}" alt=""><span class="pill gold">${slots[slot].icon} ${slots[slot].label}</span><span class="region">${m[2] === 'KL' ? 'KERALA' : 'TAMIL NADU'}</span></div>
        <div class="bd"><h4>${m[0]}</h4><div class="time">🕒 ${slots[slot].time}</div></div>
      </article>`).join('');
  };
  const tabs = document.querySelectorAll('.day-tab');
  tabs.forEach(t => t.addEventListener('click', () => { tabs.forEach(x => x.classList.remove('on')); t.classList.add('on'); render(t.dataset.day); }));
  const todayName = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'][new Date().getDay()];
  tabs.forEach(x => x.classList.toggle('on', x.dataset.day === todayName));
  render(todayName);

  // Early stop calculator
  const days = document.getElementById('calc-days');
  const calc = () => {
    const k = document.querySelector('[name=calc-plan]:checked').value, p = plans[k];
    const d = +days.value, paid = p.prices['mon-sun'] ?? Object.values(p.prices)[0], used = d * p.early_stop;
    days.style.setProperty('--p', ((d - 1) / 28 * 100) + '%');
    document.getElementById('calc-days-lbl').textContent = d;
    document.getElementById('calc-paid').textContent = 'AED ' + paid;
    document.getElementById('calc-used').textContent = `${d} × ${p.early_stop} = AED ${used}`;
    document.getElementById('calc-refund').textContent = Math.max(0, paid - used);
  };
  days.addEventListener('input', calc);
  document.querySelectorAll('[name=calc-plan]').forEach(r => r.addEventListener('change', calc));
  calc();
})();
</script>
@endpush
