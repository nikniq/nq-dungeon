@extends('admin.layout', ['title' => 'Cache'])
@php
  $bytes = fn ($b) => $b === null ? '—' : \App\Services\HealthChecks::bytes($b);
  $ago = fn ($t) => $t ? \Carbon\Carbon::createFromTimestamp($t)->diffForHumans() : '—';
  $button = fn ($what, $label, $confirm = null) => '<form method="post" action="'.route('admin.cache.clear').'" class="inline"'.($confirm ? ' onsubmit="return confirm(\''.e($confirm).'\')"' : '').'>'.csrf_field().'<input type="hidden" name="what" value="'.$what.'"><button type="submit"'.($confirm ? ' class="danger"' : '').'>'.e($label).'</button></form>';
@endphp
@section('admin')
  <h3>App cache</h3>
  @if ($store['error'])
    <p class="health-summary fail">The {{ $store['name'] }} store failed: {{ $store['error'] }}</p>
  @else
    <p class="health-summary {{ $store['roundtrip'] ? 'ok' : 'fail' }}">
      {{ $store['name'] }} store ({{ $store['driver'] }}) {{ $store['roundtrip'] ? 'reads back what it writes' : 'did not read back a test value' }}, round trip {{ $store['latency'] }} ms.
    </p>
  @endif
  <div class="stats">
    <div class="stat"><div class="value">{{ $store['entries'] === null ? '—' : number_format($store['entries']).($store['truncated'] ? '+' : '') }}</div><div class="label">Entries</div></div>
    <div class="stat"><div class="value">{{ $store['expired'] === null ? '—' : number_format($store['expired']) }}</div><div class="label">Expired, not yet removed</div></div>
    <div class="stat"><div class="value">{{ $bytes($store['bytes']) }}</div><div class="label">Size on disk</div></div>
  </div>
  @if ($store['entries'] === null && ! $store['error'])
    <p class="muted small">The {{ $store['driver'] }} driver cannot be counted from here.</p>
  @endif
  <p>{!! $button('expired', 'Remove expired entries') !!} {!! $button('app', 'Flush app cache', 'Flush the whole app cache? Rate limits and cached values reset.') !!}</p>

  <h3>Framework caches</h3>
  <table class="ranks health">
    <thead><tr><th>Status</th><th>Cache</th><th>Built</th><th>Size</th><th>Note</th></tr></thead>
    <tbody>
    @foreach ($framework as $f)
      @php($s = $f['stale'] ? 'warn' : ($f['cached'] ? 'ok' : 'off'))
      <tr class="{{ $s }}">
        <td><span class="pill {{ $s }}">{{ ['ok' => 'Cached', 'warn' => 'Stale', 'off' => 'Not cached'][$s] }}</span></td>
        <td>{{ $f['name'] }}</td><td>{{ $ago($f['at']) }}</td><td>{{ $f['cached'] ? $bytes($f['bytes']) : '—' }}</td>
        <td class="muted small">{{ $f['stale'] ? 'Sources changed since it was built: run '.$f['fix'] : (! $f['cached'] && ! isset($f['count']) ? 'Build with '.$f['fix'] : (isset($f['count']) ? $f['fix'] : '')) }}</td>
      </tr>
    @endforeach
    </tbody>
  </table>
  <p>{!! $button('optimize', 'Rebuild framework caches') !!} {!! $button('views', 'Clear compiled views') !!}</p>

  <h3>OPcache</h3>
  @if (! $opcache['available'])
    <p class="muted">The OPcache extension is not loaded.</p>
  @elseif (! $opcache['enabled'])
    <p class="health-summary warn">OPcache is loaded but off{{ ($opcache['cli'] ?? false) ? ' for the command line' : '' }}. Turning it on (opcache.enable=1) makes every request faster.</p>
  @else
    <div class="stats">
      <div class="stat"><div class="value">{{ $opcache['hit_rate'] }}%</div><div class="label">Hit rate</div><div class="delta">{{ number_format($opcache['hits']) }} hits, {{ number_format($opcache['misses']) }} misses</div></div>
      <div class="stat"><div class="value">{{ $opcache['used_pct'] }}%</div><div class="label">Memory used</div><div class="delta">{{ $bytes($opcache['used']) }} used, {{ $bytes($opcache['wasted']) }} wasted of {{ $bytes($opcache['total']) }}</div></div>
      <div class="stat"><div class="value">{{ number_format($opcache['scripts']) }}</div><div class="label">Scripts cached</div><div class="delta">room for {{ number_format($opcache['max_scripts']) }}</div></div>
      <div class="stat"><div class="value">{{ number_format($opcache['restarts']) }}</div><div class="label">Restarts</div><div class="delta">running since {{ $ago($opcache['started']) }}</div></div>
    </div>
    @if ($opcache['oom_restarts'] > 0 || $opcache['used_pct'] > 90)
      <p class="health-summary warn">OPcache is short of memory{{ $opcache['oom_restarts'] ? ' and has restarted '.$opcache['oom_restarts'].' times for it' : '' }}: raise opcache.memory_consumption.</p>
    @endif
    <p class="muted small">Timestamp checks {{ $opcache['validate'] ? 'on: code changes are picked up by themselves' : 'off: reset OPcache after each deploy' }}. JIT {{ $opcache['jit'] ? 'on' : 'off' }}.</p>
    <p>{!! $button('opcache', 'Reset OPcache') !!}</p>
  @endif

  <h3>Sessions</h3>
  @if ($sessions['driver'] === 'file')
    <p>{{ number_format($sessions['count']) }} session files, {{ $bytes($sessions['bytes']) }}; {{ number_format($sessions['expired']) }} past their lifetime, waiting for the session sweeper.</p>
  @else
    <p class="muted">Sessions are kept in the {{ $sessions['driver'] }} driver.</p>
  @endif
@endsection
