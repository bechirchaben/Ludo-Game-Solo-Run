/**
 * Maquettes haute fidélité (S1-15) : construit l'écran demandé par l'adresse
 * (?ecran=E1 … E7, &cycle=nuit pour la partie de nuit), avec les données des maquettes
 * basse fidélité (scripts/maquettes-basse-fidelite.mjs). Tout le texte passe par des nœuds
 * texte : aucun innerHTML. Prototype visuel, pas le code de l'application (S2-11).
 */
const SPRITE = '../../../../apps/ludo/web/assets/icons/icons.svg';
const SVG = 'http://www.w3.org/2000/svg';

// ---------------------------------------------------------------- Outils DOM
function h(tag, props = {}, ...children) {
  const el = document.createElement(tag);
  for (const [key, value] of Object.entries(props)) {
    if (value === false || value == null) continue;
    if (key === 'class') el.className = value;
    else if (key === 'style') for (const [name, v] of Object.entries(value)) el.style.setProperty(name, v);
    else el.setAttribute(key, value === true ? '' : value);
  }
  append(el, children);
  return el;
}
function append(el, children) {
  for (const child of children.flat(Infinity)) {
    if (child == null || child === false) continue;
    el.append(typeof child === 'string' || typeof child === 'number' ? document.createTextNode(String(child)) : child);
  }
  return el;
}
function icon(name, cls = '') {
  const svg = document.createElementNS(SVG, 'svg');
  svg.setAttribute('class', `ludo-icon ${cls}`.trim());
  svg.setAttribute('aria-hidden', 'true');
  const use = document.createElementNS(SVG, 'use');
  use.setAttribute('href', `${SPRITE}#${name}`);
  svg.append(use);
  return svg;
}
const button = (label, { kind = '', ico = null, cls = '', attrs = {} } = {}) =>
  h('button', { type: 'button', class: `nyx-button ${kind.split(' ').filter(Boolean).map((k) => `nyx-button--${k}`).join(' ')} ${cls}`.trim(), ...attrs }, ico && icon(ico), label);
const iconButton = (ico, label, kind = '') => h('button', { type: 'button', class: `nyx-button nyx-button--icon ${kind ? `nyx-button--${kind}` : ''}`, 'aria-label': label }, icon(ico));
const badge = (text, tone = '', ico = null) => h('span', { class: `nyx-badge ${tone ? `nyx-badge--${tone}` : ''}` }, ico && icon(ico, 'ludo-icon--sm'), text);
const avatar = (name, cls = '') => h('span', { class: `nyx-avatar ${cls}`, 'aria-hidden': 'true' }, name[0]);
const tile = (cls, ...children) => h('section', { class: `nyx-tile ${cls}` }, ...children);
const field = (label, value, { help, error, counter, select, inline, focus, placeholder, invalid } = {}) =>
  h('div', { class: 'nyx-field' },
    h('span', { class: 'nyx-field__label' }, label, counter && h('span', { class: 'nyx-field__counter' }, counter)),
    h('div', { class: inline ? 'nyx-field__inline' : '' },
      h('span', { class: `nyx-field__input ${focus ? 'hf-focus' : ''}`, 'aria-invalid': invalid ? 'true' : null },
        h('span', { class: placeholder ? 'nyx-field__placeholder' : '' }, value), select && icon('chevron-down')),
      inline),
    help && h('span', { class: 'nyx-field__help' }, help),
    error && h('span', { class: 'nyx-field__error' }, icon('circle-alert', 'ludo-icon--sm'), error));
const banner = (text, tone, ico, extra = null) => h('div', { class: `nyx-banner nyx-banner--${tone}`, role: tone === 'danger' ? 'alert' : 'status' }, icon(ico), h('span', {}, text), extra);
const toast = (text) => h('div', { class: 'hf-toasts' }, h('div', { class: 'nyx-toast', role: 'status' }, h('span', {}, text), iconButton('x', 'Fermer la notification', 'ghost')));
const preview = (caption, content) => h('figure', { class: 'hf-figure' }, h('figcaption', { class: 'hf-figure__caption' }, caption), content);

// ---------------------------------------------------------------- Sièges, pions, personnages
const SEATS = { R: ['rouge', 'Rouge'], V: ['vert', 'Vert'], J: ['jaune', 'Jaune'], B: ['bleu', 'Bleu'] };
const CHARACTERS = { cheval: 'Cheval', chevalier: 'Chevalier', mage: 'Mage', voleur: 'Voleur' };
const seat = (k, cls = '') => h('span', { class: `ludo-seat ludo-seat--${SEATS[k][0]} ${cls}`, role: 'img', 'aria-label': `${SEATS[k][1]} (${k})` }, h('span', { class: 'ludo-seat__fill', 'aria-hidden': 'true' }, k));
const pawn = (k, character) => h('span', { class: `ludo-pawn ludo-pawn--${SEATS[k][0]}`, role: 'img', 'aria-label': `${CHARACTERS[character]} ${SEATS[k][1].toLowerCase()} (${k})` },
  h('span', { class: 'ludo-pawn__fill' }, icon(character)));

