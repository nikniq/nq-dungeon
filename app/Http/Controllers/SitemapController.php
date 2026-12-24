<?php

namespace App\Http\Controllers;

use App\Models\Character;
use Illuminate\Http\Response;

/** sitemap.xml: the public pages, every news article and every hero's profile. Cached for an hour. */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = cache()->remember('sitemap.xml', 3600, function () {
            $urls = collect(['home', 'game', 'heroes.index', 'news.index', 'world.story', 'world.towns', 'world.characters', 'world.items'])
                ->map(fn ($r) => ['loc' => route($r), 'lastmod' => null]);
            foreach (config('news.articles', []) as $a) {
                $urls->push(['loc' => route('news.show', $a['slug']), 'lastmod' => $a['date'] ?? null]);
            }
            Character::query()->orderByDesc('updated_at')->limit(5000)->get(['name', 'updated_at'])
                ->each(fn ($c) => $urls->push(['loc' => route('heroes.show', $c), 'lastmod' => $c->updated_at?->toDateString()]));

            return view('sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
