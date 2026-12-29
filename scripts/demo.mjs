// Mini-application de démonstration (S2-11, #48) : la servir, ou la vérifier dans Chrome.
//
//   node scripts/demo.mjs               # http://localhost:8090, Ctrl + C pour arrêter
//   node scripts/demo.mjs 8091          # autre port
//   node scripts/demo.mjs --verifier    # parcours complet dans Chrome (CI), code de sortie 1 en cas d'échec
//
// Seuls apps/todo-demo et nyx-js sont servis : ni le jeu, ni son API, ni Docker ne tournent.
// Si apps/todo-demo/dist/app.css manque, elle est compilée une fois avec l'image Dart Sass du dépôt
// (docker/sass), sans Compose : aucun .env n'est nécessaire. Supprimer dist/ pour recompiler.
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { serveRepository, launchChrome } from './lib/navigateur.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const app = 'apps/todo-demo';
const verify = process.argv.includes('--verifier');

if (!fs.existsSync(path.join(root, app, 'dist/app.css'))) {
  console.log('Compilation de la feuille (Docker)…');
  // Sous Linux, le fichier produit doit appartenir à l'utilisateur, pas à root.
  const user = process.platform === 'linux' ? ['--user', `${process.getuid()}:${process.getgid()}`] : [];
  try {
    execFileSync('docker', ['build', '-q', '-t', 'ludo-sass:dev', 'docker/sass'], { cwd: root, stdio: ['ignore', 'ignore', 'inherit'] });
    execFileSync('docker', ['run', '--rm', '--network', 'none', ...user, '-v', `${root}:/work`, '-w', '/work', '--entrypoint', 'sass', 'ludo-sass:dev',
      '--no-source-map', '--style=compressed', '--fatal-deprecation=1.80.0', `${app}/styles/main.scss`, `${app}/dist/app.css`], { stdio: 'inherit' });
  } catch (error) {
    console.error(`Feuille non compilée. Docker est-il démarré ? (${error.message.split('\n')[0]})`);
    process.exit(1);
  }
}
const server = await serveRepository(root, { app, port: verify ? 0 : Number(process.argv[2] ?? 8090) });
if (verify) process.exit(await check() ? 0 : 1);
console.log(`Démonstration : ${server.base.replace('127.0.0.1', 'localhost')} (Ctrl + C pour arrêter)`);