// ---------------------------------------------------------------- Données (reprises de la basse fidélité)
const PLAYERS = [
  { k: 'R', name: 'Yanis', badges: [['4 cartes']] },
  { k: 'V', name: 'Sami (vous)', badges: [['4 cartes'], ['À son tour', 'primary']], turn: true },
  { k: 'J', name: 'Lina', badges: [['2 cartes'], ['Maudit', 'danger']] },
  { k: 'B', name: 'Nora', badges: [['3 cartes'], ['Absent : 1 tour auto', 'warning']] },
];
const PIECES = [
  { cell: 18, k: 'V', c: 'chevalier' }, { cell: 40, k: 'V', c: 'mage' }, { cell: 23, k: 'R', c: 'cheval' },
  { cell: 30, k: 'J', c: 'voleur' }, { cell: 34, k: 'J', c: 'chevalier' }, { cell: 44, k: 'B', c: 'mage' }, { cell: 2, k: 'B', c: 'cheval' },
];
const ALL_CHARACTERS = ['cheval', 'chevalier', 'mage', 'voleur'];
const DAY_HAND = [
  { name: 'Poussée de Force', deck: 'Jour', type: 'Sabotage', effect: 'Un personnage adverse recule de 2 cases.' },
  { name: 'Dé Pipé', deck: 'Jour', type: 'Commandement', effect: 'Vous choisissez la valeur du lancer.', isNew: true },
  { name: 'Fosse Piégée', deck: 'Jour', type: 'Piège', effect: 'Le propriétaire du personnage piégé passe son prochain tour.' },
  { name: 'Frappe', deck: 'Jour', type: 'Combat', effect: 'Non jouable : aucune cible possible.', off: true },
];
const NIGHT_HAND = [
  { name: 'Frappe de l\'Ombre', deck: 'Sombre', type: 'Capture', effect: 'Un personnage adverse à 4 cases au plus retourne à sa base, même sur une case sûre.', isNew: true },
  DAY_HAND[0], DAY_HAND[1], DAY_HAND[2],
];
const LOG = [
  'Tour de table 7 : à Yanis (R) de jouer.',
  'Yanis (R) joue Lancer Maudit sur Lina (J).',
  'Yanis (R) lance 4.',
  'Le Cheval rouge (R) va de la case 19 à la case 23.',
  'À Sami (V) de jouer. Sami (V) pioche une carte.',
  'Sami (V) lance 5.',
];
const NIGHT_LOG = [
  'La nuit tombe : tour de table 1 sur 2.',
  'Pièges nocturnes : Entrave sur les cases 11 et 37, Gouffre sur les cases 17 et 50.',
  'À Sami (V) de jouer. Sami (V) pioche Frappe de l\'Ombre.',
];

// ---------------------------------------------------------------- Plateau (règles § 2.1)
const TRACK = [];
for (let c = 1; c <= 5; c++) TRACK.push([6, c]);
for (let r = 5; r >= 0; r--) TRACK.push([r, 6]);
TRACK.push([0, 7], [0, 8]);
for (let r = 1; r <= 5; r++) TRACK.push([r, 8]);
for (let c = 9; c <= 14; c++) TRACK.push([6, c]);
TRACK.push([7, 14]);
for (let c = 14; c >= 9; c--) TRACK.push([8, c]);
for (let r = 9; r <= 14; r++) TRACK.push([r, 8]);
TRACK.push([14, 7]);
for (let r = 14; r >= 9; r--) TRACK.push([r, 6]);
for (let c = 5; c >= 0; c--) TRACK.push([8, c]);
TRACK.push([7, 0], [6, 0]);
const STARTS = { 0: 'R', 13: 'V', 26: 'J', 39: 'B' };
const STARS = new Set([8, 21, 34, 47]);
const BASES = [['R', 0, 0], ['V', 0, 9], ['J', 9, 9], ['B', 9, 0]];
const HOME = { R: (i) => [7, i], V: (i) => [i, 7], J: (i) => [7, 14 - i], B: (i) => [14 - i, 7] };

function place(el, r, c, rs = 1, cs = 1) {
  el.style.gridRow = `${r + 1} / span ${rs}`;
  el.style.gridColumn = `${c + 1} / span ${cs}`;
  return el;
}

