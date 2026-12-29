// Draws one illustration per story for /world/story into public_html/images/story,
// from the game's own scene backdrops and pixel sprites.
//
//   php artisan serve --port=8899 &
//   PLAYWRIGHT=/path/to/node_modules/playwright/index.mjs node tools/capture-story.mjs
import fs from 'fs';
const { chromium } = await import(process.env.PLAYWRIGHT || '/Users/terence/repo/as-website1-laravel/node_modules/playwright/index.mjs');
const OUT = new URL('../public_html/images/story/', import.meta.url).pathname, BASE = process.env.BASE || 'http://127.0.0.1:8899';
fs.mkdirSync(OUT, { recursive: true });
// backdrop, then [sprite, centre x (0..1), height in px, flip]
const STORIES = {
  1: ['hall', [['king', 0.5, 150], ['player', 0.27, 110], ['darkknight', 0.75, 120, true]]],
  2: ['sea', [['ship', 0.16, 140], ['king:tianxia', 0.42, 110], ['king:suryadesh', 0.56, 110], ['king:severin', 0.70, 110], ['wraith', 0.88, 130, true]]],
  3: ['grotto', [['player', 0.2, 100], ['direwolf', 0.42, 90, true], ['zombie', 0.58, 105, true], ['giant', 0.8, 170, true]]],
  4: ['road', [['player', 0.18, 105], ['direwolf', 0.42, 90, true], ['troll', 0.6, 130, true], ['wraith', 0.82, 140, true]]],
  5: ['town', [['guard', 0.2, 100], ['merchant', 0.36, 100], ['player', 0.52, 105], ['farmer', 0.68, 100, true], ['villager', 0.83, 100, true]]],
  6: ['sea', [['ship', 0.25, 140], ['giant', 0.62, 170, true], ['giant', 0.83, 150, true]]],
};
const b = await chromium.launch(); const pg = await b.newPage({ viewport: { width: 1000, height: 760 } });
const errors = []; pg.on('pageerror', (e) => errors.push(e.message));
await pg.goto(`${BASE}/play`); await pg.waitForTimeout(1500);
try { await pg.waitForFunction(() => !!player, null, { timeout: 8000 }); } catch { await pg.evaluate(() => startRun(null)); }
await pg.evaluate(() => chooseClass('warrior')); await pg.waitForTimeout(1200);
for (const [n, [bg, cast]] of Object.entries(STORIES)) {
  const data = await pg.evaluate(([bg, cast]) => {
    const W = 960, H = 360, c = document.createElement('canvas'); c.width = W; c.height = H;
    const g = c.getContext('2d'); drawSceneBackdrop(g, bg, W, H);
    const ground = H - 34; g.imageSmoothingEnabled = false;
    for (const [name, fx, ht, flip] of cast) {
      const img = sprite(name === 'player' ? playerSprite() : name), s = Math.max(1, Math.round(ht / img.width)), sz = img.width * s, x = Math.round(fx * W - sz / 2), y = ground - sz;
      g.fillStyle = 'rgba(0,0,0,0.35)'; g.beginPath(); g.ellipse(fx * W, ground - s, sz * 0.32, s * 3, 0, 0, Math.PI * 2); g.fill();
      if (flip) { g.save(); g.translate(x + sz, y); g.scale(-1, 1); g.drawImage(img, 0, 0, sz, sz); g.restore(); } else g.drawImage(img, x, y, sz, sz);
    }
    const v = g.createRadialGradient(W / 2, H / 2, H * 0.3, W / 2, H / 2, W * 0.6); v.addColorStop(0, 'rgba(0,0,0,0)'); v.addColorStop(1, 'rgba(0,0,0,0.5)');
    g.fillStyle = v; g.fillRect(0, 0, W, H);
    return c.toDataURL('image/webp', 0.86);
  }, [bg, cast]);
  fs.writeFileSync(`${OUT}story-${n}.webp`, Buffer.from(data.split(',')[1], 'base64'));
}
if (errors.length) console.error(errors.join('\n'));
await b.close();