/** Parcours au clavier et à la souris, avec de vrais événements du navigateur. */
async function check() {
  const chrome = await launchChrome();
  let failed = 0;
  const report = (id, label, ok, detail) => {
    if (!ok) failed++;
    console.log(`${ok ? 'OK   ' : 'ÉCHEC'} ${id} ${label}${ok ? '' : ` : ${JSON.stringify(detail)}`}`);
  };
  /** Attend que l'expression soit vraie : pas de délai fixe, donc ni lenteur ni résultat aléatoire. */
  const expect = async (id, label, expression) => {
    const ok = await chrome.waitFor(expression, 4000);
    report(id, label, ok === true, ok ? ok : await chrome.evaluate('document.body.innerText'));
  };
  const text = (value) => chrome.send('Input.insertText', { text: value });
  const press = async (key, code, extra = {}) => {
    await chrome.send('Input.dispatchKeyEvent', { type: 'keyDown', key, code: key === ' ' ? 'Space' : key, windowsVirtualKeyCode: code, ...extra });
    await chrome.send('Input.dispatchKeyEvent', { type: 'keyUp', key, code: key === ' ' ? 'Space' : key, windowsVirtualKeyCode: code });
  };
  const enter = () => press('Enter', 13, { text: '\r' });
  const focus = (selector) => chrome.evaluate(`document.querySelector(${JSON.stringify(selector)}).focus()`);
  const titles = (list) => `JSON.stringify([...document.querySelectorAll('.nyx-list label')].map((l) => l.textContent)) === ${JSON.stringify(JSON.stringify(list))}`;
  const open = async (url) => {
    await chrome.send('Page.navigate', { url: server.base + url });
    await chrome.waitFor(`location.pathname + location.search === ${JSON.stringify(url)} && document.querySelector('h1') !== null`);
  };

  try {
    await open('/');
    await expect('JS-TODO-NAV-01', 'liste vide au premier affichage', `document.body.innerText.includes('Aucune tâche ici.')`);
    await focus('#titre');
    await enter();
    await expect('JS-TODO-NAV-02', 'titre vide refusé, erreur reliée au champ', `document.activeElement.getAttribute('aria-describedby') === 'titre-erreur' && !!document.getElementById('titre-erreur')`);
    await text('Lire <b>le sujet</b>');
    await enter();
    await expect('JS-TODO-NAV-03', 'ajout au clavier, HTML affiché comme du texte, focus gardé et champ vidé', `${titles(['Lire <b>le sujet</b>'])} && document.activeElement.id === 'titre' && document.activeElement.value === ''`);
    await text('Écrire le plan');
    await focus('form button');
    await enter();
    await expect('JS-TODO-NAV-04', 'ajout par le bouton : le focus revient au champ', `document.querySelectorAll('.nyx-list li').length === 2 && document.activeElement.id === 'titre'`);
    await chrome.evaluate(`document.querySelector('nav a[href="/?filtre=a-faire"]').click()`);
    await expect('JS-TODO-NAV-05', 'filtre dans l\'adresse, sans rechargement, focus sur le titre', `location.search === '?filtre=a-faire' && document.activeElement.localName === 'h1' && document.querySelector('nav [aria-current]').textContent === 'À faire'`);
    await focus('#tache-1');
    await press(' ', 32, { text: ' ' });
    await expect('JS-TODO-NAV-06', 'tâche cochée retirée de la vue filtrée, focus pas perdu', `${titles(['Écrire le plan'])} && document.activeElement.localName === 'h1' && document.querySelector('p[role=status]').textContent === '1 tâche à faire'`);
    await open('/taches/2');
    await expect('JS-TODO-NAV-07', 'adresse profonde rechargée, tâche relue du stockage', `document.getElementById('titre').value === 'Écrire le plan' && document.title === 'Modifier la tâche – Démo nyx'`);
    await focus('#titre');
    await text(' détaillé');
    await enter();
    await expect('JS-TODO-NAV-08', 'renommage, retour à la liste et notification', `location.pathname === '/' && ${titles(['Lire <b>le sujet</b>', 'Écrire le plan détaillé'])} && document.querySelector('.nyx-toast')?.textContent.includes('Tâche enregistrée.')`);
    await chrome.evaluate(`document.querySelector('a[href="/taches/1"]').click()`);
    await chrome.waitFor(`document.querySelector('.nyx-button--danger') !== null`);
    await focus('.nyx-button--danger');
    await enter();
    await expect('JS-TODO-NAV-09', 'confirmation : focus sur « Garder »', `document.querySelector('dialog').open && document.activeElement.textContent === 'Garder'`);
    // « close » arrive juste après la fermeture : attendre que l'application l'ait traité.
    await chrome.evaluate(`document.querySelector('dialog').addEventListener('close', () => { window.closeSeen = true; }); 0`);
    await press('Escape', 27);
    await expect('JS-TODO-NAV-10', 'Échap ferme et rend le focus', `window.closeSeen === true && !document.querySelector('dialog').open && document.activeElement.textContent === 'Supprimer'`);
    await enter();
    await expect('JS-TODO-NAV-11', 'la confirmation se rouvre', `document.querySelector('dialog').open`);
    await chrome.evaluate(`document.querySelector('dialog .nyx-button--danger').click()`);
    await expect('JS-TODO-NAV-12', 'suppression confirmée', `location.pathname === '/' && ${titles(['Écrire le plan détaillé'])}`);
    await chrome.evaluate('history.back()');
    await expect('JS-TODO-NAV-13', 'précédent vers une tâche supprimée : page « Tâche introuvable »', `document.querySelector('h1').textContent === 'Tâche introuvable'`);
    await open('/nulle-part');
    await expect('JS-TODO-NAV-14', 'adresse inconnue : page introuvable du routeur', `document.querySelector('h1').textContent === 'Page introuvable'`);
    await chrome.send('Emulation.setDeviceMetricsOverride', { width: 320, height: 700, deviceScaleFactor: 1, mobile: false });
    await open('/');
    await expect('JS-TODO-NAV-15', 'aucun débordement à 320 de large', 'document.documentElement.scrollWidth <= 320');
    report('JS-TODO-NAV-16', 'aucune erreur ni ressource absente', chrome.errors.length + server.missing.length === 0, [...chrome.errors, ...server.missing]);
  } finally {
    chrome.close();
    server.close();
  }
  console.log(failed === 0 ? 'Démonstration vérifiée.' : `${failed} échec(s).`);
  return failed === 0;
}