/** Plateau : numbers (numéros des cases vides), pieces, legal [{ cell, capture }], arrows, traps, focus, last. */
function board({ numbers = false, pieces = PIECES, legal = [], arrows = [], traps = [], nightTraps = {}, focus = null, last = null, label }) {
  const el = h('div', { class: 'ludo-board', role: 'grid', 'aria-label': label });
  const onTrack = new Map(pieces.map((p) => [p.cell, p]));
  for (const [k, r, c] of BASES) {
    const inBase = ALL_CHARACTERS.filter((ch) => !pieces.some((p) => p.k === k && p.c === ch));
    const nest = h('div', { class: 'ludo-board__nest' },
      [0, 1, 2, 3].map((i) => h('span', { class: 'ludo-board__slot' }, inBase[i] && pawn(k, inBase[i]))));
    el.append(place(h('div', { class: `ludo-board__base ludo-zone ludo-seat--${SEATS[k][0]}`, 'aria-label': `Base ${SEATS[k][1]}` }, nest), r, c, 6, 6));
  }
  TRACK.forEach(([r, c], i) => {
    const piece = onTrack.get(i);
    const move = legal.find((m) => m.cell === i);
    const start = STARTS[i];
    const classes = ['ludo-board__cell'];
    if (start) classes.push('ludo-board__cell--start', 'ludo-zone', `ludo-seat--${SEATS[start][0]}`);
    else if (STARS.has(i)) classes.push('ludo-board__cell--safe');
    if (move) classes.push(move.capture ? 'ludo-board__cell--capture' : 'ludo-board__cell--legal');
    if (last === i) classes.push('ludo-board__cell--last');
    if (focus === i) classes.push('ludo-board__cell--focus');
    if (nightTraps[i]) classes.push('ludo-board__cell--night-trap');
    const trap = traps.find((t) => t.cell === i);
    let content = null;
    if (piece) content = pawn(piece.k, piece.c);
    else if (nightTraps[i]) content = icon(nightTraps[i]);
    else if (trap) content = icon(trap.kind);
    else if (start || STARS.has(i)) content = icon('case-sure');
    const showNumber = numbers && !content || numbers && move && !piece;
    el.append(place(h('div', { class: classes.join(' '), role: 'gridcell' },
      showNumber && h('span', { class: 'ludo-board__num' }, String(i).padStart(2, '0')),
      content,
      trap && seat(trap.owner, 'ludo-board__trap')), r, c));
  });
  for (const k of Object.keys(HOME)) {
    for (let i = 1; i <= 5; i++) el.append(place(h('div', { class: `ludo-board__cell ludo-zone ludo-seat--${SEATS[k][0]}`, role: 'gridcell' }), ...HOME[k](i)));
  }
  const wedges = { R: 'polygon(0 0, 50% 50%, 0 100%)', V: 'polygon(0 0, 100% 0, 50% 50%)', J: 'polygon(100% 0, 100% 100%, 50% 50%)', B: 'polygon(0 100%, 100% 100%, 50% 50%)' };
  el.append(place(h('div', { class: 'ludo-board__finish' },
    Object.entries(wedges).map(([k, shape]) => h('span', { class: `ludo-board__wedge ludo-zone ludo-seat--${SEATS[k][0]}`, style: { '--wedge': shape } })),
    h('span', { class: 'ludo-board__goal' }, 'Arrivée')), 6, 6, 3, 3));
  if (arrows.length) {
    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('class', 'ludo-board__arrow');
    svg.setAttribute('viewBox', '0 0 15 15');
    svg.setAttribute('aria-hidden', 'true');
    const defs = document.createElementNS(SVG, 'defs');
    const marker = document.createElementNS(SVG, 'marker');
    for (const [a, v] of Object.entries({ id: 'pointe', viewBox: '0 0 10 10', refX: '7', refY: '5', markerWidth: '5', markerHeight: '5', orient: 'auto-start-reverse' })) marker.setAttribute(a, v);
    const tip = document.createElementNS(SVG, 'path');
    tip.setAttribute('d', 'M0 0 L10 5 L0 10 z');
    tip.setAttribute('fill', 'currentColor');
    marker.append(tip);
    defs.append(marker);
    svg.append(defs);
    for (const [from, to] of arrows) {
      const [r1, c1] = TRACK[from];
      const [r2, c2] = TRACK[to];
      const [x1, y1, x2, y2] = [c1 + 0.5, r1 + 0.5, c2 + 0.5, r2 + 0.5];
      const mx = (x1 + x2) / 2 + (y2 - y1) * 0.35;
      const my = (y1 + y2) / 2 - (x2 - x1) * 0.35;
      const path = document.createElementNS(SVG, 'path');
      path.setAttribute('d', `M${x1} ${y1} Q${mx} ${my} ${x2} ${y2}`);
      for (const [a, v] of Object.entries({ fill: 'none', stroke: 'currentColor', 'stroke-width': '0.14', 'stroke-linecap': 'round', 'marker-end': 'url(#pointe)' })) path.setAttribute(a, v);
      svg.append(path);
    }
    el.append(svg);
  }
  return h('div', { class: 'ludo-board-wrap' }, el);
}
const legend = (items) => h('p', { class: 'ludo-legend' }, items.map(([ico, text]) => h('span', {}, icon(ico, 'ludo-icon--sm'), text)));

// ---------------------------------------------------------------- Gabarit commun
function header({ current = null, nav = true, game = null, wide = false } = {}) {
  const brand = h('a', { class: 'ludo-brand', href: '#' }, icon('lune', 'ludo-brand__mark'),
    h('span', { class: 'ludo-brand__long' }, 'Ludo: Realm of Shadows'), h('span', { class: 'ludo-brand__short' }, 'Ludo'));
  const bar = h('div', { class: 'ludo-header__bar' }, h('a', { class: 'hf-skip', href: '#contenu' }, game ? 'Aller aux actions du tour' : 'Aller au contenu'), brand);
  if (game) {
    append(bar, [h('span', { class: 'ludo-header__context' }, game),
      h('div', { class: 'hf-row' },
        h('span', { class: 'hf-game__mobile-only' }, iconButton('book-open', 'Règles')),
        h('span', { class: 'hf-game__mobile-only' }, iconButton('flag', 'Abandonner', 'danger')),
        h('span', { class: 'hf-game__panel' }, button('Règles', { ico: 'book-open' })),
        h('span', { class: 'hf-game__panel' }, button('Abandonner', { kind: 'danger', ico: 'flag' })))]);
  } else if (nav) {
    append(bar, [
      h('nav', { class: 'ludo-nav', 'aria-label': 'Navigation principale' },
        ['Salon', 'Profil', 'Classement'].map((label) => h('a', { class: 'ludo-nav__link', href: '#', 'aria-current': label === current ? 'page' : null }, label))),
      h('div', { class: 'ludo-user' }, avatar('Sami'), h('span', { class: 'ludo-user__name' }, 'Sami'), iconButton('log-out', 'Se déconnecter', 'ghost')),
    ]);
  }
  return h('header', { class: `ludo-header ${wide ? 'ludo-header--wide' : ''} ${nav && !game ? 'ludo-header--nav' : ''}` }, bar);
}
const main = (cls, ...children) => h('main', { id: 'contenu', class: `hf-main ${cls}` }, ...children);
const title = (text, ...extra) => h('div', { class: 'hf-title' }, h('h1', {}, text), ...extra);

