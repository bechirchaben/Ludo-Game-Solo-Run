// Pages de test des frameworks dans un vrai navigateur (S1-16, #37) : ce que Node ne sait pas
// vérifier (DOM réel, cascade CSS, préférences média) est vérifié par des pages HTML qui
// écrivent leur verdict dans <html data-result="ok|echec">. Ce script les ouvre dans Chrome
// sans interface, sous la politique de sécurité de nginx, et lit ce verdict.
//
//   node scripts/pages-de-test.mjs            # toutes les pages
//   node scripts/pages-de-test.mjs themes     # filtre sur le nom de la page
//
// Prérequis : frameworks/nyx-sass/dist/nyx.css compilé (tests SASS) ; Chrome (variable CHROME).
// Code de sortie : 0 si toutes les combinaisons réussissent, 1 sinon.
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { serveRepository, launchChrome } from './lib/navigateur.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const filter = process.argv[2] ?? '';

// Combinaisons : [libellé, préférences média émulées, paramètre d'URL, largeur d'écran (facultative)].
// ?racine= simule le choix explicite d'un thème (data-nyx-theme) contre le système.
const MEDIA = [
  ['aucune préférence', [], ''],
  ['système sombre', [['prefers-color-scheme', 'dark']], ''],
  ['système sombre, choix clair', [['prefers-color-scheme', 'dark']], '?racine=light'],
  ['système clair, choix sombre', [['prefers-color-scheme', 'light']], '?racine=dark'],
  ['contraste élevé, clair', [['prefers-contrast', 'more']], ''],
  ['contraste élevé, système sombre', [['prefers-contrast', 'more'], ['prefers-color-scheme', 'dark']], ''],
  ['contraste élevé, choix sombre', [['prefers-contrast', 'more']], '?racine=dark'],
  ['couleurs forcées', [['forced-colors', 'active']], ''],
  ['mouvement réduit', [['prefers-reduced-motion', 'reduce']], ''],
];

// Composants : du plus petit écran exigé (320, RGAA 10.11) à l'ordinateur, dans les deux thèmes.
const SCREENS = [
  ['320 de large, clair', [], '?racine=light', 320],
  ['320 de large, sombre', [], '?racine=dark', 320],
  ['1280 de large, clair', [], '?racine=light', 1280],
  ['1280 de large, sombre', [], '?racine=dark', 1280],
  ['320 de large, couleurs forcées', [['forced-colors', 'active']], '', 320],
  ['mouvement réduit', [['prefers-reduced-motion', 'reduce']], '', 768],
];

// expected : erreurs provoquées exprès par la page (sondes), qui ne comptent pas comme échecs.
// La page vdom vérifie que la CSP bloque un attribut style écrit en texte (vérification « CSP »)
// et que le client HTTP signale une ressource absente (/absent.json, réponse 404).
const PAGES = [
  {
    name: 'vdom',
    file: 'frameworks/nyx-js/tests/browser/vdom.html',
    combos: [['sans émulation', [], '']],
    expected: { errors: [/Applying inline style violates .*'style-src 'self''/, /status of 404/], missing: ['/frameworks/nyx-js/tests/browser/absent.json'] },
  },
  { name: 'themes', file: 'frameworks/nyx-sass/tests/browser/themes.html', combos: MEDIA, needs: 'frameworks/nyx-sass/dist/nyx.css' },
  { name: 'ui', file: 'frameworks/nyx-js/tests/browser/ui.html', combos: SCREENS, needs: 'frameworks/nyx-sass/dist/nyx.css' },
].filter((page) => page.name.includes(filter));

for (const page of PAGES) {
  if (page.needs && !fs.existsSync(path.join(root, page.needs))) {
    console.error(`${page.needs} absent : lancer d'abord les tests SASS (ils compilent la feuille).`);
    process.exit(1);
  }
}

const server = await serveRepository(root);
const chrome = await launchChrome();
let total = 0;
let failed = 0;

try {
  for (const page of PAGES) {
    console.log(`\n${page.file}`);
    for (const [label, features, query, width] of page.combos) {
      total++;
      chrome.errors.length = 0;
      await chrome.send('Emulation.setEmulatedMedia', { features: features.map(([name, value]) => ({ name, value })) });
      if (width) await chrome.send('Emulation.setDeviceMetricsOverride', { width, height: 900, deviceScaleFactor: 1, mobile: false });
      else await chrome.send('Emulation.clearDeviceMetricsOverride');
      await chrome.send('Page.navigate', { url: `${server.base}/${page.file}${query}` });
      // La page vdom attend 300 ms avant de conclure (onerror asynchrone) : 10 s laissent de la marge.
      const result = await chrome.waitFor(`document.readyState === 'complete' && document.documentElement.dataset.result`);
      const { summary, items } = await chrome.evaluate(`({
        summary: document.getElementById('summary')?.textContent ?? '',
        items: [...document.querySelectorAll('#results li')].map((li) => li.textContent),
      })`) ?? { summary: '', items: [] };
      const errors = chrome.errors.filter((error) => !(page.expected?.errors ?? []).some((pattern) => pattern.test(error)));
      const ok = result === 'ok' && errors.length === 0;
      if (!ok) failed++;
      console.log(`  ${ok ? 'RÉUSSI' : 'ÉCHEC '} ${label} : ${summary || 'aucun verdict (page bloquée ?)'}`);
      for (const item of items.filter((text) => !/^(OK|RÉUSSI)/.test(text))) console.log(`         ${item}`);
      for (const error of errors) console.log(`         erreur de la page : ${error}`);
    }
  }
} finally {
  chrome.close();
  server.close();
}

const allowed = PAGES.flatMap((page) => page.expected?.missing ?? []);
const missing = server.missing.filter((url) => !allowed.includes(url));
for (const url of missing) console.log(`ressource absente : ${url}`);
console.log(`\n${total - failed}/${total} combinaisons réussies${missing.length > 0 ? `, ${missing.length} ressource(s) absente(s)` : ''}.`);
process.exit(failed === 0 && missing.length === 0 ? 0 : 1);
