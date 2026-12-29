<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover" />
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="description" content="@yield('description', 'Dungeon Affair: a free browser roguelike. Gear up in town, descend five floors, and escape with the gold.')">
  <title>@yield('title', 'Dungeon Affair')</title>
  <link rel="canonical" href="{{ url()->current() }}">
  <meta name="theme-color" content="#0b1220">
  @php($headExtra = trim($__env->yieldContent('head')))
  @unless (str_contains($headExtra, 'og:title'))
    <meta property="og:site_name" content="Dungeon Affair">
    <meta property="og:title" content="@yield('title', 'Dungeon Affair')">
    <meta property="og:description" content="@yield('description', 'Dungeon Affair: a free browser roguelike. Gear up in town, descend five floors, and escape with the gold.')">
    <meta property="og:image" content="{{ asset('images/home/og.png') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
  @endunless
  {!! $headExtra !!}
  <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
  @php($gaId = config('services.google_analytics.measurement_id'))
  @if ($gaId && preg_match('/^G-[A-Z0-9]{4,16}$/', $gaId))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', @json($gaId));
      @if (session('ga_event'))
        gtag('event', @json(session('ga_event')), @json(session('ga_params', (object) [])));
      @endif
    </script>
  @endif
  @include('partials.nikniq-styles')
</head>
<body class="@yield('body-class')">
  <a class="skip-link" href="#main">Skip to content</a>
  <div class="container">
    <header class="top">
      <h1><a href="{{ route('home') }}" class="plain">Dungeon Affair</a></h1>
      <nav class="account">
        @include('partials.nikniq-link')
        <a href="{{ route('game') }}">Play</a>
        <a href="{{ route('heroes.index') }}">Heroes</a>
        <a href="{{ route('news.index') }}">News</a>
        <a href="{{ route('world.story') }}">Story</a>
        <a href="{{ route('world.items') }}">Items</a>
        <a href="{{ route('world.towns') }}">World</a>
        @auth
          <?php $me = auth()->user(); $hero = $me->character; ?>
          <details class="usermenu">
            <summary aria-label="Account menu for {{ $hero?->name ?? $me->name }}"><span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($hero?->name ?? $me->name, 0, 1)) }}</span><span class="who">{{ $hero?->name ?? $me->name }}</span><span class="caret" aria-hidden="true">▾</span></summary>
            <div class="usermenu-panel">
              <p class="usermenu-head"><b>{{ $hero?->name ?? $me->name }}</b>@if ($hero)<span class="muted small">Level {{ $hero->level }}{{ $hero->title ? ' · '.$hero->title : '' }}</span>@endif</p>
              <a href="{{ route('game') }}">Continue playing</a>
              <a href="{{ route('character.edit') }}">Your hero and profile</a>
              @if ($hero)<a href="{{ route('heroes.show', $hero) }}">Public hero page</a>@endif
              <a href="{{ route('account.export') }}">Download my data</a>
              <a href="{{ route('privacy') }}">Privacy</a>
              @if ($me->is_admin)<a href="{{ route('admin.index') }}">Admin</a>@endif
              <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Log out</button></form>
            </div>
          </details>
        @else
          <a href="{{ route('login') }}">Log in</a>
          <a href="{{ route('register') }}" class="primary">Create hero</a>
        @endauth
      </nav>
    </header>
    <main id="main" tabindex="-1">
    @if (session('status'))
      <p class="flash" role="status">{{ session('status') }}</p>
    @endif
    @yield('content')
    </main>
    @include('partials.nikniq-footer', [
      'game' => 'Dungeon Affair',
      'blurb' => 'A free turn-based roguelike in your browser: towns and castles above, a dungeon under every one of them.',
      'columns' => [
        'Play' => [['Play now', route('game')], ['Hall of heroes', route('heroes.index')], ['News', route('news.index')]],
        'The world' => [['The story', route('world.story')], ['Towns', route('world.towns')], ['Characters', route('world.characters')], ['Items', route('world.items')]],
        'This site' => [['About the game', route('home')], ['Privacy', route('privacy')], ['Sitemap', url('/sitemap.xml')]],
      ],
    ])
  </div>
  @yield('scripts')
<script>
  // the account menu closes on Escape or a click anywhere else
  (() => { const m = document.querySelector('.usermenu'); if (!m) return;
    document.addEventListener('click', (e) => { if (m.open && !m.contains(e.target)) m.open = false; });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && m.open) { m.open = false; m.querySelector('summary').focus(); } });
  })();
</script>
</body>
</html>