// ---------------------------------------------------------------- Partie : blocs
function players(list, { compact = false } = {}) {
  return h('ul', { class: `ludo-players ${compact ? 'ludo-players--compact' : ''}` }, list.map((p) => p.empty
    ? h('li', { class: 'ludo-player ludo-player--empty' }, p.name)
    : h('li', { class: `ludo-player ${p.turn ? 'ludo-player--turn' : ''} ludo-seat--${SEATS[p.k][0]}` },
      seat(p.k), avatar(p.name), h('span', { class: 'ludo-player__name' }, p.name),
      h('span', { class: 'ludo-player__badges' }, p.badges.map(([t, tone, ico]) => badge(t, tone, ico))))));
}
const cycleBanner = (night, text) => h('div', { class: 'ludo-cycle', role: 'status' }, icon(night ? 'lune' : 'soleil', 'ludo-icon--lg'), text);
const timer = (seconds, percent) => h('div', { class: 'ludo-timer', role: 'timer', 'aria-label': `${seconds} secondes restantes`, style: { '--p': String(percent) } }, h('span', { class: 'ludo-timer__value' }, `${seconds} s`));
const PIPS = { 4: [0, 2, 6, 8], 5: [0, 2, 4, 6, 8], 6: [0, 2, 3, 5, 6, 8] };
const die = (value) => value
  ? h('div', { class: 'ludo-die-row' }, h('div', { class: 'ludo-die', role: 'img', 'aria-label': `Dé : ${value}` },
    Array.from({ length: 9 }, (_, i) => (PIPS[value].includes(i) ? h('span', { class: 'ludo-die__pip' }) : h('span', {})))), h('span', {}, `Dé : ${value}`))
  : h('div', { class: 'ludo-die-row' }, h('div', { class: 'ludo-die ludo-die--empty', 'aria-hidden': 'true' }, '?'), h('span', { class: 'hf-muted' }, 'Dé : pas encore lancé'));
const cardEl = (c) => h('article', { class: `ludo-card ${c.off ? 'ludo-card--off' : ''}` },
  h('div', { class: 'ludo-card__meta' }, badge(c.deck, c.deck === 'Sombre' ? 'primary' : '', c.deck === 'Sombre' ? 'lune' : 'soleil'), badge(c.type), c.isNew && badge('Nouvelle', 'success')),
  h('h3', { class: 'ludo-card__name' }, c.name), h('p', { class: 'ludo-card__effect' }, c.effect));
const hand = (cards) => tile('hf-stack', h('h2', {}, `Votre main (${cards.length} cartes)`), h('div', { class: 'ludo-hand' }, cards.map(cardEl)));
const logPanel = (items, current = -1) => tile('hf-stack',
  h('button', { type: 'button', class: 'nyx-button nyx-button--ghost nyx-button--start', 'aria-expanded': 'true' }, icon('chevron-down'), h('strong', {}, 'Journal')),
  h('ol', { class: 'ludo-log' }, items.map((t, i) => h('li', { class: `ludo-log__item ${i === current ? 'ludo-log__item--current' : ''}`, 'aria-current': i === current ? 'step' : null }, t))));
const chatPanel = () => h('button', { type: 'button', class: 'nyx-button nyx-button--block nyx-button--start', 'aria-expanded': 'false' }, icon('chevron-right'), h('strong', {}, 'Discussion'), badge('2 non lus', 'primary'));

// ---------------------------------------------------------------- Écrans
const screens = {};

screens.E1 = () => [header({ nav: false }), main('',
  h('div', { class: 'hf-login' },
    tile('hf-stack', h('h1', {}, 'Connexion'),
      banner('Identifiants incorrects.', 'danger', 'circle-alert'),
      field('Adresse e-mail', 'sami@exemple.test', { focus: true }),
      field('Mot de passe', '••••••••••••'),
      button('Se connecter', { kind: 'primary block lg' }),
      h('p', {}, 'Pas encore de compte ? ', h('a', { class: 'nyx-button nyx-button--link', href: '#' }, 'Créer un compte'))),
    h('section', { class: 'nyx-tile nyx-tile--sunken hf-login__pitch' },
      h('h2', { class: 'hf-winner' }, 'Ludo: Realm of Shadows'),
      h('p', {}, 'Un Ludo tactique pour 3 ou 4 joueurs : quatre personnages à capacités, des cartes, et une nuit qui change les règles.'),
      h('ul', { class: 'hf-list' },
        [['chevalier', 'Cheval, Chevalier, Mage et Voleur : chacun sa capacité.'], ['soleil', 'Des cartes Jour pour avancer, piéger ou gêner les autres.'], ['lune', 'Toutes les 5 manches, la nuit tombe : pièges et cartes Sombres.']]
          .map(([ico, text]) => h('li', {}, icon(ico), h('span', {}, text)))),
      h('div', { class: 'hf-login__art', 'aria-hidden': 'true', style: { '--hf-cell': '1.25rem' } }, board({ label: 'Illustration' })))),
  toast('Session expirée : reconnectez-vous.'))];

