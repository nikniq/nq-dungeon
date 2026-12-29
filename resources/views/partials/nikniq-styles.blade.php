{{-- Styles for the shared nikniq link and footer. Colours come from --nq-* custom properties with defaults,
     so each game can retint them without touching these rules. --}}
<style>
  .nq-logo{display:inline-grid;place-items:center;width:1.7em;height:1.7em;border-radius:.45em;background:var(--nq-brand,#141a5c);color:#fff;font:700 .78em/1 system-ui,sans-serif;letter-spacing:-.02em;box-shadow:inset 0 -2px 0 rgba(0,0,0,.25);flex:none}
  .nq-home{display:inline-flex;align-items:center;gap:7px;padding:3px 10px 3px 4px;border-radius:999px;border:1px solid var(--nq-line,rgba(255,255,255,.18));color:var(--nq-text,inherit);text-decoration:none;line-height:1.05;transition:border-color .15s,background .15s}
  .nq-home:hover,.nq-home:focus-visible{border-color:var(--nq-accent,#ffd86b);background:rgba(255,255,255,.05);outline:none}
  .nq-home-text{display:flex;flex-direction:column;font-weight:600;font-size:.9rem}
  .nq-home-sub{font-weight:400;font-size:.68rem;opacity:.7;text-transform:uppercase;letter-spacing:.06em}
  .nq-footer{margin-top:48px;border-top:1px solid var(--nq-line,rgba(255,255,255,.12));background:var(--nq-foot-bg,rgba(0,0,0,.25));color:var(--nq-muted,#a8b8c8);font-size:.9rem}
  .nq-footer a{color:var(--nq-link,#cfe9ff);text-decoration:none}.nq-footer a:hover{text-decoration:underline}
  .nq-footer-in{max-width:1100px;margin:0 auto;padding:32px 20px 20px;display:grid;grid-template-columns:minmax(220px,1.6fr) repeat(auto-fit,minmax(140px,1fr));gap:24px}
  .nq-footer-game{margin:0 0 6px;font-weight:700;font-size:1.1rem;color:var(--nq-heading,#fff)}
  .nq-footer-brand p{margin:0 0 12px;line-height:1.5}
  .nq-footer-back{display:inline-flex;align-items:center;gap:8px;padding:6px 12px 6px 6px;border-radius:8px;border:1px solid var(--nq-line,rgba(255,255,255,.18));font-weight:600}
  .nq-footer-back:hover{border-color:var(--nq-accent,#ffd86b);text-decoration:none!important}
  .nq-footer-h{margin:0 0 8px;font-weight:700;color:var(--nq-heading,#fff);font-size:.8rem;text-transform:uppercase;letter-spacing:.07em}
  .nq-footer-col ul{list-style:none;margin:0;padding:0}.nq-footer-col li{margin:0 0 6px}
  .nq-footer-bar{max-width:1100px;margin:0 auto;padding:14px 20px 22px;border-top:1px solid var(--nq-line,rgba(255,255,255,.08));display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;font-size:.8rem}
  @media (max-width:600px){.nq-footer-in{grid-template-columns:1fr 1fr}.nq-footer-brand{grid-column:1/-1}.nq-home-sub{display:none}}
</style>
