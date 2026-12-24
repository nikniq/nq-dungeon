<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * What the admin cache page shows: the app cache store (entries, size, expired),
 * Laravel's framework caches (config, routes, events, compiled views) and whether
 * they are stale, PHP's OPcache, and the file session store. Also the levers to clear them.
 */
class CacheMonitor
{
    /** Scan at most this many files so a huge cache cannot stall the page. */
    public const SCAN_LIMIT = 20000;

    public function store(): array
    {
        $name = (string) config('cache.default');
        $driver = (string) config("cache.stores.$name.driver");
        $out = ['name' => $name, 'driver' => $driver, 'entries' => null, 'expired' => null, 'bytes' => null, 'truncated' => false, 'latency' => null, 'roundtrip' => false, 'error' => null];

        try {
            $t = microtime(true);
            $key = 'cache-monitor:'.bin2hex(random_bytes(4));
            Cache::put($key, 'ok', 10);
            $out['roundtrip'] = Cache::pull($key) === 'ok';
            $out['latency'] = round((microtime(true) - $t) * 1000, 2);

            if ($driver === 'file') {
                $now = time();
                $n = $expired = $bytes = 0;
                foreach (File::allFiles((string) config("cache.stores.$name.path")) as $f) {
                    if (++$n > self::SCAN_LIMIT) {
                        $out['truncated'] = true;
                        break;
                    }
                    $bytes += $f->getSize();
                    $h = @fopen($f->getPathname(), 'r');
                    $exp = $h ? (int) fread($h, 10) : 0;
                    $h && fclose($h);
                    if ($exp && $exp < $now) {
                        $expired++;
                    }
                }
                [$out['entries'], $out['expired'], $out['bytes']] = [min($n, self::SCAN_LIMIT), $expired, $bytes];
            } elseif ($driver === 'database') {
                $q = DB::connection(config("cache.stores.$name.connection"))->table((string) config("cache.stores.$name.table", 'cache'));
                $out['entries'] = (clone $q)->count();
                $out['expired'] = (clone $q)->where('expiration', '<', time())->count();
                $out['bytes'] = (int) (clone $q)->sum(DB::raw('length(value)'));
            }
        } catch (Throwable $e) {
            $out['error'] = class_basename($e).': '.mb_substr($e->getMessage(), 0, 200);
        }

        return $out;
    }

    /** Laravel's own caches in bootstrap/cache and the compiled views. A cached file older than its sources is stale. */
    public function framework(): array
    {
        $env = @filemtime(base_path('.env')) ?: 0;
        $newest = fn (string $dir, string $glob = '*.php') => max([$env, ...array_map('filemtime', glob($dir.'/'.$glob) ?: [])]);
        $row = function (string $name, string $path, int $sourceTime, string $fix) {
            $at = is_file($path) ? filemtime($path) : null;

            return ['name' => $name, 'cached' => $at !== null, 'at' => $at, 'bytes' => $at ? filesize($path) : 0,
                'stale' => $at !== null && $sourceTime > $at, 'fix' => $fix];
        };

        $views = glob(config('view.compiled').'/*.php') ?: [];

        return [
            $row('Config', app()->getCachedConfigPath(), $newest(config_path()), 'php artisan config:cache'),
            $row('Routes', app()->getCachedRoutesPath(), $newest(base_path('routes')), 'php artisan route:cache'),
            $row('Events', app()->getCachedEventsPath(), 0, 'php artisan event:cache'),
            $row('Services', app()->getCachedServicesPath(), 0, 'composer install'),
            ['name' => 'Compiled views', 'cached' => (bool) $views, 'at' => $views ? max(array_map('filemtime', $views)) : null,
                'bytes' => array_sum(array_map('filesize', $views)), 'stale' => false, 'fix' => count($views).' templates compiled', 'count' => count($views)],
        ];
    }

    public function opcache(): array
    {
        if (! function_exists('opcache_get_status')) {
            return ['available' => false, 'enabled' => false];
        }
        $s = @opcache_get_status(false);
        if (! $s) {
            return ['available' => true, 'enabled' => false, 'cli' => PHP_SAPI === 'cli'];
        }
        $m = $s['memory_usage'];
        $st = $s['opcache_statistics'];
        $total = $m['used_memory'] + $m['free_memory'] + $m['wasted_memory'];

        return ['available' => true, 'enabled' => (bool) $s['opcache_enabled'],
            'hit_rate' => round($st['opcache_hit_rate'], 2), 'hits' => $st['hits'], 'misses' => $st['misses'],
            'scripts' => $st['num_cached_scripts'], 'max_scripts' => $st['max_cached_keys'],
            'used' => $m['used_memory'], 'free' => $m['free_memory'], 'wasted' => $m['wasted_memory'], 'total' => $total,
            'used_pct' => $total ? round(($m['used_memory'] + $m['wasted_memory']) / $total * 100) : 0,
            'restarts' => $st['oom_restarts'] + $st['hash_restarts'] + $st['manual_restarts'],
            'oom_restarts' => $st['oom_restarts'], 'started' => $st['start_time'],
            'validate' => (bool) ini_get('opcache.validate_timestamps'), 'jit' => ! empty($s['jit']['on'])];
    }

    public function sessions(): array
    {
        if (config('session.driver') !== 'file') {
            return ['driver' => config('session.driver')];
        }
        $files = glob(config('session.files').'/*') ?: [];
        $cutoff = time() - config('session.lifetime') * 60;

        return ['driver' => 'file', 'count' => count($files), 'bytes' => array_sum(array_map('filesize', $files)),
            'expired' => count(array_filter($files, fn ($f) => filemtime($f) < $cutoff))];
    }

    /** Runs one of the clear actions; returns the status line for the page. */
    public function clear(string $what): string
    {
        switch ($what) {
            case 'app':
                Cache::flush();

                return 'App cache flushed.';
            case 'expired':
                $n = $this->pruneExpired();

                return "Removed {$n} expired ".str('entry')->plural($n).'.';
            case 'views':
                Artisan::call('view:clear');

                return 'Compiled views cleared; they recompile on next view.';
            case 'optimize':
                Artisan::call('optimize');

                return 'Config, routes, events and views cached again.';
            case 'opcache':
                return function_exists('opcache_reset') && @opcache_reset() ? 'OPcache reset.' : 'OPcache is not running here.';
        }
        abort(404);
    }

    private function pruneExpired(): int
    {
        $name = (string) config('cache.default');
        $driver = config("cache.stores.$name.driver");
        $n = 0;
        if ($driver === 'file') {
            foreach (File::allFiles((string) config("cache.stores.$name.path")) as $f) {
                $h = @fopen($f->getPathname(), 'r');
                $exp = $h ? (int) fread($h, 10) : 0;
                $h && fclose($h);
                if ($exp && $exp < time() && @unlink($f->getPathname())) {
                    $n++;
                }
            }
        } elseif ($driver === 'database') {
            $n = DB::connection(config("cache.stores.$name.connection"))->table((string) config("cache.stores.$name.table", 'cache'))
                ->where('expiration', '<', time())->delete();
        }

        return $n;
    }
}