const GAMES = [
  ['Lina', 'Créée il y a 2 min', '2 sur 4 joueurs'], ['Yanis', 'Créée il y a 5 min', '3 sur 4 joueurs'],
  ['Nora', 'Créée il y a 6 min', '1 sur 4 joueurs'], ['Malo', 'Créée il y a 9 min', '2 sur 4 joueurs'],
];
const ONLINE = [['Lina', 'Dans le salon', 'success'], ['Yanis', 'En attente', 'warning'], ['Nora', 'En partie', ''], ['Malo', 'Dans le salon', 'success'], ['Inès', 'En partie', '']];
screens.E2 = () => [header({ current: 'Salon' }), main('',
  title('Salon'),
  h('div', { class: 'hf-stack' },
    banner('Connexion perdue, nouvelle tentative…', 'warning', 'wifi-off'),
    h('div', { class: 'hf-lobby' },
      h('div', { class: 'hf-stack' },
        tile('hf-stack', h('h2', {}, 'Créer une partie'),
          h('span', { class: 'nyx-field__label' }, 'Visibilité'),
          h('div', { class: 'nyx-segmented', role: 'radiogroup', 'aria-label': 'Visibilité' },
            h('span', { class: 'nyx-segmented__option', role: 'radio', 'aria-checked': 'true' }, icon('check', 'ludo-icon--sm'), 'Publique'),
            h('span', { class: 'nyx-segmented__option', role: 'radio', 'aria-checked': 'false' }, 'Privée')),
          button('Créer la partie', { kind: 'primary block' })),
        tile('hf-stack', h('h2', {}, 'Rejoindre par code'),
          field('Code de la partie (6 caractères)', 'K7M2QX', { inline: button('Rejoindre') }))),
      h('div', { class: 'hf-stack' },
        tile('hf-stack', h('h2', {}, 'Invitations (1)'),
          h('div', { class: 'hf-row' }, avatar('Yanis'), h('span', { style: { flex: '1' } }, 'Yanis vous invite à une revanche.'), button('Accepter', { ico: 'check' }), button('Refuser'))),
        h('div', { class: 'hf-title', style: { 'margin-block-end': '0' } },
          h('h2', { class: 'hf-row' }, 'Parties ouvertes', badge('4')),
          h('div', { style: { 'min-inline-size': '13rem' } }, field('Trier par', 'Places libres', { select: true }))),
        h('div', { class: 'hf-games' }, GAMES.map(([host, sub, count]) => tile('hf-game-tile',
          avatar(host), h('div', {}, h('h3', {}, `Partie de ${host}`), h('span', { class: 'hf-muted' }, sub)),
          h('div', { class: 'hf-game-tile__foot' }, badge(count), button('Rejoindre')))))),
      tile('hf-lobby__wide', h('div', { class: 'nyx-tile__head' }, h('h2', { class: 'hf-row' }, 'Joueurs en ligne', badge('5'))),
        h('ul', { class: 'hf-online' }, ONLINE.map(([n, st, tone]) => h('li', {}, avatar(n), h('strong', {}, n), badge(st, tone))))))),
  toast('Partie privée créée : code K7M2QX copié.'))];

const ROOM = [
  { k: 'R', name: 'Lina', badges: [['Hôte', 'primary'], ['Prêt', 'success', 'check']] },
  { k: 'V', name: 'Sami (vous)', badges: [['Pas prêt']] },
  { k: 'J', name: 'Yanis', badges: [['Prêt', 'success', 'check']] },
  { empty: true, name: 'Place libre : en attente d\'un joueur' },
];
const MESSAGES = [
  { k: 'R', name: 'Lina', time: '14:02', text: 'Salut ! On attend Nora ?' },
  { k: 'J', name: 'Yanis', time: '14:03', text: 'Je suis prêt.' },
  { hidden: true },
  { k: 'V', name: 'Sami (vous)', time: '14:03', text: 'J\'arrive dans une minute.', mine: true },
];
screens.E3 = () => [header(), main('',
  title('Partie privée de Lina', h('div', { class: 'hf-row' }, h('span', {}, 'Code ', h('strong', { class: 'hf-num' }, 'K7M2QX')), button('Copier le code', { ico: 'copy' }))),
  h('div', { class: 'hf-stack' },
    banner('Connexion perdue, nouvelle tentative…', 'warning', 'wifi-off'),
    h('div', { class: 'hf-two' },
      h('div', { class: 'hf-stack' },
        tile('', h('h2', {}, 'Joueurs (3 sur 4)'), players(ROOM, { compact: true })),
        h('div', { class: 'hf-row' },
          button('Je suis prêt', { attrs: { 'aria-pressed': 'false' } }),
          button('Lancer la partie', { kind: 'primary', attrs: { 'aria-disabled': 'true', 'aria-describedby': 'raison' } }),
          button('Quitter la salle')),
        h('p', { id: 'raison', class: 'hf-muted' }, 'Réservé à l\'hôte. Il faut au moins 3 joueurs prêts (2 pour l\'instant).'),
        preview('Aperçu : confirmation avant de quitter (le focus va sur « Rester »).',
          h('div', { class: 'nyx-dialog', role: 'dialog', 'aria-label': 'Quitter la salle ?' }, h('h2', {}, 'Quitter la salle ?'), h('p', {}, 'Votre place sera libérée pour un autre joueur.'),
            h('div', { class: 'hf-row' }, button('Rester', { cls: 'hf-focus' }), button('Quitter', { kind: 'danger' }))))),
      tile('hf-stack', h('h2', {}, 'Discussion'),
        h('ul', { class: 'ludo-chat' }, MESSAGES.map((m) => (m.hidden
          ? h('li', { class: 'ludo-chat__msg' }, h('span', { class: 'ludo-chat__hidden' }, 'Message masqué par la modération.'))
          : h('li', { class: 'ludo-chat__msg' }, seat(m.k),
            h('div', {}, h('div', { class: 'ludo-chat__head' }, h('strong', {}, m.name), h('span', { class: 'hf-muted hf-num' }, m.time)), h('p', {}, m.text)),
            m.mine ? h('span', {}) : iconButton('flag', `Signaler le message de ${m.name}`, 'ghost'))))),
        field('Votre message', 'Écrire un message…', { placeholder: true, counter: '0 / 280', inline: button('Envoyer', { ico: 'send' }) })))),
  toast('Message signalé. Merci.'))];

