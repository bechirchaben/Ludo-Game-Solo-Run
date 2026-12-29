// Outils communs aux scripts qui ouvrent des pages dans Chrome (S1-16, #37) :
// pages-de-test.mjs (pages de test des frameworks) et maquettes-haute-fidelite.mjs.
//
// - serveRepository : sert le dépôt en HTTP local avec la politique de sécurité de nginx
//   (aucun style ni script en ligne), et note toute ressource absente ;
// - launchChrome : lance Chrome sans interface et le pilote par le protocole DevTools
//   (WebSocket, commandes JSON), sans aucune bibliothèque.
import http from 'node:http';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { spawn } from 'node:child_process';

const TYPES = {
  '.html': 'text/html; charset=utf-8', '.js': 'text/javascript; charset=utf-8', '.mjs': 'text/javascript; charset=utf-8',
  '.css': 'text/css; charset=utf-8', '.svg': 'image/svg+xml', '.json': 'application/json', '.png': 'image/png',
};

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/**
 * Sans app, le dépôt entier est servi. Avec app ('apps/todo-demo'), cette application est à la
 * racine, comme avec nginx : seul nyx-js s'y ajoute, et une adresse sans extension donne index.html.
 * @returns {Promise<{ base: string, missing: string[], close: () => void }>}
 */
export async function serveRepository(root, { app = null, port = 0 } = {}) {
  const csp = fs.readFileSync(path.join(root, 'docker/nginx/default.conf'), 'utf8').match(/Content-Security-Policy "([^"]+)"/)[1];
  const missing = [];
  const server = http.createServer((req, res) => {
    const asked = decodeURIComponent(new URL(req.url, 'http://x').pathname);
    const shared = app === null || asked.startsWith('/frameworks/nyx-js/src/');
    const base = shared ? root : path.join(root, app);
    const file = path.join(base, !shared && path.extname(asked) === '' ? 'index.html' : asked);
    if (!file.startsWith(base + path.sep) || !fs.existsSync(file) || !fs.statSync(file).isFile()) {
      if (!req.url.endsWith('favicon.ico')) missing.push(req.url);
      res.writeHead(404);
      res.end();
      return;
    }
    res.writeHead(200, { 'Content-Type': TYPES[path.extname(file)] ?? 'application/octet-stream', 'Content-Security-Policy': csp });
    // Fichier illisible (droits) : erreur 500 notée, au lieu d'un arrêt brutal du script.
    fs.createReadStream(file).on('error', (error) => {
      missing.push(`${req.url} (${error.code})`);
      res.destroy();
    }).pipe(res);
  });
  await new Promise((resolve, reject) => {
    server.on('error', reject);
    server.listen(port, '127.0.0.1', resolve);
  });

  return { base: `http://127.0.0.1:${server.address().port}`, missing, close: () => server.close() };
}

/** Chemin de Chrome : variable CHROME, sinon l'emplacement usuel du système. */
export function chromePath() {
  const usual = {
    win32: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
    darwin: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  }[process.platform] ?? 'google-chrome';

  return process.env.CHROME ?? usual;
}

/**
 * Lance Chrome et renvoie de quoi le piloter. errors reçoit les exceptions de la page, les
 * erreurs de la console et du journal (CSP, 404), sauf le favicon.
 */
export async function launchChrome() {
  const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'nyx-chrome-'));
  const args = ['--headless=new', '--disable-gpu', '--hide-scrollbars', '--no-first-run', '--remote-debugging-port=0', `--user-data-dir=${profile}`];
  // Dans un conteneur ou sur un exécuteur de CI sous Linux, le bac à sable demande des droits absents.
  if (process.env.CI) args.push('--no-sandbox');
  const browser = spawn(chromePath(), [...args, 'about:blank'], { stdio: 'ignore' });

  let port;
  for (let i = 0; i < 150 && !port; i++) {
    await sleep(100);
    try {
      port = fs.readFileSync(path.join(profile, 'DevToolsActivePort'), 'utf8').split('\n')[0];
    } catch {
      // Chrome démarre encore.
    }
  }
  if (!port) {
    browser.kill();
    throw new Error(`Chrome introuvable ou muet (${chromePath()}) : définir la variable CHROME.`);
  }

  const target = (await (await fetch(`http://127.0.0.1:${port}/json/list`)).json()).find((t) => t.type === 'page');
  const ws = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((resolve) => ws.addEventListener('open', resolve));

  let nextId = 0;
  const pending = new Map();
  const errors = [];
  ws.addEventListener('message', (event) => {
    const m = JSON.parse(event.data);
    if (pending.has(m.id)) {
      pending.get(m.id)(m);
      pending.delete(m.id);
      return;
    }
    if (m.method === 'Runtime.exceptionThrown') errors.push(m.params.exceptionDetails.exception?.description ?? m.params.exceptionDetails.text);
    if (m.method === 'Log.entryAdded' && m.params.entry.level === 'error' && !m.params.entry.url?.endsWith('favicon.ico')) errors.push(m.params.entry.text);
    if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') errors.push(m.params.args.map((a) => a.value ?? a.description).join(' '));
  });

  const send = (method, params = {}) => new Promise((resolve) => {
    const id = ++nextId;
    pending.set(id, resolve);
    ws.send(JSON.stringify({ id, method, params }));
  });
  const evaluate = async (expression) => (await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true })).result?.result?.value;
  /** Attend qu'une expression de la page devienne vraie (100 ms entre deux essais). */
  const waitFor = async (expression, timeoutMs = 10000) => {
    for (let waited = 0; waited < timeoutMs; waited += 100) {
      const value = await evaluate(expression);
      if (value) return value;
      await sleep(100);
    }
    return null;
  };

  await send('Runtime.enable');
  await send('Log.enable');

  return {
    send, evaluate, waitFor, errors, sleep,
    close: () => {
      ws.close();
      browser.kill();
    },
  };
}
