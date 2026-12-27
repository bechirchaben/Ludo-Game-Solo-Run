// Maquettes haute fidélité (S1-15) : compile la feuille des maquettes, ouvre chaque écran dans
// Chrome sans interface (protocole DevTools), vérifie les contrastes dans la page et exporte
// les captures PNG dans docs/maquettes/haute-fidelite/.
//
//   node scripts/maquettes-haute-fidelite.mjs [filtre] [--sans-sass] [--sans-capture]
//
// filtre : un identifiant d'écran (E4, E6b…) ; --sans-sass : réutilise maquettes.css déjà compilée ;
// --sans-capture : audit seul, aucun PNG écrit. Chrome : variable CHROME, sinon chemin usuel.
// Sortie 1 si un contraste est insuffisant, une ressource manque ou la page lève une erreur.
import http from 'node:http';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { spawn, spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const sourceDir = 'docs/maquettes/haute-fidelite/source';
const outDir = path.join(root, 'docs/maquettes/haute-fidelite');
const args = process.argv.slice(2);
const filter = args.find((a) => !a.startsWith('--'));
const skipSass = args.includes('--sans-sass');
const skipCapture = args.includes('--sans-capture');

const SCREENS = [
  ['E1', 'connexion'], ['E2', 'salon'], ['E3', 'salle-attente'], ['E4', 'partie-jour'], ['E4', 'partie-nuit', 'nuit'],
  ['E5', 'fin-de-partie'], ['E6', 'profil'], ['E6b', 'classement'], ['E7', 'rejeu'],
];
const DEVICES = [['ordinateur', 1280, 1], ['mobile', 360, 2]];
// Captures en thème clair ; le thème sombre (système) est audité sans capture.
const SCHEMES = [['light', true], ['dark', false]];

// 1. Compilation (image du service sass de compose.yaml, sans réseau).
if (!skipSass) {
  const run = spawnSync('docker', ['run', '--rm', '--network', 'none', '-v', `${root}:/work`, '-w', '/work', '--entrypoint', 'sass', 'ludo-sass:dev',
    '--no-source-map', '--fatal-deprecation=1.80.0', `${sourceDir}/maquettes.scss`], { encoding: 'utf8', maxBuffer: 1 << 24 });
  if (run.status !== 0) { console.error(run.stderr || run.error?.message || 'Compilation impossible.'); process.exit(1); }
  fs.writeFileSync(path.join(root, sourceDir, 'maquettes.css'), run.stdout);
  console.log(`Feuille compilée : ${sourceDir}/maquettes.css (${run.stdout.length} octets).`);
}

// 2. Serveur du dépôt avec la politique de sécurité de nginx (aucun style ni script en ligne).
const csp = fs.readFileSync(path.join(root, 'docker/nginx/default.conf'), 'utf8').match(/Content-Security-Policy "([^"]+)"/)[1];
const types = { '.html': 'text/html; charset=utf-8', '.js': 'text/javascript; charset=utf-8', '.css': 'text/css; charset=utf-8', '.svg': 'image/svg+xml' };
const missing = [];
const server = http.createServer((req, res) => {
  const file = path.join(root, decodeURIComponent(new URL(req.url, 'http://x').pathname));
  if (!file.startsWith(root) || !fs.existsSync(file) || !fs.statSync(file).isFile()) {
    if (!req.url.endsWith('favicon.ico')) missing.push(req.url);
    res.writeHead(404); res.end(); return;
  }
  res.writeHead(200, { 'Content-Type': types[path.extname(file)] ?? 'application/octet-stream', 'Content-Security-Policy': csp });
  fs.createReadStream(file).pipe(res);
});
await new Promise((r) => server.listen(0, '127.0.0.1', r));
const base = `http://127.0.0.1:${server.address().port}/${sourceDir}/maquette.html`;