function gameScreen(night) {
  const turnRow = night ? PLAYERS : PLAYERS;
  const center = h('div', { class: 'hf-game__center' },
    cycleBanner(night, night ? 'Nuit : tour de table 1 sur 2' : 'Jour : tour de table 7 sur 40'),
    h('div', { class: 'hf-game__board' }, board(night
      ? { numbers: true, focus: 18, traps: [{ cell: 20, kind: 'pics', owner: 'B' }], nightTraps: { 11: 'entrave', 37: 'entrave', 17: 'gouffre', 50: 'gouffre' }, label: 'Plateau' }
      : { numbers: true, focus: 18, traps: [{ cell: 20, kind: 'pics', owner: 'B' }], legal: [{ cell: 23, capture: true }, { cell: 45 }], arrows: [[18, 23], [40, 45]], label: 'Plateau' })),
    legend(night
      ? [['case-sure', 'Case sûre'], ['pics', 'Piège posé (Case à Pics de Nora, B)'], ['entrave', 'Entrave : passe le prochain tour'], ['gouffre', 'Gouffre : retour à la base']]
      : [['case-sure', 'Case sûre'], ['pics', 'Piège posé (Case à Pics de Nora, B)'], ['sword', 'Contour rouge : capture'], ['chevron-right', 'Contour bleu et flèche : coup possible']]));
  const actions = night
    ? tile('ludo-actionbar', h('p', { class: 'ludo-actionbar__text' }, 'À vous, Sami (V). Phase Action : jouez au plus une carte et une capacité, puis lancez le dé.'), timer(23, 77),
      h('div', { class: 'ludo-actionbar__buttons' }, button('Jouer une carte'), button('Capacité…'), button('Lancer le dé', { kind: 'primary lg' })))
    : tile('ludo-actionbar', h('p', { class: 'ludo-actionbar__text' }, 'À vous, Sami (V). Phase Déplacement : choisissez un coup.'), timer(8, 27),
      h('div', { class: 'ludo-actionbar__buttons' }, h('ul', { class: 'ludo-moves', style: { 'grid-column': '1 / -1' } },
        h('li', {}, button('Chevalier : case 18 → 23, capture du Cheval rouge (R)', { kind: 'block start', ico: 'sword' })),
        h('li', {}, button('Mage : case 40 → 45', { kind: 'block start', ico: 'chevron-right' })),
        h('li', { class: 'hf-muted' }, 'Sans choix avant la fin du temps, le premier coup est joué automatiquement.'))));
  return [header({ game: 'Partie de Lina', wide: true }), h('main', { id: 'contenu', class: 'hf-main hf-main--wide' },
    h('div', { class: 'ludo-game', 'data-ludo-cycle': night ? 'night' : 'day' },
      h('div', { class: 'hf-game__mobile-only' }, h('div', { class: 'nyx-tabs nyx-tabs--fill', role: 'tablist' },
        h('span', { class: 'nyx-tabs__tab', role: 'tab', 'aria-selected': 'true' }, 'Partie'),
        h('span', { class: 'nyx-tabs__tab', role: 'tab', 'aria-selected': 'false' }, 'Discussion', badge('2', 'primary')),
        h('span', { class: 'nyx-tabs__tab', role: 'tab', 'aria-selected': 'false' }, 'Journal'))),
      h('div', { class: 'hf-game hf-main' },
        h('div', { class: 'hf-stack' }, tile('', h('h2', {}, 'Joueurs'), players(turnRow)), h('div', { class: 'hf-game__panel hf-stack' }, logPanel(night ? NIGHT_LOG : LOG))),
        center,
        h('div', { class: 'hf-stack' }, actions, tile('', die(night ? 0 : 5)), hand(night ? NIGHT_HAND : DAY_HAND), h('div', { class: 'hf-game__panel' }, chatPanel()))),
      night && h('div', { class: 'hf-main', style: { 'padding-block-start': '0' } }, toast('La nuit tombe : les pièges nocturnes sont actifs.'))))];
}
screens.E4 = (params) => gameScreen(params.get('cycle') === 'nuit');

