// Vérifie les contrastes WCAG 2.2 des tokens de couleur de nyx-sass et de la charte du jeu.
// Usage : node scripts/contraste-tokens.mjs
// Code de sortie 1 si au moins un couple est sous le seuil (utilisable en CI).
// Les valeurs doivent rester identiques à docs/architecture/nyx-sass.md § 4.1 et à
// docs/maquettes/charte.md (puis aux fichiers SASS quand ils seront écrits, S1-14 et S2-10).

const palette = {
  n0: '#FFFFFF', n50: '#F6F7F9', n100: '#ECEEF2', n200: '#D9DDE4', n300: '#BCC2CD',
  n400: '#8D95A3', n500: '#687080', n600: '#4E5563', n700: '#3A404B', n800: '#262A33',
  n900: '#181B22', n950: '#0F1116',
  p50: '#E8F4F8', p300: '#6FB5CE', p400: '#3F9AB9', p600: '#176A88', p700: '#12556D', p800: '#0D3F51',
  s100: '#DDF3E4', s400: '#5CC27F', s600: '#1E7B3C', s900: '#12301D',
  w100: '#FFF1D6', w400: '#F0B44C', w700: '#8A5300', w900: '#3A2A0B',
  d100: '#FBE3E1', d400: '#F07B70', d600: '#B42318', d900: '#3D1715',
  i100: '#E1ECFB', i400: '#7AA9EE', i600: '#1F5FB8', i900: '#14284A',
  // Thème « nuit » du jeu (charte § 3.3) : encre violette et néons.
  q0: '#0B0D1C', q1: '#141833', q2: '#1C2247', q3: '#2C335E', q4: '#7A82B8', q5: '#AEB4DA', q6: '#EEF0FF',
  c3: '#8BE9F8', c4: '#3FD5F0', c8: '#0E3A4A', m4: '#F0A6FF',
};

const themes = {
  light: {
    bg: 'n50', surface: 'n0', 'surface-raised': 'n0', 'surface-sunken': 'n100',
    text: 'n900', 'text-muted': 'n600', 'text-inverse': 'n0',
    border: 'n200', 'border-strong': 'n500',
    primary: 'p600', 'primary-hover': 'p700', 'on-primary': 'n0', 'primary-soft': 'p50', focus: 'p700',
    success: 's600', 'success-soft': 's100', warning: 'w700', 'warning-soft': 'w100',
    danger: 'd600', 'danger-soft': 'd100', info: 'i600', 'info-soft': 'i100',
    'disabled-bg': 'n100', 'disabled-text': 'n500',
  },
  dark: {
    bg: 'n950', surface: 'n900', 'surface-raised': 'n800', 'surface-sunken': 'n950',
    text: 'n50', 'text-muted': 'n300', 'text-inverse': 'n950',
    border: 'n700', 'border-strong': 'n400',
    primary: 'p400', 'primary-hover': 'p300', 'on-primary': 'n950', 'primary-soft': 'p800', focus: 'p300',
    success: 's400', 'success-soft': 's900', warning: 'w400', 'warning-soft': 'w900',
    danger: 'd400', 'danger-soft': 'd900', info: 'i400', 'info-soft': 'i900',
    'disabled-bg': 'n800', 'disabled-text': 'n400',
  },
  // Rôles redéfinis sur la zone de jeu pendant la nuit (.ludo-game[data-ludo-cycle='night']).
  'nuit (jeu)': {
    bg: 'q0', surface: 'q1', 'surface-raised': 'q2', 'surface-sunken': 'q0',
    text: 'q6', 'text-muted': 'q5', 'text-inverse': 'q0',
    border: 'q3', 'border-strong': 'q4',
    primary: 'c4', 'primary-hover': 'c3', 'on-primary': 'q0', 'primary-soft': 'c8', focus: 'm4',
    success: 's400', 'success-soft': 's900', warning: 'w400', 'warning-soft': 'w900',
    danger: 'd400', 'danger-soft': 'd900', info: 'i400', 'info-soft': 'i900',
    'disabled-bg': 'q2', 'disabled-text': 'q4',
  },
};

// Couleurs des sièges (charte § 3.4) : [remplissage, lettre, contour] par thème, et fonds de case.
const seats = {
  jour: {
    cells: ['#FFFFFF', '#F6F7F9', '#ECEEF2'],
    outline: '#181B22',
    colors: { Rouge: ['#C24E00', '#FFFFFF'], Vert: ['#009E73', '#181B22'], Jaune: ['#F0E442', '#181B22'], Bleu: ['#0072B2', '#FFFFFF'] },
  },
  nuit: {
    cells: ['#0B0D1C', '#141833', '#1C2247'],
    outline: '#0B0D1C',
    colors: { Rouge: ['#FF8A4C', '#0B0D1C'], Vert: ['#3DDBA5', '#0B0D1C'], Jaune: ['#F2E25C', '#0B0D1C'], Bleu: ['#5CB3FF', '#0B0D1C'] },
  },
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
    const ratio = contrastRatio(palette[roles[fg]], palette[roles[bg]]);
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
    const zones = ['bg', 'surface'].map((role) => mix(fill, palette[roles[role]], 0.2));
    for (const fg of ['text', 'text-muted']) {
      const ratio = Math.min(...zones.map((zone) => contrastRatio(palette[roles[fg]], zone)));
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
