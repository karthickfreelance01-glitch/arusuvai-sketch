{{-- Simple pager for a LengthAwarePaginator: @include('partials.pager', ['p' => $items]) --}}
@if($p->hasPages())
  <nav class="pager" aria-label="{{ __('Pages') }}">
    <small class="muted" style="margin-right:auto;font-weight:700">{{ $p->firstItem() }}–{{ $p->lastItem() }} {{ __('of') }} {{ $p->total() }}</small>
    @if($p->onFirstPage())<span class="off">‹</span>@else<a href="{{ $p->previousPageUrl() }}">‹</a>@endif
    @foreach(range(max(1, $p->currentPage() - 2), min($p->lastPage(), $p->currentPage() + 2)) as $n)
      @if($n === $p->currentPage())<span class="on">{{ $n }}</span>@else<a href="{{ $p->url($n) }}">{{ $n }}</a>@endif
    @endforeach
    @if($p->hasMorePages())<a href="{{ $p->nextPageUrl() }}">›</a>@else<span class="off">›</span>@endif
  </nav>
@endif