const FINAL = [
  { rank: 1, k: 'J', name: 'Lina', arrived: '4 sur 4', progress: '208', badge: ['Vainqueur', 'gold', 'crown'] },
  { rank: 2, k: 'V', name: 'Sami (vous)', arrived: '2 sur 4', progress: '180', me: true },
  { rank: 3, k: 'R', name: 'Yanis', arrived: '1 sur 4', progress: '131' },
  { rank: 4, k: 'B', name: 'Nora', arrived: '0 sur 4', progress: '64', badge: ['A abandonné', 'warning'] },
];
screens.E5 = () => [header(), main('',
  title('Partie terminée'),
  h('div', { class: 'hf-stack', style: { '--hf-gap': '1.25rem' } },
    h('div', { class: 'nyx-banner nyx-banner--success', role: 'status' }, icon('crown', 'ludo-icon--lg'), h('span', { class: 'hf-winner' }, 'Lina (J) gagne la partie : ses 4 personnages sont arrivés.')),
    h('div', { class: 'hf-end' },
      h('div', { class: 'nyx-table-scroll', role: 'region', 'aria-label': 'Classement final', tabindex: '0' },
        h('table', { class: 'nyx-table' }, h('caption', {}, 'Classement final'),
          h('thead', {}, h('tr', {}, h('th', { scope: 'col' }, 'Rang'), h('th', { scope: 'col' }, 'Joueur'), h('th', { scope: 'col', class: 'hf-num' }, 'Personnages arrivés'), h('th', { scope: 'col', class: 'hf-num' }, 'Cases parcourues'))),
          h('tbody', {}, FINAL.map((r) => h('tr', { 'aria-current': r.me ? 'true' : null },
            h('td', { class: 'hf-num' }, String(r.rank)),
            h('td', {}, h('span', { class: 'hf-cell-player' }, seat(r.k), avatar(r.name), r.name, r.badge && badge(r.badge[0], r.badge[1], r.badge[2]))),
            h('td', { class: 'hf-num' }, r.arrived), h('td', { class: 'hf-num' }, r.progress)))))),
      h('div', { class: 'hf-stack' },
        tile('hf-stack', h('h2', {}, 'Et maintenant ?'), button('Revanche', { kind: 'primary block lg' }), button('Revoir la partie', { kind: 'block', ico: 'play' }), button('Retour au salon', { kind: 'block' })),
        preview('Si un autre joueur a déjà proposé la revanche, « Revanche » devient :',
          h('div', { class: 'nyx-tile nyx-tile--dashed hf-row' }, button('Accepter (Yanis)', { kind: 'primary', ico: 'check' }), button('Refuser')))))),
  toast('Yanis propose une revanche.'))];

const AVATARS = ['Renard', 'Hibou', 'Loup', 'Chat', 'Corbeau', 'Cerf'];
const HISTORY = [
  ['V', 'Lina', '12/12/2026', '2e sur 4', 23], ['R', 'Yanis', '10/12/2026', '1er sur 3', 19], ['B', 'Sami', '08/12/2026', '3e sur 4', 31],
  ['J', 'Nora', '05/12/2026', '2e sur 3', 27], ['V', 'Malo', '01/12/2026', '4e sur 4', 40],
];
screens.E6 = () => [header({ current: 'Profil' }), main('',
  title('Profil de Sami'),
  h('div', { class: 'hf-profile' },
    h('div', { class: 'hf-stack' },
      tile('hf-stack', h('h2', {}, 'Identité'),
        h('div', { class: 'hf-row' }, avatar('Sami', 'nyx-avatar--lg'), h('div', {}, h('strong', {}, 'Sami'), h('p', { class: 'hf-muted' }, 'Membre depuis décembre 2026'))),
        field('Pseudonyme', 'Sami', { help: 'De 3 à 20 caractères : lettres, chiffres et tirets.' }),
        h('span', { class: 'nyx-field__label' }, 'Avatar'),
        h('div', { class: 'hf-avatars', role: 'radiogroup', 'aria-label': 'Avatar' }, AVATARS.map((a, i) => h('span', { class: 'hf-avatar-choice', role: 'radio', 'aria-checked': i === 0 ? 'true' : 'false' }, avatar(a), a))),
        button('Enregistrer', { kind: 'primary' })),
      tile('hf-stack', h('h2', {}, 'Mes données'), h('p', {}, 'Exportez vos données ou supprimez votre compte.'), button('Gérer mes données personnelles', { kind: 'block' }))),
    h('div', { class: 'hf-stack' },
      h('div', { class: 'nyx-tabs', role: 'tablist' }, h('span', { class: 'nyx-tabs__tab', role: 'tab', 'aria-selected': 'true' }, 'Historique'), h('span', { class: 'nyx-tabs__tab', role: 'tab', 'aria-selected': 'false' }, 'Statistiques')),
      h('ul', { class: 'hf-history' }, HISTORY.map(([k, host, date, rank, rounds]) => h('li', {}, seat(k),
        h('div', {}, h('strong', {}, `Partie de ${host}`), h('div', { class: 'hf-row', style: { gap: '0.25rem 0.5rem' } }, h('span', { class: 'hf-muted hf-num' }, date), badge(rank, rank.startsWith('1') ? 'gold' : ''), h('span', { class: 'hf-muted' }, `${rounds} tours de table`))),
        button('Revoir', { ico: 'play' })))),
      preview('Onglet « Statistiques »', h('div', { class: 'hf-stats' }, [['Parties jouées', '23'], ['Victoires', '7'], ['Taux de victoire', '30 %']].map(([l, v]) => h('div', { class: 'hf-stat' }, h('span', { class: 'hf-muted' }, l), h('span', { class: 'hf-stat__value' }, v))))),
      preview('Page « Mes données personnelles » et sa confirmation (le focus va sur « Annuler »)',
        tile('hf-stack', h('h2', {}, 'Mes données personnelles'),
          h('p', {}, 'L\'export contient toutes vos données, rien sur les autres joueurs. La suppression est définitive : vos parties restent dans l\'historique des autres, sous un nom anonyme.'),
          h('div', { class: 'hf-row' }, button('Exporter mes données (JSON)', { ico: 'download' }), button('Supprimer mon compte', { kind: 'danger', ico: 'trash-2' })),
          h('div', { class: 'nyx-dialog', role: 'dialog', 'aria-label': 'Supprimer définitivement votre compte ?' }, h('h2', {}, 'Supprimer définitivement votre compte ?'), h('p', {}, 'Cette action est irréversible.'),
            h('div', { class: 'hf-row' }, button('Annuler', { cls: 'hf-focus' }), button('Supprimer', { kind: 'danger', ico: 'trash-2' })))))))) ];

