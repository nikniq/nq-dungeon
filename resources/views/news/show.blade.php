@extends('layouts.app')
@section('title', $article['title'].' — Dungeon Affair news')
@section('description', $article['summary'])
@section('content')
  @php
    $words = str_word_count(collect($article['sections'])->flatMap(fn ($s) => array_merge($s['text'] ?? [], $s['points'] ?? []))->implode(' '));
    $mins = max(1, (int) round($words / 220));
    $heads = collect($article['sections'])->pluck('heading')->filter()->values();
  @endphp
  <nav class="muted small crumbs" aria-label="Breadcrumb"><a href="{{ route('news.index') }}">News</a> › <a href="{{ route('news.index') }}?tag={{ urlencode($article['tag']) }}">{{ $article['tag'] }}</a></nav>
  <article class="story-part news-article">
    <div class="news-banner">
      <img src="{{ asset($article['image'] ?? 'images/home/dungeon.webp') }}" alt="{{ $article['alt'] ?? '' }}" width="788" height="591">
      @if (! empty($article['sprite']))<img class="ncard-sprite" src="{{ asset($article['sprite']) }}" alt="" width="144" height="144">@endif
    </div>
    <p class="muted small news-meta"><time datetime="{{ $article['date'] }}">{{ \Illuminate\Support\Carbon::parse($article['date'])->format('j F Y') }}</time> <span class="tag">{{ $article['tag'] }}</span> · {{ $mins }} min read</p>
    <h3>{{ $article['title'] }}</h3>
    <p class="tagline">{{ $article['summary'] }}</p>
    @if ($heads->count() >= 2)
      <nav class="news-toc" aria-label="In this article"><b>In this article</b>@foreach ($heads as $h)<a href="#{{ \Illuminate\Support\Str::slug($h) }}">{{ $h }}</a>@endforeach</nav>
    @endif
    @foreach ($article['sections'] as $section)
      @if ($section['heading']) <h4 id="{{ \Illuminate\Support\Str::slug($section['heading']) }}">{{ $section['heading'] }}</h4> @endif
      @foreach ($section['text'] ?? [] as $para)
        <p>{{ $para }}</p>
      @endforeach
      @if (! empty($section['points']))
        <ul>
          @foreach ($section['points'] as $point)
            <li>{{ $point }}</li>
          @endforeach
        </ul>
      @endif
    @endforeach
    <p><a href="{{ route('game') }}" class="primary button">Play now</a></p>
  </article>
  @if ($others)
    <div class="glossary-head"><h2>More news</h2></div>
    <div class="ncards">
      @foreach (array_slice($others, 0, 3) as $other)
        @include('news._card', ['article' => $other])
      @endforeach
    </div>
    <p><a href="{{ route('news.index') }}">All news →</a></p>
  @endif
@endsection
