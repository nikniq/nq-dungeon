@extends('layouts.app')
@section('title', 'Items — Dungeon Affair')
@section('description', 'Every item in Dungeon Affair and how to get it: weapons and their fighting styles, armour, consumables, legendary gear from the lairs, and the relics of the stories.')
@section('body-class', 'wide')
@section('content')
  <div class="glossary-head">
    <h2>Items of the realms</h2>
    <p class="muted">Everything a hero can carry, and where it comes from, drawn from the game's own item list. See also the <a href="{{ route('world.story') }}">story</a>, <a href="{{ route('world.towns') }}">towns</a> and <a href="{{ route('world.characters') }}">characters</a>.</p>
  </div>
  @php
    $w = config('items.weapons'); $a = config('items.armor'); $c = config('items.consumables'); $r = config('items.relics'); $n = config('catalog');
    $shop = fn ($it) => isset($it['trade']) ? ($n['tradeshops'][$it['trade']] ?? 'the trade shop').' of '.$it['trade'].' towns' : ($it['floor'] >= 99 ? null : 'merchants from floor '.$it['floor']);
    // the sheet that opens when a row is clicked: figures the table has no room for
    $gear = function (string $kind, string $id, array $it, array $all) use ($n, $shop) {
        $stat = $kind === 'weapon' ? 'atk' : 'def'; $word = $kind === 'weapon' ? 'Attack' : 'Defence';
        $leg = $n['legendary'][$id] ?? null; $t = $kind === 'weapon' ? ($n['traits'][$leg['style'] ?? $id] ?? null) : null;
        $ranked = collect($all)->sortBy($stat)->values(); $rank = $ranked->filter(fn ($o) => $o[$stat] <= $it[$stat])->count();
        $next = collect($all)->filter(fn ($o) => $o[$stat] > $it[$stat] && $o['floor'] < 99)->sortBy($stat)->first();
        $stats = [[$word, '+'.$it[$stat]], ['Price', $leg ? 'never sold' : $it['price'].' gold'], ['Sells for', intdiv($it['price'], 2).' gold'], ];
        if (! $leg) $stats[] = ['Gold per point', (string) round($it['price'] / max(1, $it[$stat])).' gold'];
        $stats[] = ['Rank', $rank.' of '.count($all).' by '.strtolower($word)];
        if ($it['floor'] < 99) $stats[] = ['First stocked', 'floor '.$it['floor']];
        $notes = [];
        if ($t) $notes[] = 'Fighting style, '.$t[0].': '.$t[1];
        $notes[] = $leg ? 'Legendary, one of a kind: '.($kind === 'weapon' && $id === 'dawnbreaker' ? 'made by ' : 'dropped by ').$leg['from'].'.' : 'Where: '.$shop($it).'.';
        if ($next && ! $leg) $notes[] = 'The next step up in the shops is the '.$next['name'].' (+'.$next[$stat].') for '.$next['price'].' gold.';
        $notes[] = 'Found underground it may carry a magic affix; a smith or armourer can improve it by +1 at a time.';
        $links = isset($it['trade']) ? [['Towns known for '.$it['trade'], route('world.towns').'?q='.urlencode($it['trade'])]] : [];
        return ['title' => $it['name'], 'sub' => ($leg ? 'Legendary ' : '').($kind === 'weapon' ? 'weapon' : 'armour'), 'stats' => $stats, 'notes' => $notes, 'links' => $links, 'hash' => $kind.'-'.$id];
    };
    $use = function (string $id, array $it) use ($n, $shop) {
        $stats = [['Price', $it['price'].' gold'], ['Sells for', intdiv($it['price'], 2).' gold']];
        if (! empty($it['heal'])) { $stats[] = ['Heals', $it['heal'].' HP']; $stats[] = ['Gold per HP', (string) round($it['price'] / $it['heal'], 1)]; }
        if (! empty($it['mana'])) $stats[] = ['Restores', $it['mana'].' mana'];
        if ($it['floor'] < 99 && ! isset($it['trade'])) $stats[] = ['First stocked', 'floor '.$it['floor']];
        $notes = array_values(array_filter([$n['consumables'][$id] ?? (isset($it['desc']) ? ucfirst($it['desc']).'.' : null), 'Where: '.($shop($it) ?? 'caught, cooked or found; never stocked').'.', 'Takes one of the '.config('items.bag_size').' places in the bag.']));
        $links = isset($it['trade']) ? [['Towns known for '.$it['trade'], route('world.towns').'?q='.urlencode($it['trade'])]] : [];
        return ['title' => $it['name'], 'sub' => 'consumable', 'stats' => $stats, 'notes' => $notes, 'links' => $links, 'hash' => 'item-'.$id];
    };
  @endphp
  <p class="muted small pick-hint">Click a card to turn it over, then Details for its full figures.</p>
  <section class="catalog">
    <h3>How things are found</h3>
    <ul class="notes">
      @foreach ($n['where'] as $k => $text)<li>{{ $text }}</li>@endforeach
    </ul>

    <h3>Weapons</h3>
    <div class="icards">
      @foreach ($w as $id => $it)
        @php $leg = $n['legendary'][$id] ?? null; $style = $leg['style'] ?? $id; $t = $n['traits'][$style] ?? null; @endphp
        @include('partials.item-card', ['hash' => 'weapon-'.$id, 'icon' => $id, 'name' => $it['name'], 'rarity' => $leg ? 'legendary' : ($it['floor'] >= 4 ? 'rare' : 'common'),
          'stat' => '+'.$it['atk'].' attack · '.($leg ? 'never sold' : $it['price'].' gold'), 'detail' => $gear('weapon', $id, $it, $w),
          'lines' => array_filter([$t ? '<b>'.e(ucfirst($t[0])).'.</b> '.e($t[1]) : null, '<b>Where:</b> '.e($leg ? 'legendary, dropped by '.$leg['from'] : $shop($it)).'.'])])
      @endforeach
    </div>

    <h3>Magic affixes</h3>
    <p class="muted small">Weapons and armour dropped underground may carry an affix and a tier (I to III, each tier a point more). They are never sold.</p>
    <table class="items">
      <thead><tr><th>Affix</th><th>On</th><th>Effect</th></tr></thead>
      <tbody>
      @foreach (config('items.affixes') as $slot => $list)
        @foreach ($list as $id => $af)
          <tr><td><strong>{{ $af['name'] }}</strong></td><td>{{ $slot === 'weapon' ? 'weapons' : 'armour' }}</td><td>{{ ucfirst($af['desc']) }}.</td></tr>
        @endforeach
      @endforeach
      </tbody>
    </table>

    <h3>Armour</h3>
    <div class="icards">
      @foreach ($a as $id => $it)
        @php $leg = $n['legendary'][$id] ?? null; @endphp
        @include('partials.item-card', ['hash' => 'armour-'.$id, 'icon' => $id, 'name' => $it['name'], 'rarity' => $leg ? 'legendary' : ($it['floor'] >= 4 ? 'rare' : 'common'),
          'stat' => '+'.$it['def'].' defence · '.($leg ? 'never sold' : $it['price'].' gold'), 'detail' => $gear('armour', $id, $it, $a),
          'lines' => array_filter([isset($it['desc']) ? e(ucfirst($it['desc'])).'.' : null, '<b>Where:</b> '.e($leg ? 'legendary, dropped by '.$leg['from'] : $shop($it)).'.', 'Counts only once it is worn.'])])
      @endforeach
    </div>

    <h3>Consumables</h3>
    <div class="icards">
      @foreach ($c as $id => $it)
        @include('partials.item-card', ['hash' => 'item-'.$id, 'icon' => $id, 'name' => $it['name'], 'rarity' => isset($it['trade']) ? 'rare' : 'common',
          'stat' => trim((!empty($it['heal']) ? 'heals '.$it['heal'].' · ' : '').(!empty($it['mana']) ? '+'.$it['mana'].' mana · ' : '').$it['price'].' gold'), 'detail' => $use($id, $it),
          'lines' => array_filter([e($n['consumables'][$id] ?? (isset($it['desc']) ? ucfirst($it['desc']).'.' : '')), '<b>Where:</b> '.e($shop($it) ?? 'caught, cooked or found; never stocked').'.'])])
      @endforeach
    </div>

    <h3>Relics</h3>
    <p class="muted small">{{ count($r) }} relics, one of a kind each. Wear one at a time.</p>
    <div class="icards">
      @foreach ($r as $id => $it)
        @include('partials.item-card', ['hash' => 'relic-'.$id, 'icon' => $id, 'name' => $it['name'], 'rarity' => 'legendary', 'stat' => 'relic · one of a kind',
          'detail' => ['title' => $it['name'], 'sub' => 'relic, one of a kind', 'stats' => [['Worn', 'one relic at a time'], ['Sold', 'never']], 'notes' => ['Effect: '.$it['desc'], 'Found: '.ucfirst($it['found']).'.'], 'links' => [['The story it belongs to', route('world.story')]], 'hash' => 'relic-'.$id],
          'lines' => ['<b>Effect:</b> '.e($it['desc']), '<b>Found:</b> '.e(ucfirst($it['found'])).'.']])
      @endforeach
    </div>

    <h3>Other things a hero can acquire</h3>
    <table class="items">
      <thead><tr><th>What</th><th>Where and cost</th><th>What it does</th></tr></thead>
      <tbody>
      @foreach ($n['other'] as [$what, $where, $does])
        <tr><td><strong>{{ $what }}</strong></td><td>{{ $where }}</td><td>{{ $does }}</td></tr>
      @endforeach
      </tbody>
    </table>
  </section>
  @include('partials.detail')
