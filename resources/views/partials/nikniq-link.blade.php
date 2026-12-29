{{-- The nikniq.com family link, the same in every nikniq game: an "nq" badge and the portal's name.
     Self-contained (styles in partials/nikniq-styles); the portal address comes from services.nikniq.url. --}}
@php $nqPortal = rtrim((string) config('services.nikniq.url', 'https://nikniq.com'), '/'); @endphp
<a href="{{ $nqPortal }}" class="nq-home" title="More free games at nikniq.com"><span class="nq-logo" aria-hidden="true">nq</span><span class="nq-home-text"><span class="nq-home-sub">More games</span>nikniq.com</span></a>