const RANKING = [
  ['Inès', 41, 22, '54 %'], ['Malo', 38, 17, '45 %'], ['Lina', 29, 12, '41 %'], ['Yanis', 33, 11, '33 %'], ['Nora', 25, 9, '36 %'],
  ['Théo', 27, 8, '30 %'], ['Sami (vous)', 23, 7, '30 %'], ['Aya', 19, 6, '32 %'], ['Jules', 22, 5, '23 %'], ['Léa', 14, 4, '29 %'],
];
const sortHeader = (label, active) => h('th', { scope: 'col', class: 'hf-num', 'aria-sort': active ? 'descending' : 'none' },
  h('button', { type: 'button', class: 'nyx-table__sort', 'aria-sort-active': active ? 'true' : null }, label, icon(active ? 'arrow-down' : 'arrow-up-down', 'ludo-icon--sm')));
screens.E6b = () => [header({ current: 'Classement' }), main('',
  title('Classement général'),
  h('div', { class: 'nyx-table-scroll', role: 'region', 'aria-label': 'Classement général', tabindex: '0' },
    h('table', { class: 'nyx-table' }, h('caption', {}, 'Classement général, page 1 sur 3'),
      h('thead', {}, h('tr', {}, h('th', { scope: 'col', class: 'hf-num' }, 'Rang'), h('th', { scope: 'col' }, 'Joueur'), sortHeader('Parties'), sortHeader('Victoires', true), sortHeader('Taux de victoire'))),
      h('tbody', {}, RANKING.map(([n, games, wins, rate], i) => h('tr', { 'aria-current': n.includes('vous') ? 'true' : null },
        h('td', { class: 'hf-num' }, String(i + 1)), h('td', {}, h('span', { class: 'hf-cell-player' }, avatar(n), n, i === 0 && badge('1er', 'gold', 'crown'))),
        h('td', { class: 'hf-num' }, String(games)), h('td', { class: 'hf-num' }, String(wins)), h('td', { class: 'hf-num' }, rate)))))),
  h('nav', { class: 'hf-pager', 'aria-label': 'Pages du classement' }, h('button', { type: 'button', class: 'nyx-button', disabled: true }, icon('chevron-left'), 'Précédent'), h('span', { class: 'hf-num' }, 'Page 1 sur 3'), button('Suivant', { ico: 'chevron-right' })))];

const REPLAY_PIECES = [{ cell: 6, k: 'R', c: 'cheval' }, { cell: 18, k: 'V', c: 'chevalier' }, { cell: 30, k: 'J', c: 'voleur' }, { cell: 34, k: 'J', c: 'chevalier' }, { cell: 44, k: 'B', c: 'mage' }];
const REPLAY_LOG = ['Coup 10 : Lina (J) lance 3.', 'Coup 11 : à Yanis (R) de jouer.', 'Coup 12 : Yanis (R) lance 4 ; le Cheval rouge (R) va de la case 02 à la case 06.', 'Coup 13 : à Sami (V) de jouer.'];
// Mobile : icône seule, libellé masqué visuellement mais lu (hf-label) ; ordinateur : icône et libellé.
const replayButton = (ico, label, kind = '') => h('button', { type: 'button', class: `nyx-button ${kind}` }, icon(ico), h('span', { class: 'hf-label' }, label));
screens.E7 = () => [header(), main('',
  title('Rejeu : partie de Lina', h('span', { class: 'hf-muted hf-num' }, '12/12/2026')),
  h('div', { class: 'hf-replay' },
    tile('', h('h2', {}, 'Joueurs à ce coup'), players(PLAYERS.map((p) => ({ ...p, turn: p.k === 'R', badges: p.k === 'R' ? [['À son tour', 'primary']] : [p.badges[0]] })))),
    h('div', { class: 'hf-game__center' }, cycleBanner(false, 'Jour : tour de table 4 sur 40'),
      h('div', { class: 'hf-game__board' }, board({ numbers: true, pieces: REPLAY_PIECES, arrows: [[2, 6]], last: 6, label: 'Plateau au coup 12' })),
      legend([['case-sure', 'Case sûre'], ['chevron-right', 'Flèche et contour : dernier coup']])),
    h('div', { class: 'hf-stack' },
      tile('ludo-replay',
        h('p', { class: 'ludo-actionbar__text' }, 'Coup 12 sur 87 : Yanis (R) lance 4 ; le Cheval rouge (R) va de la case 02 à la case 06.'),
        h('div', { class: 'ludo-replay__track', role: 'slider', 'aria-label': 'Position dans la partie', 'aria-valuemin': '1', 'aria-valuemax': '87', 'aria-valuenow': '12', 'aria-valuetext': 'Coup 12 sur 87', style: { '--p': '13.8%' } },
          h('span', { class: 'ludo-replay__fill' }), h('span', { class: 'ludo-replay__thumb' })),
        h('div', { class: 'ludo-replay__buttons' }, replayButton('skip-back', 'Début'), replayButton('chevron-left', 'Coup précédent'),
          replayButton('play', 'Lecture', 'nyx-button--primary'), replayButton('chevron-right', 'Coup suivant'), replayButton('skip-forward', 'Fin'))),
      tile('', die(4)),
      logPanel(REPLAY_LOG, 2))))];

// ---------------------------------------------------------------- Rendu
const params = new URLSearchParams(location.search);
const id = params.get('ecran') ?? 'E1';
document.title = `Maquette ${id}${params.get('cycle') === 'nuit' ? ' (nuit)' : ''}`;
append(document.body, (screens[id] ?? screens.E1)(params));
document.documentElement.dataset.ready = 'true';