@endsection
@section('scripts')
<script src="{{ asset('js/item-icons.js') }}?v={{ filemtime(public_path('js/item-icons.js')) }}"></script>
<script>
  (() => {
    const open = (el) => { try { window.showDetail(JSON.parse(el.dataset.detail)); } catch (e) { /* the card still says it */ } };
    // paint each front: a glow in the rarity's colour behind the item's own pixel icon
    const glow = { common: '120,170,220', rare: '123,223,255', legendary: '255,216,107' };
    for (const c of document.querySelectorAll('canvas.icard-art')) {
      const g = c.getContext('2d'), W = c.width, H = c.height, rar = c.closest('.icard').classList.contains('legendary') ? 'legendary' : c.closest('.icard').classList.contains('rare') ? 'rare' : 'common';
      const bg = g.createRadialGradient(W / 2, H / 2, 4, W / 2, H / 2, W * 0.6); bg.addColorStop(0, `rgba(${glow[rar]},0.45)`); bg.addColorStop(1, 'rgba(6,16,26,1)');
      g.fillStyle = bg; g.fillRect(0, 0, W, H);
      g.strokeStyle = `rgba(${glow[rar]},0.18)`; for (let k = 0; k < 8; k++) { const a = k * Math.PI / 4; g.beginPath(); g.moveTo(W / 2, H / 2); g.lineTo(W / 2 + Math.cos(a) * W, H / 2 + Math.sin(a) * W); g.stroke(); }
      g.fillStyle = 'rgba(0,0,0,0.4)'; g.beginPath(); g.ellipse(W / 2, H / 2 + 42, 30, 6, 0, 0, Math.PI * 2); g.fill();
      if (window.drawItemIcon) window.drawItemIcon(g, c.dataset.icon, W / 2 - 36, H / 2 - 40, 72);
    }
    for (const card of document.querySelectorAll('.icard')) {
      const front = card.querySelector('.front'), back = card.querySelector('.back');
      const set = (on) => { card.classList.toggle('flipped', on); front.inert = on; back.inert = !on; };
      set(false);
      card.addEventListener('click', (e) => {
        if (e.target.closest('a')) return;
        if (e.target.closest('.open-btn')) { open(card); return; }
        if (e.target.closest('.flip-btn') || !card.classList.contains('flipped')) { set(!card.classList.contains('flipped')); (card.classList.contains('flipped') ? back : front).querySelector('button')?.focus({ preventScroll: true }); }
      });
    }
    const at = location.hash && document.getElementById(location.hash.slice(1));
    if (at && at.dataset.detail) { at.scrollIntoView({ block: 'center' }); if (at.classList.contains('icard')) { at.classList.add('flipped'); at.querySelector('.front').inert = true; at.querySelector('.back').inert = false; } open(at); }
  })();
</script>
@endsection
