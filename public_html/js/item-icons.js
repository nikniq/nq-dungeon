// Item icons: a 16×16 pixel-art picture for every item, painted from a small set of
// archetypes (blade, axe, potion, cloak, gem...) with each item's own colours and size.
// itemIcon(id) returns a cached data URL; drawItemIcon(g, id, x, y, size) paints onto a canvas.
// Unknown ids fall back to their kind's generic shape, so new items never break the bag.
(function () {
  'use strict';
  const C = {
    steel: ['#e5edf5', '#a8b4c2', '#6b7787'], gold: ['#ffe58a', '#e0b23a', '#9a7414'], wood: ['#c08a4e', '#8a5a2b', '#5a3a1a'],
    bronze: ['#f0b27a', '#c27a3a', '#7a4a1e'], dark: ['#8b93a7', '#4b5263', '#2a2f3b'], ice: ['#e0f7ff', '#7dd3fc', '#2b7fae'],
    jade: ['#a7f3c4', '#34b27a', '#1d6b49'], fire: ['#ffe08a', '#ff8a3d', '#b4361d'], storm: ['#dbeafe', '#7b9bff', '#3b4fb8'],
    bone: ['#f5f0e1', '#d6cdb2', '#9c9172'], leather: ['#c98d5a', '#8f5c32', '#5c3a1e'], red: ['#ff9b9b', '#e0453f', '#8f1d1d'],
    blue: ['#bfe3ff', '#4f8ff7', '#1e3fa8'], purple: ['#e5c9ff', '#a35cf0', '#5b2a9a'], green: ['#c7f5b0', '#5fc04a', '#2d6b22'],
    wool: ['#f1ede4', '#cfc8b8', '#8e8778'], fur: ['#d9c3a0', '#9b7b52', '#5e472b'], silk: ['#ffd1e8', '#e879b8', '#9d2f6b'],
  };
  // what each item looks like: [archetype, palette, extra]
  const LOOK = {
    // weapons
    dagger: ['blade', 'steel', { len: 6 }], short_sword: ['blade', 'steel', { len: 8 }], longsword: ['blade', 'steel', { len: 10 }],
    greatsword: ['blade', 'steel', { len: 12, wide: true }], fangblade: ['blade', 'bone', { len: 10, hilt: 'dark' }],
    dawnbreaker: ['blade', 'gold', { len: 11, wide: true, glow: '#fff3b0' }],
    mace: ['mace', 'steel'], warhammer: ['hammer', 'steel'], stormhammer: ['hammer', 'storm', { glow: '#bfd4ff' }],
    quarrypick: ['pick', 'dark'], steelaxe: ['axe', 'steel'], tidecaller: ['trident', 'ice', { glow: '#b9f0ff' }],
    staffofages: ['staff', 'wood', { gem: 'purple' }],
    // armour
    leather: ['armor', 'leather'], chain: ['armor', 'steel', { rings: true }], scale: ['armor', 'bronze', { scales: true }],
    plate: ['armor', 'steel', { plate: true }], dragonscale: ['armor', 'red', { scales: true }], wyrmscale: ['armor', 'purple', { scales: true }],
    trollhide: ['armor', 'green', { patch: true }],
    hunterscloak: ['cloak', 'green'], woolcloak: ['cloak', 'wool'], silkcloak: ['cloak', 'silk'], furcloak: ['cloak', 'fur'],
    // drinks and potions
    potion: ['flask', 'red'], elixir: ['flask', 'gold', { tall: true }], manapotion: ['flask', 'blue'], porcelainvial: ['vial', 'ice'],
    horsebalm: ['jar', 'green'], bearfat: ['jar', 'wool'],
    redwine: ['bottle', 'red'], rum: ['bottle', 'bronze'], darkale: ['mug', 'leather'], honeymead: ['mug', 'gold'], ricewine: ['bottle', 'wool'],
    jasminetea: ['cup', 'jade'],
    // food
    fish: ['fish', 'blue'], goldcarp: ['fish', 'gold'], smokedeel: ['fish', 'leather', { long: true }], stew: ['bowl', 'bronze'], curry: ['bowl', 'fire'],
    saltedham: ['ham', 'red'], venisonpie: ['pie', 'bronze'], harvestloaf: ['loaf', 'wood'], ironrations: ['ration', 'dark'],
    // tools
    bomb: ['bomb', 'dark'], firepot: ['firepot', 'bronze'], scroll: ['scroll', 'bone'], whetstone: ['stone', 'dark'], torch: ['torch', 'wood'],
    spyglass: ['spyglass', 'bronze'], bandage: ['bandage', 'wool'],
    // treasures
    sunstone: ['gem', 'gold'], tideheart: ['gem', 'blue'], frostheart: ['gem', 'ice'], deepheart: ['gem', 'purple'], riftheart: ['gem', 'purple', { rift: true }],
    emberbrand: ['gem', 'fire'], stormpearl: ['pearl', 'storm'], bonecharm: ['charm', 'bone'], bearcharm: ['charm', 'fur'],
    starring: ['ring', 'gold', { gem: 'ice' }], royalsignet: ['ring', 'gold', { gem: 'red' }], luckycoin: ['coin', 'gold'],
    houndcollar: ['collar', 'leather'], wardstone: ['stone', 'ice', { rune: true }], cantonsbadge: ['badge', 'red'],
    bloodtorc: ['torc', 'red'], ledger: ['book', 'leather'], jadeseal: ['seal', 'jade'], founderseal: ['seal', 'gold'],
    sunlotus: ['lotus', 'silk'], hollowcrown: ['crown', 'dark'], crown: ['crown', 'gold', { gem: 'red' }],
  };
  const FALLBACK = { weapon: ['blade', 'steel', { len: 9 }], armor: ['armor', 'leather'], relic: ['gem', 'gold'], consumable: ['flask', 'green'] };

  // a tiny pixel painter on a 16×16 grid
  function painter(g) {
    const px = (x, y, c) => { if (c) { g.fillStyle = c; g.fillRect(x, y, 1, 1); } };
    const rect = (x, y, w, h, c) => { g.fillStyle = c; g.fillRect(x, y, w, h); };
    const line = (x0, y0, x1, y1, c) => { const n = Math.max(Math.abs(x1 - x0), Math.abs(y1 - y0)); for (let i = 0; i <= n; i++) px(Math.round(x0 + (x1 - x0) * i / n), Math.round(y0 + (y1 - y0) * i / n), c); };
    const disc = (cx, cy, r, c) => { for (let y = -r; y <= r; y++) for (let x = -r; x <= r; x++) if (x * x + y * y <= r * r + r * 0.6) px(cx + x, cy + y, c); };
    return { px, rect, line, disc };
  }
  // a diagonal weapon: the business end at top right, the grip at bottom left
  function diag(P, len, c, w) { for (let i = 0; i < len; i++) { P.px(14 - i, 1 + i, c[0]); if (w) P.px(14 - i, 2 + i, c[1]); P.px(15 - i, 2 + i, c[2]); } }
  const ART = {
    blade(P, c, o) {
      const len = o.len || 9, hilt = C[o.hilt || 'gold'] || C.gold;
      if (o.glow) { for (let i = 0; i < len; i++) P.px(13 - i, 1 + i, o.glow); }
      diag(P, len, c, o.wide);
      const gx = 14 - len, gy = 1 + len;   // the crossguard
      P.line(gx - 1, gy - 1, gx + 2, gy + 2, hilt[1]); P.px(gx - 1, gy - 1, hilt[0]);
      P.line(gx - 1, gy + 1, gx - 3, gy + 3, C.wood[1]); P.px(gx - 4, gy + 4, hilt[0]); P.px(gx - 3, gy + 4, hilt[2]);
    },
    mace(P, c) { P.line(3, 13, 10, 6, C.wood[1]); P.line(4, 13, 11, 6, C.wood[2]); P.disc(11, 4, 3, c[1]); P.disc(10, 3, 1, c[0]); for (const [x, y] of [[11, 0], [15, 4], [11, 8], [7, 4]]) P.px(x, y, c[2]); },
    hammer(P, c, o) { P.line(2, 14, 10, 6, C.wood[1]); P.line(3, 14, 11, 6, C.wood[2]); P.rect(7, 1, 8, 5, c[1]); P.rect(7, 1, 8, 1, c[0]); P.rect(7, 5, 8, 1, c[2]); if (o.glow) { P.px(9, 3, o.glow); P.px(12, 3, o.glow); P.line(13, 7, 15, 9, o.glow); } },
    pick(P, c) { P.line(3, 14, 11, 4, C.wood[1]); P.line(4, 14, 12, 4, C.wood[2]); P.line(6, 2, 14, 6, c[1]); P.line(6, 1, 14, 5, c[0]); P.px(5, 2, c[2]); P.px(15, 7, c[2]); },
    axe(P, c) { P.line(3, 14, 11, 3, C.wood[1]); P.line(4, 14, 12, 3, C.wood[2]); for (let y = 1; y <= 8; y++) { const w = 4 - Math.abs(y - 4.5) * 0.6; P.rect(11, y, Math.round(w), 1, y < 3 ? c[0] : c[1]); } P.line(15, 1, 15, 8, c[2]); },
    trident(P, c, o) { P.line(2, 14, 11, 5, C.wood[1]); P.line(3, 14, 12, 5, c[2]); P.line(11, 5, 14, 2, c[1]); P.line(10, 4, 10, 0, c[0]); P.line(12, 6, 15, 6, c[0]); P.px(15, 1, c[0]); if (o.glow) { P.px(9, 1, o.glow); P.px(14, 7, o.glow); } },
    staff(P, c, o) { P.line(3, 15, 11, 4, c[1]); P.line(4, 15, 12, 4, c[2]); P.disc(12, 3, 2, (C[o.gem] || C.purple)[1]); P.px(11, 2, (C[o.gem] || C.purple)[0]); P.px(14, 1, '#ffffff'); },
    armor(P, c, o) {
      P.rect(3, 3, 10, 11, c[1]); P.rect(1, 3, 3, 5, c[1]); P.rect(12, 3, 3, 5, c[1]);   // body and shoulders
      P.rect(6, 2, 4, 2, '#0b0f17'); P.rect(3, 3, 10, 1, c[0]); P.rect(1, 3, 3, 1, c[0]); P.rect(12, 3, 3, 1, c[0]);
      P.rect(3, 13, 10, 1, c[2]); P.line(8, 4, 8, 12, c[2]);
      if (o.rings) for (let y = 5; y < 13; y += 2) for (let x = 4; x < 12; x += 2) P.px(x + (y % 4 === 1 ? 1 : 0), y, c[2]);
      if (o.scales) for (let y = 5; y < 13; y += 2) for (let x = 4; x < 12; x += 3) { P.px(x, y, c[0]); P.px(x + 1, y + 1, c[2]); }
      if (o.plate) { P.rect(4, 6, 8, 1, c[0]); P.rect(4, 9, 8, 1, c[0]); P.px(5, 4, '#ffffff'); }
      if (o.patch) { P.rect(5, 7, 3, 3, c[2]); P.rect(10, 10, 2, 2, c[0]); }
      if (!o.rings && !o.scales && !o.plate) { P.rect(3, 10, 10, 1, C.wood[2]); P.px(8, 10, C.gold[1]); }   // a belt and buckle
    },
    cloak(P, c) { for (let y = 2; y <= 14; y++) { const w = 4 + Math.floor((y - 2) * 0.6); P.rect(8 - w, y, w * 2, 1, y < 4 ? c[0] : c[1]); } P.rect(5, 2, 6, 2, c[2]); P.px(8, 3, C.gold[1]); for (const x of [4, 8, 12]) P.line(x, 6, x - (x < 8 ? 1 : x > 8 ? -1 : 0), 14, c[2]); },
    flask(P, c, o) { const top = o.tall ? 2 : 4; P.rect(7, top, 2, 3, '#cfe9ff'); P.rect(6, top - 1, 4, 1, C.wood[1]); P.disc(8, 10, 4, '#cfe9ff'); P.disc(8, 10, 3, c[1]); P.rect(5, 8, 7, 1, c[0]); P.px(6, 9, '#ffffff'); P.px(10, 12, c[2]); },
    vial(P, c) { P.rect(6, 3, 4, 11, '#f5f7fb'); P.rect(7, 6, 2, 7, c[1]); P.rect(5, 2, 6, 1, '#9aa6b5'); P.line(6, 5, 9, 5, c[2]); P.px(7, 7, '#ffffff'); },
    jar(P, c) { P.rect(4, 5, 8, 9, '#d6e2ee'); P.rect(5, 6, 6, 7, c[1]); P.rect(4, 3, 8, 2, C.wood[1]); P.rect(4, 3, 8, 1, C.wood[0]); P.px(6, 7, '#ffffff'); },
    bottle(P, c) { P.rect(7, 1, 2, 4, c[2]); P.rect(7, 0, 2, 1, C.wood[1]); P.rect(5, 5, 6, 10, c[1]); P.rect(5, 5, 6, 1, c[2]); P.rect(6, 8, 4, 3, '#f1ede4'); P.px(6, 6, c[0]); },
    mug(P, c) { P.rect(3, 4, 8, 11, C.wood[1]); P.rect(4, 5, 6, 1, '#f5f0e1'); P.rect(4, 6, 6, 8, c[1]); P.rect(11, 6, 3, 1, C.wood[1]); P.rect(13, 6, 1, 5, C.wood[1]); P.rect(11, 10, 3, 1, C.wood[1]); P.rect(3, 4, 8, 2, '#fffaf0'); P.rect(3, 8, 8, 1, C.wood[2]); },
    cup(P, c) { P.rect(3, 8, 10, 5, '#f5f7fb'); P.rect(4, 13, 8, 1, '#c9d2de'); P.rect(4, 8, 8, 1, c[1]); P.rect(13, 9, 2, 2, '#f5f7fb'); P.line(6, 2, 7, 6, 'rgba(255,255,255,0.6)'); P.line(9, 1, 10, 5, 'rgba(255,255,255,0.6)'); P.px(6, 10, c[2]); },
    fish(P, c, o) { const L = o.long ? 13 : 10, x0 = 8 - L / 2; P.rect(x0, 7, L, 3, c[1]); P.rect(x0 + 1, 6, L - 2, 1, c[0]); P.rect(x0 + 1, 10, L - 2, 1, c[2]); P.line(x0 + L, 8, x0 + L + 2, 6, c[1]); P.line(x0 + L, 8, x0 + L + 2, 10, c[1]); P.px(x0 + 1, 7, '#0b0f17'); },
    bowl(P, c) { P.rect(2, 8, 12, 2, '#b07a46'); P.rect(3, 10, 10, 2, '#8a5a2b'); P.rect(5, 12, 6, 1, '#5a3a1a'); P.rect(3, 7, 10, 1, c[1]); P.px(5, 7, c[0]); P.px(9, 7, '#7dbb4a'); P.line(6, 2, 6, 5, 'rgba(255,255,255,0.5)'); P.line(9, 1, 9, 4, 'rgba(255,255,255,0.5)'); },
    ham(P, c) { P.disc(7, 8, 5, c[1]); P.disc(6, 7, 3, c[0]); P.rect(11, 10, 4, 2, '#f5f0e1'); P.px(15, 9, '#f5f0e1'); P.px(15, 12, '#f5f0e1'); P.px(8, 12, c[2]); },
    pie(P, c) { P.rect(2, 9, 12, 4, '#c08a4e'); P.rect(3, 6, 10, 3, c[0]); P.rect(3, 13, 10, 1, '#5a3a1a'); P.line(5, 7, 7, 8, c[2]); P.line(9, 7, 11, 8, c[2]); P.rect(2, 9, 12, 1, '#e0b070'); },
    loaf(P, c) { P.rect(2, 7, 12, 6, c[0]); P.rect(3, 6, 10, 1, c[0]); P.rect(2, 12, 12, 1, c[2]); P.line(5, 7, 6, 9, c[2]); P.line(8, 7, 9, 9, c[2]); P.line(11, 7, 12, 9, c[2]); },
    ration(P, c) { P.rect(2, 5, 12, 8, '#a8916a'); P.rect(2, 5, 12, 1, '#c9b48a'); P.rect(7, 5, 2, 8, C.wood[2]); P.rect(2, 8, 12, 1, C.wood[2]); P.rect(2, 12, 12, 1, '#6b5a3c'); },
    bomb(P, c) { P.disc(7, 10, 5, c[2]); P.disc(6, 9, 2, c[1]); P.px(5, 7, '#ffffff'); P.rect(9, 4, 2, 2, c[1]); P.line(11, 3, 13, 1, C.wood[1]); P.px(14, 0, '#ffd86b'); P.px(15, 1, '#ff8a3d'); P.px(13, 0, '#ff8a3d'); },
    firepot(P, c) { P.disc(8, 10, 5, c[1]); P.rect(5, 4, 6, 2, c[2]); P.rect(6, 5, 4, 2, c[1]); P.px(6, 9, c[0]); P.line(8, 3, 8, 1, '#ffd86b'); P.px(7, 2, '#ff8a3d'); P.px(9, 1, '#ff8a3d'); },
    scroll(P, c) { P.rect(4, 3, 8, 10, c[0]); P.rect(3, 2, 10, 2, c[2]); P.rect(3, 12, 10, 2, c[2]); for (let y = 5; y < 11; y += 2) P.rect(5, y, 6, 1, '#8a7a5a'); P.px(10, 13, '#c0392b'); },
    stone(P, c, o) { P.rect(3, 6, 10, 6, c[1]); P.rect(4, 5, 8, 1, c[0]); P.rect(3, 11, 10, 1, c[2]); P.px(4, 7, c[0]); if (o.rune) { P.line(7, 7, 9, 9, '#7bdfff'); P.line(9, 7, 7, 9, '#7bdfff'); } },
    torch(P, c) { P.line(4, 15, 10, 6, c[1]); P.line(5, 15, 11, 6, c[2]); P.rect(9, 5, 4, 2, '#5a5a5a'); P.disc(11, 3, 2, '#ff8a3d'); P.px(11, 2, '#ffe08a'); P.px(12, 0, '#ffd86b'); },
    spyglass(P, c) { P.line(2, 13, 12, 3, c[1]); P.line(3, 13, 13, 3, c[1]); P.line(3, 14, 13, 4, c[2]); P.rect(11, 1, 4, 4, c[0]); P.px(13, 2, '#bfe3ff'); P.px(5, 11, '#5a3a1a'); P.px(8, 8, '#5a3a1a'); },
    bandage(P, c) { P.disc(8, 8, 5, c[0]); P.disc(8, 8, 2, c[2]); P.rect(10, 11, 5, 3, c[0]); P.px(12, 12, '#e0453f'); P.px(11, 12, '#e0453f'); },
    gem(P, c, o) { P.rect(5, 3, 6, 2, c[0]); P.rect(3, 5, 10, 2, c[1]); P.line(3, 7, 8, 13, c[2]); P.line(12, 7, 8, 13, c[2]); for (let y = 7; y < 13; y++) P.rect(4 + (y - 7) * 0.8, y, Math.max(1, 8 - (y - 7) * 1.6), 1, c[1]); P.px(5, 4, '#ffffff'); P.px(6, 5, '#ffffff'); if (o.rift) { P.line(7, 4, 9, 11, '#0b0f17'); } },
    pearl(P, c) { P.rect(3, 11, 10, 3, '#9aa6b5'); P.disc(8, 8, 4, c[0]); P.disc(9, 9, 2, c[1]); P.px(6, 6, '#ffffff'); P.line(11, 4, 13, 2, '#7b9bff'); },
    charm(P, c) { P.line(4, 1, 8, 6, '#8f5c32'); P.line(12, 1, 8, 6, '#8f5c32'); P.rect(6, 6, 4, 7, c[0]); P.rect(5, 8, 6, 3, c[1]); P.px(7, 9, c[2]); P.px(8, 9, c[2]); P.rect(7, 13, 2, 2, c[1]); },
    ring(P, c, o) { P.disc(8, 10, 4, c[1]); P.disc(8, 10, 2, 'rgba(0,0,0,0)'); g_clear(P, 8, 10, 2); P.rect(6, 3, 4, 3, (C[o.gem] || C.red)[1]); P.px(7, 3, '#ffffff'); P.px(8, 14, c[2]); },
    coin(P, c) { P.disc(8, 8, 5, c[2]); P.disc(8, 8, 4, c[1]); P.disc(7, 7, 2, c[0]); P.rect(7, 6, 2, 5, c[2]); P.px(5, 5, '#ffffff'); },
    collar(P, c) { P.disc(8, 8, 6, c[1]); g_clear(P, 8, 8, 4); for (const [x, y] of [[3, 5], [13, 5], [2, 9], [14, 9]]) P.px(x, y, '#cfd6e0'); P.rect(7, 13, 3, 3, C.gold[1]); P.px(8, 14, C.gold[0]); },
    badge(P, c) { P.rect(4, 2, 8, 9, c[1]); P.line(4, 11, 8, 14, c[1]); P.line(11, 11, 8, 14, c[1]); P.rect(7, 4, 2, 6, '#ffffff'); P.rect(5, 6, 6, 2, '#ffffff'); P.rect(4, 2, 8, 1, c[0]); },
    torc(P, c) { for (let a = 0.35; a < Math.PI * 2 - 0.35; a += 0.08) P.px(Math.round(8 + Math.cos(a + Math.PI / 2) * 6), Math.round(8 + Math.sin(a + Math.PI / 2) * 5), C.gold[1]); P.disc(5, 13, 1, c[1]); P.disc(11, 13, 1, c[1]); },
    book(P, c) { P.rect(3, 2, 10, 12, c[1]); P.rect(4, 3, 8, 10, c[0]); P.rect(3, 2, 2, 12, c[2]); P.rect(6, 5, 5, 1, C.gold[1]); P.rect(6, 7, 5, 1, C.gold[1]); P.rect(12, 3, 1, 10, '#f5f0e1'); },
    seal(P, c) { P.rect(5, 2, 6, 7, c[1]); P.rect(5, 2, 6, 1, c[0]); P.rect(3, 9, 10, 5, c[1]); P.rect(3, 9, 10, 1, c[0]); P.rect(3, 13, 10, 1, c[2]); P.rect(6, 11, 4, 1, c[2]); P.px(6, 4, '#ffffff'); },
    lotus(P, c) { P.rect(3, 11, 10, 2, '#34b27a'); for (const [x, h] of [[4, 4], [6, 6], [8, 8], [10, 6], [12, 4]]) P.rect(x - 1, 11 - h, 2, h, x === 8 ? c[0] : c[1]); P.px(8, 4, '#ffd86b'); },
    crown(P, c, o) { P.rect(2, 8, 12, 5, c[1]); P.rect(2, 12, 12, 1, c[2]); for (const x of [2, 7, 12]) { P.rect(x, 4, 2, 4, c[1]); P.px(x, 4, c[0]); } P.rect(2, 8, 12, 1, c[0]); if (o.gem) P.rect(7, 9, 2, 2, (C[o.gem] || C.red)[1]); else P.line(6, 9, 9, 12, '#0b0f17'); },
  };
  function g_clear(P, cx, cy, r) { P.g.save(); P.g.globalCompositeOperation = 'destination-out'; P.disc(cx, cy, r, '#000'); P.g.restore(); }

  function lookOf(id) {
    const base = typeof baseOf === 'function' ? baseOf(id) : id;
    if (LOOK[base]) return LOOK[base];
    const kind = typeof itemKind === 'function' ? itemKind(id) : 'consumable';
    return FALLBACK[kind] || FALLBACK.consumable;
  }
  const cache = new Map();
  function iconCanvas(id) {
    const key = typeof baseOf === 'function' ? baseOf(id) : id;
    if (cache.has(key)) return cache.get(key);
    const c = document.createElement('canvas'); c.width = c.height = 16;
    const g = c.getContext('2d'), P = painter(g); P.g = g;
    const [art, pal, extra] = lookOf(id);
    try { (ART[art] || ART.gem)(P, C[pal] || C.steel, extra || {}); } catch (e) { g.clearRect(0, 0, 16, 16); ART.gem(P, C.gold, {}); }
    // a dark outline so every icon reads on any background
    const d = g.getImageData(0, 0, 16, 16).data, solid = (x, y) => x >= 0 && y >= 0 && x < 16 && y < 16 && d[(y * 16 + x) * 4 + 3] > 40;
    const out = document.createElement('canvas'); out.width = out.height = 18;
    const o = out.getContext('2d'); o.fillStyle = 'rgba(8,10,20,0.85)';
    for (let y = -1; y <= 16; y++) for (let x = -1; x <= 16; x++) if (!solid(x, y) && (solid(x - 1, y) || solid(x + 1, y) || solid(x, y - 1) || solid(x, y + 1))) o.fillRect(x + 1, y + 1, 1, 1);
    o.drawImage(c, 1, 1);
    cache.set(key, out);
    return out;
  }
  const urls = new Map();
  window.itemIcon = function (id) {
    const key = typeof baseOf === 'function' ? baseOf(id) : id;
    if (!urls.has(key)) {
      const s = document.createElement('canvas'); s.width = s.height = 36;
      const g = s.getContext('2d'); g.imageSmoothingEnabled = false; g.drawImage(iconCanvas(id), 0, 0, 36, 36);
      urls.set(key, s.toDataURL());
    }
    return urls.get(key);
  };
  window.drawItemIcon = function (g, id, x, y, size) {
    const keep = g.imageSmoothingEnabled; g.imageSmoothingEnabled = false;
    g.drawImage(iconCanvas(id), x, y, size, size);
    g.imageSmoothingEnabled = keep;
  };
  window.ITEM_ICON_IDS = Object.keys(LOOK);
})();
