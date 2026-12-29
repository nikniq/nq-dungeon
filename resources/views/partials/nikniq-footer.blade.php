{{-- The site footer, laid out the same way in every nikniq game: the game's own columns ($columns), then
     the nikniq.com column, then a bottom bar. Pass 'game' (name), 'blurb' and 'columns' => [title => [[label, url], ...]]. --}}
@php $nqPortal = rtrim((string) config('services.nikniq.url', 'https://nikniq.com'), '/'); @endphp
<footer class="nq-footer">
  <div class="nq-footer-in">
    <div class="nq-footer-brand">
      <p class="nq-footer-game">{{ $game }}</p>
      <p>{{ $blurb }}</p>
      <a href="{{ $nqPortal }}" class="nq-footer-back"><span class="nq-logo" aria-hidden="true">nq</span> Back to nikniq.com</a>
    </div>
    @foreach ($columns as $title => $links)
      <nav class="nq-footer-col" aria-label="{{ $title }}">
        <p class="nq-footer-h">{{ $title }}</p>
        <ul>@foreach ($links as [$label, $url])<li><a href="{{ $url }}">{{ $label }}</a></li>@endforeach</ul>
      </nav>
    @endforeach
    <nav class="nq-footer-col" aria-label="nikniq.com">
      <p class="nq-footer-h">nikniq.com</p>
      <ul>
        <li><a href="{{ $nqPortal }}">All free games</a></li>
        <li><a href="{{ $nqPortal }}/dashboard">Your nikniq account</a></li>
        <li><a href="{{ $nqPortal }}/privacy">nikniq privacy</a></li>
        <li><a href="{{ $nqPortal }}/terms">Terms</a></li>
      </ul>
    </nav>
  </div>
  <div class="nq-footer-bar">
    <span>© {{ date('Y') }} {{ $game }} · part of the <a href="{{ $nqPortal }}">nikniq.com</a> games family</span>
    <span>Free to play · no download</span>
  </div>
</footer>