// 3. Chrome sans interface, piloté par le protocole DevTools.
const defaultChrome = { win32: 'C:/Program Files/Google/Chrome/Application/chrome.exe', darwin: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome' }[process.platform] ?? 'google-chrome';
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'ludo-hf-'));
const browser = spawn(process.env.CHROME ?? defaultChrome, ['--headless=new', '--disable-gpu', '--hide-scrollbars', '--remote-debugging-port=0', `--user-data-dir=${profile}`, 'about:blank'], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let port;
for (let i = 0; i < 100 && !port; i++) {
  await sleep(100);
  try { port = fs.readFileSync(path.join(profile, 'DevToolsActivePort'), 'utf8').split('\n')[0]; } catch { /* Chrome démarre encore */ }
}
if (!port) { console.error('Chrome introuvable : définir la variable CHROME.'); browser.kill(); server.close(); process.exit(1); }
const target = (await (await fetch(`http://127.0.0.1:${port}/json/list`)).json()).find((t) => t.type === 'page');
const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener('open', r));
let nextId = 0;
const pending = new Map();
const pageErrors = [];
ws.addEventListener('message', (e) => {
  const m = JSON.parse(e.data);
  if (pending.has(m.id)) { pending.get(m.id)(m); pending.delete(m.id); return; }
  if (m.method === 'Runtime.exceptionThrown') pageErrors.push(m.params.exceptionDetails.exception?.description ?? m.params.exceptionDetails.text);
  if (m.method === 'Log.entryAdded' && m.params.entry.level === 'error' && !m.params.entry.url?.endsWith('favicon.ico')) pageErrors.push(m.params.entry.text);
  if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') pageErrors.push(m.params.args.map((a) => a.value ?? a.description).join(' '));
});
const send = (method, params = {}) => new Promise((r) => { const id = ++nextId; pending.set(id, r); ws.send(JSON.stringify({ id, method, params })); });
const evaluate = async (expression) => (await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true })).result?.result?.value;
await send('Runtime.enable');
await send('Log.enable');

// 4. Audit des contrastes, exécuté dans la page : texte ≥ 4,5 (grand texte ≥ 3), icônes ≥ 3,
// contre le fond effectif (fonds semi-transparents composés jusqu'à la racine).
// Exemption WCAG 1.4.3 : commandes désactivées.
const audit = (width) => `(() => {
  const parse = (c) => {
    let m = c.match(/^rgba?\\(([\\d.]+),? ([\\d.]+),? ([\\d.]+)(?:,? \\/? ?([\\d.]+))?\\)$/);
    if (m) return [+m[1], +m[2], +m[3], m[4] === undefined ? 1 : +m[4]];
    m = c.match(/^color\\(srgb ([\\d.e-]+) ([\\d.e-]+) ([\\d.e-]+)(?: \\/ ([\\d.]+))?\\)$/);
    if (m) return [m[1] * 255, m[2] * 255, m[3] * 255, m[4] === undefined ? 1 : +m[4]];
    return null;
  };
  const over = (top, under) => {
    const a = top[3] + under[3] * (1 - top[3]);
    if (a === 0) return [0, 0, 0, 0];
    return [0, 1, 2].map((i) => (top[i] * top[3] + under[i] * under[3] * (1 - top[3])) / a).concat(a);
  };
  const lum = ([r, g, b]) => [r, g, b].map((v) => { v /= 255; return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; })
    .reduce((s, v, i) => s + v * [0.2126, 0.7152, 0.0722][i], 0);
  const ratio = (a, b) => { const [x, y] = [lum(a), lum(b)].sort((p, q) => q - p); return (x + 0.05) / (y + 0.05); };
  const background = (el) => {
    const layers = [];
    for (let n = el; n; n = n.parentElement) {
      const s = getComputedStyle(n);
      const c = parse(s.backgroundColor);
      if (c && c[3] > 0) { layers.push(c); if (c[3] >= 1) break; }
      else if (s.backgroundImage !== 'none') return null;
    }
    return layers.reduceRight((acc, layer) => over(layer, acc), [255, 255, 255, 1]);
  };
  const visible = (el) => { const r = el.getBoundingClientRect(); const s = getComputedStyle(el); return r.width > 1 && r.height > 1 && s.visibility !== 'hidden'; };
  const exempt = (el) => el.closest(':disabled, [aria-disabled="true"], [aria-hidden="true"]:not(.ludo-icon)') !== null;
  const failures = []; let checked = 0, skipped = 0;
  const check = (el, fgColor, min, label) => {
    const bg = background(el); const fg = parse(fgColor);
    if (!bg || !fg) { skipped++; return; }
    checked++;
    const r = ratio(over(fg, bg), bg);
    if (r < min) failures.push(label + ' : ' + r.toFixed(2) + ' < ' + min + ' (' + fgColor + ' sur rgb(' + bg.slice(0, 3).map(Math.round).join(', ') + '))');
  };
  const seen = new Set();
  const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
  for (let t = walker.nextNode(); t; t = walker.nextNode()) {
    const el = t.parentElement;
    if (!t.textContent.trim() || seen.has(el) || !visible(el) || exempt(el)) continue;
    seen.add(el);
    const s = getComputedStyle(el); const size = parseFloat(s.fontSize); const bold = +s.fontWeight >= 700;
    const large = size >= 24 || (bold && size >= 18.66);
    check(el, s.color, large ? 3 : 4.5, 'texte « ' + t.textContent.trim().slice(0, 40) + ' »');
  }
  for (const svg of document.querySelectorAll('svg.ludo-icon')) {
    if (!visible(svg) || svg.closest(':disabled, [aria-disabled="true"]')) continue;
    check(svg, getComputedStyle(svg).color, 3, 'icône ' + (svg.querySelector('use')?.getAttribute('href').split('#')[1] ?? '?'));
  }
  // Débordement : un élément dépasse la largeur demandée hors d'une zone défilante (en émulation
  // mobile, la fenêtre s'élargit avec le contenu : scrollWidth ne suffit pas).
  const scrolls = (n) => { for (let p = n.parentElement; p; p = p.parentElement) if (/auto|scroll|hidden/.test(getComputedStyle(p).overflowX)) return true; return false; };
  const wide = [...document.body.querySelectorAll('*')].filter((n) => n.getBoundingClientRect().right > ${width} + 1 && visible(n) && !scrolls(n));
  const overflow = wide.length ? ['débordement horizontal : ' + wide.length + ' élément(s), dont ' + wide.slice(0, 3).map((n) => n.className || n.tagName).join(', ') + ' (' + Math.round(Math.max(...wide.map((n) => n.getBoundingClientRect().right))) + ' > ${width})'] : [];
  return JSON.stringify({ checked, skipped, failures: overflow.concat(failures) });
})()`;

