@extends('layouts.app')
@section('title', 'News — Dungeon Affair')
@section('description', 'Development news for Dungeon Affair: what is new in the game and how to use it.')
@section('content')
  <div class="glossary-head news-head">
    <h2>News</h2>
    <p class="muted">What has changed in the game lately, and how to make use of it.</p>
    @php $tags = collect($articles)->pluck('tag')->unique()->values(); @endphp
    <div class="news-filter" role="group" aria-label="Show news about">
      <button type="button" class="chip on" data-tag="" aria-pressed="true">All</button>
      @foreach ($tags as $t)<button type="button" class="chip" data-tag="{{ $t }}" aria-pressed="false">{{ $t }}</button>@endforeach
    </div>
  </div>
  @php $first = $articles[0] ?? null; @endphp
  @if ($first)
    <div class="news-feature">@include('news._card', ['article' => $first, 'big' => true])</div>
  @endif
  <div class="ncards">
    @foreach (array_slice($articles, 1) as $article)
      @include('news._card', ['article' => $article])
    @endforeach
  </div>
  <p class="muted" id="news-none" hidden>No news under that heading yet.</p>
@endsection
@section('scripts')
<script>
  // filter the cards by their tag; the choice rides in the address so it can be shared
  (() => {
    const chips = [...document.querySelectorAll('.news-filter .chip')], cards = [...document.querySelectorAll('.ncard')], none = document.getElementById('news-none');
    const pick = (tag) => {
      chips.forEach((c) => { const on = c.dataset.tag === tag; c.classList.toggle('on', on); c.setAttribute('aria-pressed', String(on)); });
      let shown = 0; cards.forEach((c) => { const hit = !tag || c.dataset.tag === tag; c.closest('.news-feature') ? c.parentElement.hidden = !hit : c.hidden = !hit; if (hit) shown++; });
      none.hidden = shown > 0;
      history.replaceState(null, '', tag ? '?tag=' + encodeURIComponent(tag) : location.pathname);
    };
    chips.forEach((c) => c.addEventListener('click', () => pick(c.dataset.tag)));
    const t0 = new URLSearchParams(location.search).get('tag'); if (t0 && chips.some((c) => c.dataset.tag === t0)) pick(t0);
  })();
</script>
@endsection
