// Vérifie les contrastes WCAG 2.2 des tokens de couleur de nyx-sass et de la charte du jeu.
// Usage : node scripts/contraste-tokens.mjs
// Code de sortie 1 si au moins un couple est sous le seuil (utilisable en CI), 2 si les
// sources SASS ne peuvent pas être lues.
// Tout est lu dans les sources SASS, sans copie à tenir à jour : palette et thèmes clair et
// sombre de nyx-sass (S1-14), thème nuit et sièges du jeu (S2-10).

import { readFileSync } from 'node:fs';

const settings = new URL('../frameworks/nyx-sass/src/settings/', import.meta.url);
const gameTokens = readFileSync(new URL('../apps/ludo/web/styles/_tokens.scss', import.meta.url), 'utf8');

function fail(message) {
  console.error(`Lecture des sources SASS impossible : ${message}`);
  process.exit(2);
}

// settings/_palette.scss : une couleur par ligne, « nom: #RRGGBB, ».
function readPalette() {
  const source = readFileSync(new URL('_palette.scss', settings), 'utf8');
  const colors = {};
  for (const [, name, hex] of source.matchAll(/^\s+([a-z]+\d+): (#[0-9A-Fa-f]{6}),$/gm)) colors[name] = hex.toUpperCase();
  if (Object.keys(colors).length === 0) fail('aucune couleur trouvée dans _palette.scss');
  return colors;
}

// settings/_tokens.scss, map $themes : « light: ( » ou « dark: ( », puis un rôle par ligne,
// « rôle: palette.tone(nom), ». La lecture s'arrête à la fin de la map.
function readThemes() {
  const source = readFileSync(new URL('_tokens.scss', settings), 'utf8');
  const block = source.slice(source.indexOf('$themes: ('));
  const result = {};
  let current = null;
  for (const line of block.split(/\r?\n/).slice(1)) {
    if (line.startsWith(')')) break; // « ) !default; » ferme la map
    const theme = line.match(/^ {2}([a-z]+): \($/);
    if (theme) { current = result[theme[1]] = {}; continue; }
    const role = line.match(/^ {4}([a-z-]+): palette\.tone\(([a-z]+\d+)\),$/);
    if (role && current) current[role[1]] = role[2];
  }
  for (const name of ['light', 'dark']) {
    if (!result[name] || Object.keys(result[name]).length < 24) fail(`thème ${name} incomplet dans _tokens.scss`);
  }
  return result;
}

/** Lignes d'une map du jeu, de « $nom: ( » à « ) !default; ». */
function gameMap(name) {
  const start = gameTokens.indexOf(`$${name}: (`);
  if (start === -1) fail(`$${name} introuvable dans les tokens du jeu`);
  return gameTokens.slice(start, gameTokens.indexOf(') !default;', start));
}

const HEX = '#[0-9A-Fa-f]{6}';

// $night : « rôle: #RRGGBB, ». Le thème nuit part du thème sombre et redéfinit ces rôles.
function readNight() {
  const night = Object.fromEntries([...gameMap('night').matchAll(new RegExp(`^ {2}([a-z-]+): (${HEX}),$`, 'gm'))].map(([, role, hex]) => [role, hex]));
  if (Object.keys(night).length < 16) fail('thème nuit incomplet dans les tokens du jeu');
  return night;
}

// $seats : « siège: (day: …, day-on: …, night: …, night-on: …), », et $seat-outline.
function readSeats() {
  const line = new RegExp(`^ {2}([a-z]+): \\(day: (${HEX}), day-on: (${HEX}), night: (${HEX}), night-on: (${HEX})\\),$`, 'gm');
  const found = [...gameMap('seats').matchAll(line)];
  if (found.length !== 4) fail(`${found.length} siège(s) lu(s) au lieu de 4 dans les tokens du jeu`);
  return {
    day: Object.fromEntries(found.map(([, seat, fill, letter]) => [seat, [fill, letter]])),
    night: Object.fromEntries(found.map(([, seat, , , fill, letter]) => [seat, [fill, letter]])),
  };
}

const palette = readPalette();
const sassThemes = readThemes();
const resolve = (roles) => Object.fromEntries(Object.entries(roles).map(([role, tone]) => {
  if (!palette[tone]) fail(`couleur ${tone} absente de la palette (rôle ${role})`);
  return [role, palette[tone]];
}));

// Couleur #RRGGBB de chaque rôle, par thème.
const themes = {
  light: resolve(sassThemes.light),
  dark: resolve(sassThemes.dark),
  // Rôles redéfinis sur la zone de jeu pendant la nuit (.ludo-game[data-ludo-cycle='night']).
  'nuit (jeu)': { ...resolve(sassThemes.dark), ...readNight() },
};

const outline = gameTokens.match(new RegExp(`^\\$seat-outline: (${HEX}) !default;$`, 'm'))?.[1] ?? fail('contour des sièges introuvable');
const readSeat = readSeats();
const cellsOf = (theme, roles) => roles.map((role) => themes[theme][role]);

// Sièges : [remplissage, lettre] par thème, contour des pions et fonds de case les plus courants.
const seats = {
  jour: { cells: cellsOf('light', ['surface', 'bg', 'surface-sunken']), outline, colors: readSeat.day },
  nuit: { cells: cellsOf('nuit (jeu)', ['bg', 'surface', 'surface-raised']), colors: readSeat.night },
};

// [premier plan, fond, seuil]. 4.5 = texte (WCAG 1.4.3) ; 3 = focus et contours de contrôles (1.4.11).
const pairs = [
  ['text', 'bg', 4.5], ['text', 'surface', 4.5], ['text', 'surface-raised', 4.5], ['text', 'surface-sunken', 4.5],
  ['text-muted', 'bg', 4.5], ['text-muted', 'surface', 4.5], ['text-muted', 'surface-raised', 4.5],
  ['on-primary', 'primary', 4.5], ['on-primary', 'primary-hover', 4.5],
  ['primary', 'surface', 4.5], ['primary', 'bg', 4.5], ['text', 'primary-soft', 4.5],
  ['success', 'surface', 4.5], ['success', 'success-soft', 4.5],
  ['warning', 'surface', 4.5], ['warning', 'warning-soft', 4.5],
  ['danger', 'surface', 4.5], ['danger', 'danger-soft', 4.5],
  ['info', 'surface', 4.5], ['info', 'info-soft', 4.5],
  ['focus', 'bg', 3], ['focus', 'surface', 3], ['focus', 'surface-raised', 3],
  ['border-strong', 'surface', 3], ['border-strong', 'bg', 3],
  ['text-inverse', 'text', 4.5],
  // Couples des composants (S2-10) : texte d'un bandeau, survol d'un bouton, élément atténué.
  ['text', 'info-soft', 4.5], ['text', 'success-soft', 4.5], ['text', 'warning-soft', 4.5], ['text', 'danger-soft', 4.5],
  ['text-muted', 'surface-sunken', 4.5], ['text-muted', 'primary-soft', 4.5],
  ['primary', 'surface-sunken', 4.5], ['danger', 'surface-sunken', 4.5],
  // Contour d'une option cochée, d'une notification et jauge du compte à rebours : objets graphiques.
  ['primary', 'primary-soft', 3], ['success', 'surface-raised', 3], ['warning', 'surface-raised', 3],
  ['danger', 'surface-raised', 3], ['info', 'surface-raised', 3],
];

// Luminance relative (définition WCAG) d'une couleur #RRGGBB.
function luminance(hex) {
  const [r, g, b] = [1, 3, 5]
    .map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
    .map((c) => (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

function contrastRatio(a, b) {
  const [light, dark] = [luminance(a), luminance(b)].sort((x, y) => y - x);
  return (light + 0.05) / (dark + 0.05);
}

let failures = 0;
let lowest = { ratio: Infinity, label: '' };

for (const [themeName, roles] of Object.entries(themes)) {
  console.log(`\n## Thème ${themeName}`);
  for (const [fg, bg, min] of pairs) {
    if (!roles[fg] || !roles[bg]) fail(`couleur inconnue pour ${themeName} : ${fg} / ${bg}`);
    const ratio = contrastRatio(roles[fg], roles[bg]);
    const ok = ratio >= min;
    if (!ok) failures += 1;
    if (ratio < lowest.ratio) lowest = { ratio, label: `${themeName} : ${fg} / ${bg}` };
    console.log(`${ok ? 'OK' : 'ÉCHEC'}  ${fg} sur ${bg} : ${ratio.toFixed(2)}:1 (minimum ${min}:1)`);
  }
}

let seatChecks = 0;
for (const [themeName, def] of Object.entries(seats)) {
  console.log(`\n## Sièges, ${themeName}`);
  for (const [seat, [fill, letter]] of Object.entries(def.colors)) {
    // La lettre dans le pion : 4,5:1 (texte, potentiellement petit sur mobile).
    const letterRatio = contrastRatio(letter, fill);
    // Le pion est délimité par son contour : 3:1 entre contour et case (objet graphique, 1.4.11).
    // Le jour, le contour encre est obligatoire ; la nuit, le remplissage néon suffit.
    const edge = themeName === 'jour' ? def.outline : fill;
    const edgeRatio = Math.min(...def.cells.map((cell) => contrastRatio(edge, cell)));
    for (const [label, ratio, min] of [[`lettre sur ${seat}`, letterRatio, 4.5], [`bord du pion ${seat} sur la case la moins contrastée`, edgeRatio, 3]]) {
      seatChecks += 1;
      const ok = ratio >= min;
      if (!ok) failures += 1;
      if (ratio < lowest.ratio) lowest = { ratio, label: `${themeName} : ${label}` };
      console.log(`${ok ? 'OK' : 'ÉCHEC'}  ${label} : ${ratio.toFixed(2)}:1 (minimum ${min}:1)`);
    }
  }
}

// Zones des sièges (base, départ, chemin de finition) : 20 % de la couleur du siège mélangée au fond,
// comme `color-mix(in srgb, <siège> 20%, <fond>)`. Le texte posé dessus doit rester lisible.
function mix(seat, background, share) {
  const channel = (hex, i) => parseInt(hex.slice(i, i + 2), 16);
  return `#${[1, 3, 5]
    .map((i) => Math.round(channel(seat, i) * share + channel(background, i) * (1 - share)).toString(16).padStart(2, '0'))
    .join('')}`;
}

const zoneThemes = { jour: 'light', nuit: 'nuit (jeu)' };
for (const [seatTheme, themeName] of Object.entries(zoneThemes)) {
  const roles = themes[themeName];
  console.log(`\n## Zones teintées des sièges, ${seatTheme}`);
  for (const [seat, [fill]] of Object.entries(seats[seatTheme].colors)) {
    const zones = ['bg', 'surface'].map((role) => mix(fill, roles[role], 0.2));
    for (const fg of ['text', 'text-muted']) {
      const ratio = Math.min(...zones.map((zone) => contrastRatio(roles[fg], zone)));
      const label = `${fg} sur la zone ${seat}`;
      seatChecks += 1;
      const ok = ratio >= 4.5;
      if (!ok) failures += 1;
      if (ratio < lowest.ratio) lowest = { ratio, label: `${seatTheme} : ${label}` };
      console.log(`${ok ? 'OK' : 'ÉCHEC'}  ${label} : ${ratio.toFixed(2)}:1 (minimum 4.5:1)`);
    }
  }
}

console.log(`\n${pairs.length * Object.keys(themes).length + seatChecks} couples vérifiés, ${failures} échec(s).`);
console.log(`Couple le plus juste : ${lowest.label} (${lowest.ratio.toFixed(2)}:1)`);
process.exitCode = failures > 0 ? 1 : 0;
