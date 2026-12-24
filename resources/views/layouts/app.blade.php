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
</head>
<body class="@yield('body-class')">
  <a class="skip-link" href="#main">Skip to content</a>
  <div class="container">
    <header class="top">
      <h1><a href="{{ route('home') }}" class="plain">Dungeon Affair</a></h1>
      <nav class="account">
        <a href="https://nikniq.com/" class="plain" title="Back to nikniq.com">&larr; nikniq.com</a>
        <a href="{{ route('game') }}">Play</a>
        <a href="{{ route('heroes.index') }}">Heroes</a>
        <a href="{{ route('news.index') }}">News</a>
        <a href="{{ route('world.story') }}">Story</a>
        <a href="{{ route('world.items') }}">Items</a>
        <a href="{{ route('world.towns') }}">World</a>
        @auth
          <a href="{{ route('character.edit') }}" class="who" title="Your hero and profile">{{ auth()->user()->character?->name ?? auth()->user()->name }}</a>
          @if (auth()->user()->is_admin)<a href="{{ route('admin.index') }}">Admin</a>@endif
          <form method="post" action="{{ route('logout') }}" class="inline">@csrf<button type="submit">Log out</button></form>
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
    <footer class="foot muted small">
      <a href="{{ route('home') }}">About</a> · <a href="{{ route('news.index') }}">News</a> · <a href="{{ route('heroes.index') }}">Heroes</a> · <a href="{{ route('world.story') }}">Story</a> · <a href="{{ route('world.towns') }}">Towns</a> · <a href="{{ route('world.characters') }}">Characters</a> · <a href="{{ route('world.items') }}">Items</a> · <a href="{{ route('game') }}">Play</a> · <a href="{{ route('privacy') }}">Privacy</a> · <a href="https://nikniq.com/">Back to nikniq.com</a>
    </footer>
  </div>
  @yield('scripts')
</body>
</html>
