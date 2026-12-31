/**
 * Parcours du jeu dans Chrome (REC-01 court, action C3 de la revue du Sprint 2) : trois joueurs,
 * trois navigateurs, clavier seul, de l'inscription à la fin de partie, puis à la revanche, au classement
 * et au rejeu.
 *
 *   node scripts/parcours-jeu.mjs [adresse]     (défaut : http://localhost:8080)
 *
 * À lancer depuis le dossier de la pile, sur une **base de test** : le script crée 3 comptes et
 * deux parties (la seconde est la revanche). Les pseudonymes ont 20 caractères larges : c'est ce qui avait caché l'anomalie #135.
 *
 * Une partie entière dure plusieurs minutes. Après quelques vrais tours, les personnages sont
 * donc avancés dans la base (`docker compose exec db`), près de l'arrivée ; les derniers coups
 * sont de nouveau joués à l'écran. Chrome : variable CHROME ; code de sortie 1 au premier écart.
 */
import { execFileSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { launchChrome } from './lib/navigateur.mjs';

const BASE = (process.argv[2] ?? 'http://localhost:8080').replace(/\/$/, '');
const REAL_MOVES = 3; // coups joués avant d'avancer les personnages
const LIMIT_MS = 120_000;
const WAIT_MS = 15_000;

const run = randomBytes(2).toString('hex');
const password = randomBytes(16).toString('hex');
const PLAYERS = ['W', 'M', 'Q'].map((letter, i) => ({ nickname: letter.repeat(16) + run, email: `parcours-${run}-${i}@exemple.test` }));
const KEYS = { Tab: 9, Enter: 13, Escape: 27, ArrowRight: 39, ArrowDown: 40 };

let failures = 0;
function check(condition, label, got = '') {
  if (!condition) failures += 1;
  console.log(condition ? `  OK    ${label}` : `  ÉCHEC ${label} ; obtenu : ${JSON.stringify(got)}`);
}

/** Requête sur la base de test, par le conteneur. */
const sql = (query) => execFileSync('docker', ['compose', 'exec', '-T', 'db', 'sh', '-c', 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -tA'], { input: query, encoding: 'utf8' }).trim();

/** Fenêtre d'un joueur : touches, tabulation, taille. */
async function openWindow() {
  const chrome = await launchChrome();
  const { send, evaluate, waitFor } = chrome;
  await send('Page.enable');
  // Sans cela, une fenêtre d'arrière-plan n'émet aucun événement de focus.
  await send('Emulation.setFocusEmulationEnabled', { enabled: true });
  const resize = (width) => send('Emulation.setDeviceMetricsOverride', { width, height: 900, deviceScaleFactor: 1, mobile: false });
  await resize(1280);
  const key = async (name) => {
    const event = { key: name, code: name, windowsVirtualKeyCode: KEYS[name] };
    await send('Input.dispatchKeyEvent', { ...event, type: 'keyDown', text: name === 'Enter' ? '\r' : undefined });
    await send('Input.dispatchKeyEvent', { ...event, type: 'keyUp' });
  };
  /** Tabule jusqu'à l'élément qui vérifie la condition (expression sur `a`, l'élément actif). */
  const tabTo = async (condition, max = 80) => {
    for (let i = 0; i < max; i += 1) {
      await key('Tab');
      if (await evaluate(`(() => { const a = document.activeElement; return Boolean(${condition}); })()`)) return true;
    }
    return false;
  };
  const press = async (condition) => {
    if (!(await tabTo(condition))) throw new Error(`Élément jamais atteint au clavier : ${condition}`);
    await key('Enter');
  };
  const until = async (expression, label) => {
    if (!(await waitFor(expression, WAIT_MS))) throw new Error(`Attendu en vain : ${label}`);
  };
  return { ...chrome, resize, key, tabTo, press, until };
}

/** À 320 (équivalent d'un zoom de 400 %), ni défilement horizontal de la page, ni texte coupé. */
async function fits(tab, screen) {
  await tab.resize(320);
  await tab.sleep(200);
  const found = await tab.evaluate(`(() => {
    const page = document.documentElement;
    const cut = [...document.querySelectorAll('main *')].filter((e) => e.clientWidth > 2 && e.scrollWidth > e.clientWidth + 1
      && [...e.childNodes].some((n) => n.nodeType === 3 && n.data.trim() !== '') && !e.closest('.ludo-board-wrap, .nyx-u-visually-hidden, .ludo-skip'));
    return { over: page.scrollWidth - page.clientWidth, cut: cut.map((e) => (e.className || e.tagName) + ' : ' + e.textContent.slice(0, 30)).slice(0, 4) };
  })()`);
  check(found.over <= 0 && found.cut.length === 0, `${screen} : rien ne déborde à 320`, found);
  await tab.resize(1280);
}

const button = (text) => `a.textContent.trim() === ${JSON.stringify(text)} && a.getAttribute('aria-disabled') !== 'true'`;
const over = 'document.querySelector("#titre-fin") !== null';
/** Ce qui change à chaque action jouée : consigne et journal. */
const progress = '(document.querySelector(".ludo-actions__text")?.textContent ?? "") + document.querySelectorAll(".ludo-log__item").length + (document.querySelector(".ludo-log__item:last-child")?.textContent ?? "")';

async function signUp(tab, { nickname, email }) {
  await tab.send('Page.navigate', { url: `${BASE}/inscription` });
  await tab.until('document.querySelector("form.ludo-form") !== null', 'formulaire d\'inscription');
  for (const [field, value] of [['email', email], ['nickname', nickname], ['password', password]]) {
    if (!(await tab.tabTo(`a.id.endsWith('-${field}')`))) throw new Error(`Champ ${field} jamais atteint au clavier`);
    await tab.send('Input.insertText', { text: value });
  }
  await tab.key('Enter');
  await tab.until('location.pathname === "/salon"', 'salon après l\'inscription');
}

/**
 * Joue si c'est au joueur de cette fenêtre ; renvoie le type d'action, ou null. Un coup se joue
 * sur le plateau (Entrée choisit le personnage, Entrée valide la case d'arrivée) ou par la liste.
 */
async function playOnce(tab, onBoard) {
  const sentence = await tab.evaluate('document.querySelector(".ludo-actions__text")?.textContent ?? ""');
  const moving = sentence.includes('choisissez un coup');
  if (!moving && !/lancez le dé|relancez/.test(sentence)) return null;
  const before = await tab.evaluate(progress);
  const target = onBoard ? 'a.dataset.cell' : 'a.closest(".ludo-moves")';
  if (!(await tab.tabTo(moving ? target : button('Lancer le dé'), 30))) return null;
  await tab.key('Enter');
  if (moving && onBoard) await tab.key('Enter');
  await tab.until(`${over} || (document.querySelector(".ludo-actions[aria-busy]") === null && ${progress} !== ${JSON.stringify(before)})`, 'réponse du serveur');
  return moving ? 'move' : 'roll';
}

/** Écrit l'état d'une partie et donne `seconds` à la décision en cours : 30 s ne suffisent pas à tout contrôler. */
function saveState(gameId, state, seconds = 120) {
  sql(`BEGIN; UPDATE game_states SET state = $j$${JSON.stringify(state)}$j$::jsonb WHERE game_id = ${gameId}; UPDATE games SET version = version + 1, turn_deadline = clock_timestamp() + interval '${seconds} seconds' WHERE id = ${gameId}; COMMIT;`);
}

/** Chaque joueur a un personnage arrivé et les autres à 1, 2 et 3 cases de l'arrivée. */
function moveNearFinish(gameId) {
  const state = JSON.parse(sql(`SELECT state FROM game_states WHERE game_id = ${gameId}`));
  const places = { horse: 56, knight: 55, mage: 54, thief: 53 };
  for (const piece of state.pieces) piece.progress = places[piece.character];
  Object.assign(state.turn, { state: 'action', dice: null, jump: false, consecutiveSixes: 0 });
  state.traps = [];
  saveState(gameId, state);
}

/** Un coup à choisir, deux tours automatiques déjà comptés ou un seul, et le temps voulu. */
function setUpTimer(gameId, autoTurns, seconds) {
  const state = JSON.parse(sql(`SELECT state FROM game_states WHERE game_id = ${gameId}`));
  state.players[state.turn.seat].autoTurns = autoTurns;
  state.traps = [];
  Object.assign(state.turn, { state: 'move', dice: { raw: 3, value: 3, forced: false }, decided: false });
  saveState(gameId, state, seconds);
}

/** Phase Action du joueur au trait : un Mage adverse voisin de son Chevalier, à 2 cases de son Mage, et sa main. */
function setUpAction(gameId, hand = null) {
  const state = JSON.parse(sql(`SELECT state FROM game_states WHERE game_id = ${gameId}`));
  const { seat } = state.turn;
  const other = seat % 3 + 1;
  // Progression du départ adverse sur le trajet du joueur : 13 cases par place.
  const gap = (other - seat + 4) % 4 * 13;
  const places = { [`${seat}-horse`]: 10, [`${seat}-knight`]: gap + 4, [`${seat}-mage`]: gap + 7, [`${other}-mage`]: 5 };
  for (const piece of state.pieces) piece.progress = places[`${piece.seat}-${piece.character}`] ?? -1;
  if (hand !== null) state.players[seat].hand = hand;
  Object.assign(state.turn, { state: 'action', dice: null, abilityUsed: false, cardPlayed: false });
  saveState(gameId, state);
  return `track-${((other - 1) * 13 + 5) % 52}`;
}

/** Appel de l'API avec la session de la fenêtre : prépare une partie que ce script ne contrôle pas à l'écran. */
const call = (method, path, body) => `(async () => {
  const { token } = JSON.parse(localStorage.getItem('ludo.session'));
  const response = await fetch(${JSON.stringify(path)}, { method: '${method}', headers: { Authorization: 'Bearer ' + token, 'Content-Type': 'application/json', 'Idempotency-Key': crypto.randomUUID() }, body: ${body === undefined ? 'undefined' : JSON.stringify(JSON.stringify(body))} });
  return { status: response.status, json: await response.json().catch(() => null) };
})()`;

/** Fait entrer le joueur qui manque dans la salle de revanche, la lance, joue quelques coups permis, puis deux joueurs abandonnent. */
async function playShortGame(tabs, newcomer, gameId) {
  const code = sql(`SELECT code FROM games WHERE id = ${gameId}`);
  await newcomer.evaluate(call('POST', '/api/games/join', { code }));
  for (const tab of tabs) await tab.evaluate(call('POST', `/api/games/${gameId}/ready`, { isReady: true }));
  const { status, json } = await tabs[0].evaluate(call('POST', `/api/games/${gameId}/start`));
  if (status !== 200) throw new Error(`Revanche non lancée : ${JSON.stringify(json)}`);
  const views = await Promise.all(tabs.map((tab) => tab.evaluate(call('GET', `/api/games/${gameId}/state`))));
  const seated = new Map(views.map(({ json: view }, i) => [view.me.seat, tabs[i]]));
  let view = json;
  for (let i = 0; i < 6; i += 1) {
    const action = view.turn.state === 'move' ? { type: 'move', character: view.turn.legalMoves[0].character } : { type: 'roll' };
    const answer = await seated.get(view.turn.seat).evaluate(call('POST', `/api/games/${gameId}/actions`, { ...action, expectedVersion: view.version }));
    if (answer.status !== 200) throw new Error(`Coup refusé : ${JSON.stringify(answer.json)}`);
    view = answer.json;
  }
  for (const tab of tabs.slice(1)) await tab.evaluate(call('POST', `/api/games/${gameId}/leave`));
}

/** Rejeu d'une partie modifiée par ce script (refusé), puis de la revanche, jouée sans toucher à la base. */
async function watchReplay(tabs, reporter, room) {
  const [host] = tabs;
  console.log('Rejeu (US-18)');
  // Ce script a déplacé les personnages dans la base : l'historique ne mène plus au résultat, et le rejeu le dit.
  await reporter.press('a.getAttribute("aria-label")?.startsWith("Revoir la partie du ")');
  await reporter.until('document.querySelector(".nyx-banner")?.textContent.includes("ne peut pas être rejouée")', 'historique incohérent refusé');
  check(await reporter.evaluate('document.querySelector(".ludo-replay") === null'), 'partie modifiée dans la base : refusée, jamais rejouée fausse');
  await fits(reporter, 'Rejeu refusé');
  // Chrome écrit tout refus dans la console : celui-ci est voulu, et lui seul est retiré.
  const refusal = reporter.errors.findIndex((message) => message.includes('409'));
  if (refusal >= 0) reporter.errors.splice(refusal, 1);
  // La revanche, elle, est jouée sans toucher à la base : quelques coups, puis deux abandons.
  const rematch = Number(room.split('/').pop());
  await playShortGame(tabs, reporter, rematch);
  const final = await tabs[0].evaluate(call('GET', `/api/games/${rematch}/replay?limit=200`));
  await host.until(over, 'fin de la revanche');
  await host.press('a.textContent.trim() === "Revoir la partie"');
  await host.until(`location.pathname === '${room}/rejeu' && document.querySelector('.ludo-replay') !== null`, 'rejeu ouvert');
  const total = Number(sql(`SELECT count(*) FROM moves WHERE game_id = ${rematch}`));
  const shown = () => host.evaluate('document.querySelector(".ludo-replay__text").textContent');
  check((await shown()).startsWith(`Coup 1 sur ${total} : La partie commence`), 'ouvert au premier coup', await shown());
  await host.press(button('Coup suivant'));
  await host.key('Enter');
  const third = await host.evaluate('({ text: document.querySelector(".ludo-replay__text").textContent, live: document.querySelector(".ludo-replay__live").textContent, focus: document.activeElement.textContent, current: document.querySelectorAll(".ludo-log__item[aria-current=true]").length })');
  check(third.text.startsWith('Coup 3 ') && third.live === third.text && third.focus === 'Coup suivant' && third.current === 1, 'coup suivant au clavier : texte, annonce et journal, focus gardé', third);
  await host.press(button('Coup précédent'));
  check((await shown()).startsWith('Coup 2 '), 'coup précédent', await shown());
  if (!(await host.tabTo('a.type === "range"'))) throw new Error('Curseur jamais atteint au clavier');
  await host.key('ArrowRight');
  const slid = await host.evaluate('document.activeElement.getAttribute("aria-valuetext")');
  check(slid.startsWith('Coup 3 ') && slid === await shown(), 'curseur aux flèches, position lue en toutes lettres', slid);
  await host.press(button('Lecture'));
  await host.until('/^Coup [5-9] /.test(document.querySelector(".ludo-replay__text").textContent)', 'lecture automatique');
  await host.key('Enter');
  const paused = await shown();
  await host.sleep(1500);
  check(paused === await shown() && await host.evaluate(`document.activeElement.textContent === 'Lecture'`), 'pause au clavier : plus rien ne bouge', [paused, await shown()]);
  await host.press(button('Fin'));
  const board = await host.evaluate('({ text: document.querySelector(".ludo-replay__text").textContent, pieces: document.querySelectorAll(".ludo-board__grid .ludo-piece").length, left: (document.querySelector(".ludo-seats").textContent.match(/A abandonné/g) ?? []).length })');
  check(board.text === `Coup ${total} sur ${total} : Partie terminée : il ne reste qu'un joueur.` && board.pieces === 4 && board.left === 2, 'fin : un joueur sur le plateau, deux départs', board);
  const stored = sql(`SELECT string_agg(seat || ':' || pieces_arrived || ':' || final_progress, ',' ORDER BY seat) FROM game_players WHERE game_id = ${rematch} AND status = 'active'`);
  const pieces = final.json.steps.at(-1).board.pieces;
  const rebuilt = `${pieces[0].seat}:${pieces.filter(({ progress }) => progress === 57).length}:${pieces.reduce((sum, { progress }) => sum + Math.max(0, progress), 0)}`;
  check(stored === rebuilt, 'état final rejoué = état final enregistré (R07)', [stored, rebuilt]);
  await fits(host, 'Rejeu');
}

const started = Date.now();
const tabs = await Promise.all(PLAYERS.map(openWindow));
try {
  console.log('Inscription et salon');
  await Promise.all(tabs.map((tab, i) => signUp(tab, PLAYERS[i])));
  check(true, '3 inscriptions au clavier');
  const [host, ...guests] = tabs;
  await host.press(button('Créer la partie'));
  await host.until('location.pathname.startsWith("/salle/")', 'salle d\'attente');
  const path = await host.evaluate('location.pathname');
  const gameId = Number(path.split('/').pop());
  if (!Number.isInteger(gameId)) throw new Error(`Adresse de salle inattendue : ${path}`);

  const join = `a.getAttribute('aria-label') === 'Rejoindre la partie de ${PLAYERS[0].nickname}'`;
  await guests[0].until(`[...document.querySelectorAll('button')].some((a) => ${join})`, 'partie listée dans le salon');
  await fits(guests[0], 'Salon');
  await Promise.all(guests.map(async (tab) => {
    await tab.until(`[...document.querySelectorAll('button')].some((a) => ${join})`, 'partie listée dans le salon');
    await tab.press(join);
    await tab.until(`location.pathname === "${path}"`, 'salle rejointe');
  }));

  console.log('Salle d\'attente');
  await Promise.all(tabs.map(async (tab) => {
    await tab.until('document.querySelectorAll(".ludo-roster__item:not(.ludo-roster__item--free)").length === 3', '3 joueurs dans la salle');
    await tab.press(button('Je suis prêt'));
  }));
  await host.until(`[...document.querySelectorAll('button')].some((a) => ${button('Lancer la partie')})`, 'bouton « Lancer la partie »');
  await fits(host, 'Salle d\'attente');

  console.log('Discussion (US-15, US-16)');
  const lastText = '([...document.querySelectorAll(".ludo-chat__text")].at(-1)?.textContent ?? "")';
  const say = async (tab, text) => {
    if (!(await tab.tabTo('a.id === "discussion-message"'))) throw new Error('Champ de la discussion jamais atteint au clavier');
    if (text !== '') await tab.send('Input.insertText', { text });
    await tab.key('Enter');
  };
  await say(host, '');
  await host.sleep(100);
  const empty = await host.evaluate('({ alert: document.querySelector("#discussion-erreur")?.textContent, focus: document.activeElement.id })');
  check(empty.alert?.includes('Écrivez un message') && empty.focus === 'discussion-message', 'message vide refusé, focus gardé dans le champ', empty);
  // Risque R09 : exécuté, ce texte changerait le titre de la page.
  const attack = '<img src=x onerror="document.title=\'XSS\'">';
  await say(host, attack);
  await Promise.all(tabs.map((tab) => tab.until(`${lastText} === ${JSON.stringify(attack)}`, 'message chez les 3 joueurs')));
  await host.sleep(200);
  const titles = await Promise.all(tabs.map((tab) => tab.evaluate('document.title + document.querySelectorAll(".ludo-chat img").length')));
  check(titles.every((title) => !title.includes('XSS') && title.endsWith('0')), 'HTML affiché comme du texte chez les 3 joueurs, rien d\'exécuté', titles);
  const [reporter, writer] = guests;
  await reporter.press(`a.getAttribute('aria-label') === 'Signaler le message de ${PLAYERS[0].nickname}'`);
  await reporter.sleep(100);
  const asking = await reporter.evaluate('({ focus: document.activeElement.value, quote: document.querySelector("dialog[open] blockquote")?.textContent ?? "" })');
  check(asking.focus === 'insult' && asking.quote.includes(attack), 'fenêtre de signalement, focus sur le premier motif', asking);
  await fits(reporter, 'Signalement');
  await reporter.key('ArrowDown');
  await reporter.press(`a.closest('dialog') && ${button('Signaler')}`);
  await reporter.until('document.activeElement.textContent === "Signalé"', 'message marqué « Signalé », avec le focus');
  check(sql(`SELECT string_agg(r.reason, ',') FROM message_reports r JOIN messages m ON m.id = r.message_id WHERE m.game_id = ${gameId}`) === 'harassment', 'signalement enregistré au clavier');

  await host.press(button('Lancer la partie'));
  await Promise.all(tabs.map((tab) => tab.until('document.querySelector(".ludo-board") !== null', 'plateau')));
  check(true, 'plateau affiché chez les 3 joueurs');
  await writer.press('a.id === "discussion-bouton"');
  await say(writer, 'Bonne partie');
  await host.until('document.querySelector("#discussion-bouton").textContent.includes("1 message non lu") && document.querySelector(".ludo-room__news").textContent.includes("nouveau message")', 'message non lu, annoncé');
  await host.press('a.id === "discussion-bouton"');
  await host.sleep(100);
  const opened = await host.evaluate(`({ text: ${lastText}, unread: document.querySelector("#discussion-bouton").textContent, end: (() => { const list = document.querySelector(".ludo-chat__scroll"); return list.scrollTop + list.clientHeight >= list.scrollHeight - 1; })() })`);
  check(opened.text === 'Bonne partie' && opened.unread === 'Discussion' && opened.end, 'en partie : panneau replié avec les non-lus ; l\'ouvrir montre le dernier message', opened);

  console.log('Passifs (US-24)');
  const shown = 'document.querySelector(".ludo-passives").textContent';
  if (!(await host.tabTo('a.dataset.cell'))) throw new Error('Plateau jamais atteint au clavier');
  await host.evaluate('document.querySelector("[data-cell=base-1-horse]").focus()');
  await host.key('ArrowRight');
  await host.sleep(100);
  const focused = await host.evaluate(`({ text: ${shown}, cell: document.activeElement.dataset.cell, described: document.getElementById(document.activeElement.getAttribute('aria-describedby'))?.textContent })`);
  check(focused.cell === 'base-1-knight' && focused.text.includes('Chevalier rouge (R). Armure Lourde') && focused.described?.startsWith('Armure Lourde'), 'focus : nom et passif du Chevalier', focused);
  await host.evaluate('document.querySelector("[data-cell=base-2-mage]").scrollIntoView({ block: "center" })');
  const point = await host.evaluate('(() => { const r = document.querySelector("[data-cell=base-2-mage]").getBoundingClientRect(); return { x: r.x + r.width / 2, y: r.y + r.height / 2 }; })()');
  await host.send('Input.dispatchMouseEvent', { type: 'mouseMoved', ...point });
  await host.sleep(100);
  const hovered = await host.evaluate(shown);
  check(hovered.includes('Mage vert (V). Protection Arcanique'), 'survol : nom et passif du Mage', hovered);
  await host.send('Input.dispatchMouseEvent', { type: 'mouseMoved', x: 1, y: 1 });

  console.log('Capacités (US-09)');
  const cell = setUpAction(gameId);
  await Promise.all(tabs.map((tab) => tab.until(`document.querySelector('[data-cell="${cell}"] .ludo-piece') !== null`, 'personnages placés')));
  const turns = await Promise.all(tabs.map((tab) => tab.evaluate('/lancez le dé/.test(document.querySelector(".ludo-actions__text").textContent)')));
  const player = tabs[turns.indexOf(true)];
  const picker = () => player.evaluate(`({
    focus: document.activeElement.value || document.activeElement.textContent,
    checked: [...document.querySelectorAll('.ludo-targets input:checked')].map((input) => input.value),
    submit: document.querySelector('.ludo-targets__submit')?.textContent ?? null,
    blocked: document.querySelector('.ludo-targets__submit')?.getAttribute('aria-disabled') ?? null,
    cell: document.querySelector('[data-cell="${cell}"]').getAttribute('aria-label'),
  })`);
  await player.press(button('Capacité…'));
  await player.key('ArrowDown');
  await player.key('ArrowDown');
  await player.sleep(100);
  const swapping = await picker();
  check(swapping.focus === 'mage' && swapping.submit === 'Choisissez une cible' && swapping.blocked === 'true' && swapping.cell.includes('Cible possible'), 'Mage : deux cibles, aucune choisie d\'office', swapping);
  await player.evaluate(`document.querySelector('[data-cell="${cell}"]').focus()`);
  await player.key('Enter');
  await player.sleep(100);
  const aimed = await picker();
  check(aimed.checked.length === 2 && aimed.submit.startsWith('Jouer Échange Téléporté avec le Mage') && aimed.cell.includes('Cible choisie'), 'cible choisie sur le plateau, liste à jour', aimed);
  await fits(player, 'Choix de la cible');
  await player.key('Escape');
  await player.sleep(100);
  const cancelled = await picker();
  check(cancelled.focus === 'Capacité…' && cancelled.submit === null, 'Échap annule et rend le focus au bouton', cancelled);
  await player.key('Enter');
  await player.key('ArrowDown');
  await player.press('a.classList.contains("ludo-targets__submit") && a.textContent.startsWith("Jouer Coup de Bouclier sur le Mage")');
  await Promise.all(tabs.map((tab) => tab.until('[...document.querySelectorAll(".ludo-log__item")].some((line) => line.textContent.startsWith("Coup de Bouclier"))', 'capacité dans les 3 journaux')));
  const after = await player.evaluate(`({
    focus: document.activeElement.className, open: document.querySelector('.ludo-targets') !== null,
    button: document.querySelector('[aria-describedby=raison-capacite]')?.getAttribute('aria-disabled'), reason: document.querySelector('#raison-capacite')?.textContent,
  })`);
  check(after.focus === 'ludo-actions__text' && !after.open && after.button === 'true' && after.reason?.includes('une seule par tour'), 'capacité jouée au clavier, une seule par tour', after);

  console.log('Cartes (US-09)');
  setUpAction(gameId, ['ECLIPSE', 'PIT_TRAP', 'STRIKE']);
  await player.until('[...document.querySelectorAll(".ludo-card__name")].map((name) => name.textContent).join() === "Éclipse,Fosse Piégée,Frappe"', 'main de 3 cartes');
  const hand = () => player.evaluate(`({
    focus: document.activeElement.dataset.card ?? document.activeElement.id ?? '', section: document.activeElement.className,
    blocked: [...document.querySelectorAll('[data-card]')].map((card) => card.getAttribute('aria-disabled') === 'true'),
    reasons: [...document.querySelectorAll('.ludo-hand [id^=raison-carte]')].map((reason) => reason.textContent),
    submit: document.querySelector('.ludo-targets__submit')?.textContent ?? null,
  })`);
  await player.press(button('Jouer une carte'));
  await player.sleep(100);
  const reached = await hand();
  check(reached.focus === '1' && reached.blocked.join() === 'true,false,false' && reached.reasons[0].includes('Tour Nocturne'), 'le bouton mène à la première carte jouable ; Éclipse dit pourquoi elle attend', reached);
  await player.key('Enter');
  await player.sleep(100);
  const picking = await hand();
  check(picking.focus === 'choix-case' && picking.submit === 'Faites votre choix', 'Fosse Piégée : liste des cases', picking);
  await fits(player, 'Choix de la case');
  await player.key('ArrowDown');
  await player.sleep(100);
  const picked = await player.evaluate('({ square: document.querySelector("#choix-case").value, chosen: document.querySelector(".ludo-board [aria-selected=true]")?.dataset.cell ?? null })');
  check(picked.square !== '' && picked.chosen === `track-${picked.square}`, 'case choisie dans la liste, montrée sur le plateau', picked);
  await player.key('Escape');
  await player.sleep(100);
  const closed = await hand();
  check(closed.focus === '1' && closed.submit === null, 'Échap annule et rend le focus à la carte', closed);
  await player.key('Enter');
  await player.key('ArrowDown');
  await player.press('a.classList.contains("ludo-targets__submit") && a.textContent.startsWith("Jouer Fosse Piégée, case")');
  await Promise.all(tabs.map((tab) => tab.until('document.querySelectorAll(".ludo-trap").length === 1', 'piège visible chez les 3 joueurs')));
  await player.until('document.querySelectorAll("[data-card]").length === 2', 'carte défaussée');
  const posed = await hand();
  check(posed.section === 'ludo-actions__text' && posed.blocked.every(Boolean) && posed.reasons.every((reason) => reason.includes('Une seule carte par tour')), 'une seule carte par tour : les autres disent pourquoi', posed);
  const witnesses = await Promise.all(tabs.filter((tab) => tab !== player).map((tab) => tab.evaluate('({ buttons: document.querySelectorAll("[data-card]").length, said: document.querySelector(".ludo-log").textContent.includes("joue Fosse Piégée, case") })')));
  check(witnesses.every(({ buttons, said }) => buttons === 0 && said), 'les autres voient la carte jouée, sans pouvoir jouer', witnesses);

  console.log('Minuteur et joueur absent (US-13)');
  const others = tabs.filter((tab) => tab !== player);
  const text = (selector) => `(document.querySelector("${selector}")?.textContent ?? "")`;
  setUpTimer(gameId, 2, 120);
  await player.until(`${text('.ludo-actions__warning')}.includes("sinon vous serez exclu")`, 'avertissement avant l\'exclusion');
  await Promise.all(others.map((tab) => tab.until('document.querySelector(".ludo-seats").textContent.includes("Absent (2 tours automatiques)")', 'absence visible des autres')));
  await fits(player, 'Avertissement');
  setUpTimer(gameId, 1, 13);
  const clock = `({ left: parseInt(${text('.nyx-countdown__value')}, 10), label: document.querySelector(".nyx-countdown")?.getAttribute("aria-label") })`;
  await Promise.all(tabs.map((tab) => tab.until(`parseInt(${text('.nyx-countdown__value')}, 10) <= 13`, 'compte à rebours')));
  const clocks = await Promise.all(tabs.map((tab) => tab.evaluate(clock)));
  const seconds = clocks.map(({ left }) => left);
  check(Math.max(...seconds) - Math.min(...seconds) <= 1, 'même temps restant chez les 3 joueurs, à une seconde près', clocks);
  check(clocks.filter(({ label }) => label === 'Temps restant pour jouer').length === 1 && clocks.filter(({ label }) => label.startsWith('Temps restant pour ')).length === 3, 'le compte à rebours dit à qui est le temps', clocks);
  const spoken = (tab) => tab.evaluate(`${text('.ludo-room__live')} + " / " + ${text('.ludo-room__urgent')}`);
  await player.until(`${text('.ludo-room__live')} === "Il vous reste 10 secondes."`, 'annonce à 10 secondes');
  const quietAtTen = await Promise.all(others.map(spoken));
  await player.until(`${text('.ludo-room__urgent')} === "Plus que 5 secondes."`, 'annonce à 5 secondes');
  const quietAtFive = await Promise.all(others.map(spoken));
  check([...quietAtTen, ...quietAtFive].every((said) => !said.includes('secondes')), 'annonces à 10 s puis 5 s, pour le seul joueur concerné', [quietAtTen, quietAtFive]);
  await Promise.all(tabs.map((tab) => tab.until('[...document.querySelectorAll(".ludo-log__item")].some((line) => line.textContent.includes("(automatique)")) && document.querySelector(".ludo-seats").textContent.includes("Absent (2 tours automatiques)")', 'coup automatique dans les 3 journaux, joueur marqué absent')));
  check(await player.evaluate(`${text('.ludo-room__urgent')} === ""`), 'à l\'échéance, coup automatique chez les 3 joueurs, sans action de personne');

  console.log('Abandon (US-14)');
  // Pas l'hôte : sa place sert de repère plus bas.
  const leaver = guests.find((tab) => tab !== player);
  const focus = () => leaver.evaluate('({ text: document.activeElement.textContent.trim(), open: document.querySelector("dialog[open]") !== null, inside: document.activeElement.closest("dialog") !== null })');
  await leaver.press(button('Abandonner'));
  await leaver.sleep(100);
  const asked = await focus();
  check(asked.open && asked.text === 'Continuer la partie', 'confirmation, focus sur « Continuer la partie »', asked);
  await fits(leaver, 'Confirmation d\'abandon');
  const trapped = [];
  for (let i = 0; i < 4; i += 1) {
    await leaver.key('Tab');
    trapped.push(await leaver.evaluate('document.activeElement === document.body || document.activeElement.closest("dialog") !== null'));
  }
  check(trapped.every(Boolean), 'le focus ne va pas derrière la fenêtre', trapped);
  await leaver.key('Escape');
  await leaver.sleep(100);
  const back = await focus();
  check(!back.open && back.text === 'Abandonner', 'Échap annule et rend le focus au bouton', back);
  await leaver.key('Enter');
  await leaver.press(`a.closest('dialog') && ${button('Abandonner')}`);
  await leaver.until('location.pathname === "/salon" && document.body.textContent.includes("Vous avez abandonné la partie.")', 'retour au salon');
  const stayers = tabs.filter((tab) => tab !== leaver);
  await Promise.all(stayers.map((tab) => tab.until('document.querySelector(".ludo-log").textContent.includes("abandonne.") && document.querySelector(".ludo-seats").textContent.includes("A abandonné")', 'abandon annoncé aux autres')));
  await leaver.send('Page.navigate', { url: BASE + path });
  await leaver.until('document.querySelector(".ludo-actions")?.textContent.includes("Vous avez abandonné cette partie")', 'partie regardée après l\'abandon');
  const watching = await leaver.evaluate('({ hand: document.querySelector("#titre-main") !== null, abandon: [...document.querySelectorAll("button")].some((a) => a.textContent.trim() === "Abandonner"), nav: document.querySelector(".ludo-nav") !== null })');
  check(!watching.hand && !watching.abandon && watching.nav, 'le joueur parti regarde, sans main ni bouton de jeu', watching);

  console.log('Partie');
  const deadline = Date.now() + LIMIT_MS;
  const isOver = async () => (await Promise.all(tabs.map((tab) => tab.evaluate(over)))).some(Boolean);
  let moves = 0;
  let near = false;
  while (!(await isOver())) {
    if (Date.now() > deadline) throw new Error('Partie non terminée dans le temps prévu');
    const played = [];
    for (const tab of tabs) {
      const type = await playOnce(tab, moves % 2 === 0);
      if (type === 'move') moves += 1;
      played.push(type);
    }
    // Au départ, seul un 6 permet un coup : au bout de 12 s, on n'attend plus.
    if (!near && (moves >= REAL_MOVES || Date.now() > deadline - LIMIT_MS + 12_000)) {
      await fits(host, 'Partie');
      moveNearFinish(gameId);
      // Jouer avant d'avoir reçu ce nouvel état serait refusé (409), à juste titre.
      await Promise.all(tabs.map((tab) => tab.until('document.querySelector("[data-cell=home-1-5]").getAttribute("aria-label").includes("Chevalier")', 'personnages près de l\'arrivée')));
      near = true;
    }
    if (played.every((type) => type === null)) await host.sleep(200);
  }
  await Promise.all(tabs.map((tab) => tab.until(over, 'fin de partie')));
  const ends = await Promise.all(tabs.map((tab) => tab.evaluate('document.querySelector("#titre-fin").textContent')));
  check(ends.filter((title) => title === 'Vous avez gagné !').length === 1, 'fin chez les 3 joueurs, un seul gagnant', ends);
  await fits(host, 'Fin de partie');

  console.log('Fin de partie et revanche (US-17)');
  const ending = await Promise.all(tabs.map((tab) => tab.evaluate(`(() => {
    const rows = [...document.querySelectorAll('.ludo-ranking tbody tr')];
    const cells = rows.map((row) => [...row.querySelectorAll('td')].map((cell) => cell.textContent));
    return { ranks: cells.map(([rank]) => rank).join(), stats: cells.every((line) => line.length === 6 && line.slice(2).every((value) => /^\\d+$/.test(value))),
      mine: rows.filter((row) => row.getAttribute('aria-current') === 'true' && row.textContent.includes('(vous)')).length, left: document.querySelector('.ludo-ranking').textContent.includes('A abandonné') };
  })()`)));
  check(ending.every(({ ranks, stats, mine, left }) => ranks === '1,2,3' && stats && mine === 1 && left), 'classement final sans égalité, statistiques, ma ligne marquée, chez les 3 joueurs', ending);
  await host.press(button('Revanche'));
  await host.until(`location.pathname.startsWith('/salle/') && location.pathname !== '${path}' && document.querySelector('.ludo-roster') !== null`, 'nouvelle salle');
  const room = await host.evaluate('location.pathname');
  await Promise.all(guests.map((tab) => tab.until(`[...document.querySelectorAll('button')].some((a) => ${button(`Accepter (${PLAYERS[0].nickname})`)})`, 'revanche proposée aux autres')));
  const told = await Promise.all(guests.map((tab) => tab.evaluate(`[...document.querySelectorAll('.nyx-toast')].filter((toast) => toast.textContent.includes('propose une revanche')).length`)));
  check(told.every((count) => count === 1), 'proposition reçue sans recharger, annoncée une seule fois', told);
  await fits(writer, 'Revanche proposée');
  await writer.press(button(`Accepter (${PLAYERS[0].nickname})`));
  await writer.until(`location.pathname === '${room}'`, 'salle de la revanche');
  await host.until('document.querySelectorAll(".ludo-roster__item:not(.ludo-roster__item--free)").length === 2', 'le joueur qui accepte arrive dans la salle');
  check(await host.evaluate('document.querySelector("h1").textContent !== "Partie terminée"'), 'nouvelle salle, avec l\'hôte et le joueur qui a accepté');
  await reporter.send('Page.navigate', { url: `${BASE}/salon` });
  await reporter.until('document.querySelector("#titre-invitations") !== null', 'invitation visible dans le salon');
  await fits(reporter, 'Invitation dans le salon');
  await reporter.press(button('Refuser'));
  await reporter.until('document.querySelector("#titre-invitations") === null && document.activeElement.tagName === "H1"', 'invitation refusée, focus sur le titre');
  check(sql(`SELECT string_agg(status, ',' ORDER BY status) FROM invitations WHERE game_id = ${Number(room.split('/').pop())}`) === 'accepted,declined', 'une invitation acceptée, une refusée');

  console.log('Classement et historique (US-23)');
  await reporter.press('a.getAttribute("href") === "/classement"');
  await reporter.until('document.querySelector(".ludo-ranking tbody tr") !== null', 'classement général');
  await reporter.press(button('Taux de victoire'));
  await reporter.until('location.search === "?tri=winRate" && document.querySelector("th[aria-sort=descending]")?.textContent === "Taux de victoire"', 'tri par le serveur');
  const sorted = await reporter.evaluate('({ focus: document.activeElement.textContent, heads: document.querySelectorAll("th[scope=col]").length, place: document.querySelector(".ludo-leaderboard > p").textContent })');
  check(sorted.focus === 'Taux de victoire' && sorted.heads === 5 && /^Vous êtes \d+e?r? sur \d+ joueurs classés\.$/.test(sorted.place), 'tri au clavier, focus gardé sur l\'en-tête, ma place écrite', sorted);
  await fits(reporter, 'Classement');
  await reporter.press('a.getAttribute("href") === "/profil"');
  await reporter.until('document.querySelector(".ludo-history__game") !== null', 'historique');
  check(await reporter.evaluate('document.querySelectorAll(".ludo-history__game").length === 1'), 'la partie est dans l\'historique du joueur qui a abandonné');
  await fits(reporter, 'Profil');

  await watchReplay(tabs, reporter, room);
  const errors = tabs.flatMap((tab) => tab.errors);
  check(errors.length === 0, 'aucune erreur dans les consoles', errors.slice(0, 4));
  console.log(`${moves} coup(s) joué(s) à l'écran, dont ${Math.ceil(moves / 2)} sur le plateau, ${Math.round((Date.now() - started) / 1000)} s.`);
} catch (error) {
  check(false, error.message, await Promise.all(tabs.map((tab) => tab.evaluate('location.pathname + " | " + (document.querySelector(".nyx-banner")?.textContent ?? "")'))));
} finally {
  tabs.forEach((tab) => tab.close());
}
process.exit(failures === 0 ? 0 : 1);
