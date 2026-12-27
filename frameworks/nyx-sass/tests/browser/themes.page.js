/**
 * Vérifications de nyx-sass dans un vrai navigateur (S1-14) : ordre de priorité des thèmes,
 * thèmes locaux, contraste élevé, couleurs forcées et mouvement réduit.
 * Les valeurs attendues sont déduites de matchMedia : la même page se vérifie elle-même
 * sous toutes les combinaisons de préférences. Résultats écrits par textContent.
 */
const colors = {
  light: { text: '#181B22', border: '#D9DDE4', borderStrong: '#687080' },
  dark: { text: '#F6F7F9', border: '#3A404B', borderStrong: '#8D95A3' },
};
const media = (query) => window.matchMedia(query).matches;
const prefs = {
  dark: media('(prefers-color-scheme: dark)'),
  contrast: media('(prefers-contrast: more)'),
  forced: media('(forced-colors: active)'),
  reduced: media('(prefers-reduced-motion: reduce)'),
};

// Choix simulé de l'utilisateur, posé sur <html> comme le fera nyx-js.
const chosen = new URLSearchParams(location.search).get('racine');
if (chosen === 'light' || chosen === 'dark') document.documentElement.dataset.nyxTheme = chosen;

const rootTheme = chosen ?? (prefs.dark ? 'dark' : 'light');
const read = (element, property) => getComputedStyle(element).getPropertyValue(property).trim();
const same = (a, b) => a.toLowerCase() === b.toLowerCase();
const results = [];

function check(id, label, run) {
  try {
    const problem = run();
    results.push({ id, label, ok: problem === '', detail: problem });
  } catch (error) {
    results.push({ id, label, ok: false, detail: `exception : ${error.message}` });
  }
}

const zones = [
  ['racine', document.documentElement, rootTheme],
  ['zone sombre', document.getElementById('zone-dark'), 'dark'],
  ['zone claire', document.getElementById('zone-light'), 'light'],
];

check('SASS-NAV-01', `thème de la racine : ${rootTheme} (data-nyx-theme, puis système, puis clair)`, () => {
  const text = read(document.documentElement, '--nyx-color-text');
  const scheme = getComputedStyle(document.documentElement).colorScheme;
  if (!same(text, colors[rootTheme].text)) return `--nyx-color-text vaut ${text}`;
  // En couleurs forcées, le navigateur impose « light dark » : la palette du système s'applique.
  if (prefs.forced) return '';
  return scheme === rootTheme ? '' : `color-scheme vaut ${scheme}`;
});

check('SASS-NAV-02', 'thèmes locaux : une zone garde son thème quel que soit celui de la page', () => {
  const problems = zones.slice(1).flatMap(([name, element, theme]) => {
    const text = read(element, '--nyx-color-text');
    return same(text, colors[theme].text) ? [] : [`${name} : ${text}`];
  });
  return problems.join(' ; ');
});

// Le texte sans couleur propre hérite de la couleur calculée : la zone doit la redéclarer.
const rgb = (hex) => `rgb(${[1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16)).join(', ')})`;
check('SASS-NAV-07', 'thèmes locaux : le texte simple d\'une zone prend la couleur de son thème', () => {
  if (prefs.forced) return '';
  const problems = zones.slice(1).flatMap(([name, element, theme]) => {
    const color = getComputedStyle(element.querySelector('.plain')).color;
    return color === rgb(colors[theme].text) ? [] : [`${name} : ${color}`];
  });
  return problems.join(' ; ');
});

check('SASS-NAV-03', `contraste élevé ${prefs.contrast ? 'demandé : bordures renforcées partout' : 'non demandé : bordures normales'}`, () => {
  const problems = zones.flatMap(([name, element, theme]) => {
    const expected = prefs.contrast ? colors[theme].borderStrong : colors[theme].border;
    const border = read(element, '--nyx-color-border');
    return same(border, expected) ? [] : [`${name} : ${border} au lieu de ${expected}`];
  });
  return problems.join(' ; ');
});

check('SASS-NAV-04', `couleurs forcées ${prefs.forced ? 'actives : ombres retirées partout' : 'inactives : ombres présentes'}`, () => {
  const problems = zones.flatMap(([name, element]) => {
    const shadow = read(element, '--nyx-shadow-md');
    return (shadow === 'none') === prefs.forced ? [] : [`${name} : ${shadow}`];
  });
  return problems.join(' ; ');
});

check('SASS-NAV-05', `mouvement réduit ${prefs.reduced ? 'demandé : transitions quasi nulles' : 'non demandé : transitions conservées'}`, () => {
  const duration = parseFloat(getComputedStyle(document.getElementById('motion')).transitionDuration);
  return (duration < 0.001) === prefs.reduced ? '' : `durée ${duration}s`;
});

check('SASS-NAV-06', 'utilitaires et grille : margin-block-start de 1rem, trois colonnes', () => {
  const margin = getComputedStyle(document.getElementById('motion')).marginBlockStart;
  const tracks = getComputedStyle(document.getElementById('grid')).gridTemplateColumns.split(' ').length;
  if (margin !== `${parseFloat(getComputedStyle(document.documentElement).fontSize)}px`) return `marge ${margin}`;
  return tracks === 3 ? '' : `${tracks} colonne(s)`;
});

const list = document.getElementById('results');
for (const result of results) {
  const item = document.createElement('li');
  item.textContent = `${result.ok ? 'OK' : 'ÉCHEC'} · ${result.id} · ${result.label}${result.detail ? ` (${result.detail})` : ''}`;
  list.appendChild(item);
}
const active = Object.entries({ sombre: prefs.dark, 'contraste élevé': prefs.contrast, 'couleurs forcées': prefs.forced, 'mouvement réduit': prefs.reduced })
  .filter(([, on]) => on).map(([name]) => name);
document.getElementById('preferences').textContent = `Préférences du système : ${active.join(', ') || 'aucune'}${chosen ? ` ; choix simulé : ${chosen}` : ''}.`;
const passed = results.filter((result) => result.ok).length;
const summary = `${passed}/${results.length} vérifications réussies`;
document.getElementById('summary').textContent = summary;
document.title = `nyx-sass : ${summary}`;
document.documentElement.dataset.result = passed === results.length ? 'ok' : 'echec';