// 5. Une capture par écran et par appareil.
let failed = 0;
let written = 0;
for (const [id, slug, cycle] of SCREENS.filter(([id]) => !filter || id === filter)) {
  for (const [device, width, scale] of DEVICES) for (const [scheme, capture] of SCHEMES) {
    pageErrors.length = 0; missing.length = 0;
    await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: scheme }] });
    await send('Emulation.setDeviceMetricsOverride', { width, height: 800, deviceScaleFactor: scale, mobile: width < 600 });
    await send('Page.navigate', { url: `${base}?ecran=${id}${cycle ? `&cycle=${cycle}` : ''}` });
    let ready;
    for (let i = 0; i < 50 && !ready; i++) { await sleep(100); ready = await evaluate('document.readyState === "complete" && document.documentElement.dataset.ready'); }
    await evaluate('document.fonts.ready.then(() => true)');
    await sleep(250); // le sprite d'icônes est chargé à part par <use>
    const height = await evaluate('Math.ceil(document.documentElement.scrollHeight)');
    await send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: scale, mobile: width < 600 });
    const report = JSON.parse(await evaluate(audit(width)) ?? '{"checked":0,"skipped":0,"failures":["audit impossible"]}');
    const problems = [...report.failures, ...pageErrors.map((e) => 'erreur de page : ' + e), ...missing.map((u) => 'ressource absente : ' + u)];
    if (!ready) problems.push('écran non construit (dataset.ready absent)');
    const name = `${id}-${slug}-${device}.png`;
    if (capture && !skipCapture) {
      const shot = await send('Page.captureScreenshot', { format: 'png' });
      fs.writeFileSync(path.join(outDir, name), Buffer.from(shot.result.data, 'base64'));
      written++;
    }
    if (problems.length) failed++;
    console.log(`${problems.length ? 'ÉCHEC' : 'OK   '} ${capture ? name : `${id}-${slug}-${device}, thème sombre (audit)`} (${width}×${height}) : ${report.checked} éléments contrôlés, ${report.skipped} sur fond dégradé ignorés`);
    for (const p of problems) console.log('      ' + p);
  }
}
ws.close(); browser.kill(); server.close();
console.log(`\n${written} capture(s) écrite(s) ; ${failed ? `${failed} écran(s) en échec` : 'tous les contrôles réussis'}.`);
process.exit(failed ? 1 : 0);
