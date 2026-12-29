{{-- one article as a card: banner scene with its pixel figure, then tag, date, title and summary --}}
@php
  $words = str_word_count(collect($article['sections'])->flatMap(fn ($s) => array_merge($s['text'] ?? [], $s['points'] ?? []))->implode(' '));
  $mins = max(1, (int) round($words / 220));
@endphp
<a class="ncard {{ $big ?? false ? 'big' : '' }}" href="{{ route('news.show', $article['slug']) }}" data-tag="{{ $article['tag'] }}">
  <span class="ncard-art">
    <img src="{{ asset($article['image'] ?? 'images/home/dungeon.webp') }}" alt="" loading="{{ ($big ?? false) ? 'eager' : 'lazy' }}" width="788" height="591">
    @if (! empty($article['sprite']))<img class="ncard-sprite" src="{{ asset($article['sprite']) }}" alt="" width="144" height="144" loading="lazy">@endif
    <span class="tag">{{ $article['tag'] }}</span>
  </span>
  <span class="ncard-body">
    <span class="muted small"><time datetime="{{ $article['date'] }}">{{ \Illuminate\Support\Carbon::parse($article['date'])->format('j F Y') }}</time> · {{ $mins }} min read</span>
    <span class="ncard-title">{{ $article['title'] }}</span>
    <span class="ncard-sum">{{ $article['summary'] }}</span>
    <span class="ncard-more">Read the article →</span>
  </span>
</a>
