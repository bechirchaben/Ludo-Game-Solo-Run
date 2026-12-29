/**
 * Galerie et vérifications des composants dans un vrai navigateur (S2-10) : ce que Node ne voit
 * pas. <dialog> modal et focus, `hidden` face aux styles, tailles de cible, débordement,
 * couleurs forcées. Résultats écrits par textContent.
 */
import { Component, Countdown, Disclosure, Modal, Tabs, Toaster, h, render } from '../../src/index.js';

const params = new URLSearchParams(location.search);
const chosen = params.get('racine');
if (chosen === 'light' || chosen === 'dark') document.documentElement.dataset.nyxTheme = chosen;

const button = (label, modifiers = '', props = {}) => h('button', { type: 'button', class: `nyx-button ${modifiers}`.trim(), ...props }, label);
const section = (title, ...children) => h('section', { key: title }, h('h2', null, title), ...children);
const cluster = (...children) => h('div', { class: 'nyx-o-cluster' }, ...children);
const TONES = ['info', 'success', 'warning', 'danger'];

const buttons = () => section('Bouton',
  cluster(button('Neutre'), button('Principal', 'nyx-button--primary'), button('Secondaire', 'nyx-button--secondary'), button('Discret', 'nyx-button--ghost'), button('Danger', 'nyx-button--danger')),
  cluster(button('Petit', 'nyx-button--sm', { id: 'small' }), button('Grand', 'nyx-button--lg'), button('✓ Prêt', '', { 'aria-pressed': 'true' }), button('Désactivé', '', { disabled: true }), button('Inactif', 'nyx-button--primary', { 'aria-disabled': 'true' })),
  cluster(button('Enregistrer', 'nyx-button--primary', { id: 'idle' }), button('Enregistrer', 'nyx-button--primary is-loading', { id: 'loading', 'aria-busy': 'true' }), button('×', 'nyx-button--icon', { 'aria-label': 'Fermer' })),
  button('Pleine largeur', 'nyx-button--block'));

const fields = () => section('Champ',
  h('div', { class: 'nyx-field' },
    h('label', { class: 'nyx-field__label', for: 'mail' }, 'Adresse e-mail'),
    h('input', { class: 'nyx-field__input', id: 'mail', value: 'adresse', 'aria-invalid': 'true', 'aria-describedby': 'mail-erreur' }),
    h('p', { class: 'nyx-field__error', id: 'mail-erreur' }, 'Écrivez une adresse complète, par exemple nom@exemple.fr.')),
  h('div', { class: 'nyx-field nyx-field--inline' },
    h('label', { class: 'nyx-field__label', for: 'code' }, 'Code d\'accès'),
    h('input', { class: 'nyx-field__input', id: 'code' }), button('Valider'),
    h('p', { class: 'nyx-field__help' }, 'Six lettres ou chiffres.')),
  h('div', { class: 'nyx-field' },
    h('label', { class: 'nyx-field__label', for: 'texte' }, 'Message'),
    h('textarea', { class: 'nyx-field__input nyx-field__input--multiline', id: 'texte' }),
    h('p', { class: 'nyx-field__counter' }, '12 / 280')),
  h('div', { class: 'nyx-field nyx-field--check' },
    h('input', { class: 'nyx-field__input', id: 'ok', type: 'checkbox', checked: true }),
    h('label', { class: 'nyx-field__label', for: 'ok' }, 'J\'accepte les conditions')));

const choice = (variant, name, labels) => h('fieldset', { key: name, class: `nyx-choice nyx-choice--${variant}` },
  h('legend', { class: 'nyx-choice__legend' }, `Choix ${name}`),
  h('div', { class: 'nyx-choice__options' }, labels.map((label, i) => h('label', { key: label, class: 'nyx-choice__option' },
    h('input', { class: 'nyx-choice__input', type: 'radio', name, checked: i === 0, disabled: label === 'Indisponible' }),
    h('span', { class: 'nyx-choice__label' }, label),
    h('span', { class: 'nyx-choice__check', 'aria-hidden': 'true' }, '✓')))));

const gallery = () => [
  buttons(),
  fields(),
  section('Groupe de choix', choice('segmented', 'segmenté', ['Clair', 'Sombre', 'Système']), choice('list', 'en liste', ['Première option', 'Indisponible']), choice('visual', 'visuel', ['Renard', 'Hibou'])),
  section('Tuile',
    h('div', { class: 'nyx-tile' }, 'Tuile simple'),
    h('button', { type: 'button', class: 'nyx-tile nyx-tile--interactive' }, 'Tuile interactive'),
    h('button', { type: 'button', class: 'nyx-tile nyx-tile--interactive', 'aria-pressed': 'true' }, '✓ Tuile choisie'),
    h('div', { class: 'nyx-tile nyx-tile--muted' }, 'Tuile atténuée')),
  section('Bandeau', TONES.map((tone) => h('div', { key: tone, class: `nyx-banner nyx-banner--${tone}` },
    h('span', { class: 'nyx-banner__icon', 'aria-hidden': 'true' }, '●'), h('p', { class: 'nyx-banner__text' }, `Bandeau ${tone} : une information durable.`)))),
  section('Pastille et avatar',
    cluster(h('span', { class: 'nyx-badge' }, 'Hôte'), h('span', { class: 'nyx-badge nyx-badge--neutral' }, 'Neutre'), TONES.map((tone) => h('span', { key: tone, class: `nyx-badge nyx-badge--${tone}` }, tone)), h('span', { class: 'nyx-badge nyx-badge--count nyx-badge--neutral' }, '4')),
    cluster(['sm', 'md', 'lg'].map((size) => h('span', { key: size, class: `nyx-avatar nyx-avatar--${size}`, 'aria-hidden': 'true' }, 'R')), h('span', { class: 'nyx-avatar is-offline', 'aria-hidden': 'true' }, 'C'), h('span', { class: 'nyx-badge nyx-badge--neutral' }, 'Absent'))),
  section('Liste', h('ul', { class: 'nyx-list nyx-list--divided nyx-list--interactive', role: 'list' },
    h('li', { class: 'nyx-list__item' }, 'Premier élément', button('Ouvrir', 'nyx-button--sm')),
    h('li', { class: 'nyx-list__item', 'aria-current': 'true' }, 'Élément courant (vous)'),
    h('li', { class: 'nyx-list__item' }, 'Dernier élément'))),
  section('Tableau', h('div', { class: 'nyx-table-scroll', role: 'region', 'aria-label': 'Classement', tabindex: '0' },
    h('table', { class: 'nyx-table nyx-table--striped' },
      h('caption', { class: 'nyx-table__caption' }, 'Classement'),
      h('thead', null, h('tr', null,
        h('th', { class: 'nyx-table__head', scope: 'col' }, 'Nom'),
        h('th', { class: 'nyx-table__head', scope: 'col', 'aria-sort': 'descending' }, h('button', { type: 'button', class: 'nyx-table__sort' }, 'Points')),
        h('th', { class: 'nyx-table__head', scope: 'col', 'aria-sort': 'none' }, h('button', { type: 'button', class: 'nyx-table__sort' }, 'Durée')))),
      h('tbody', null, [['Alix', 12, '14 min'], ['Billie', 9, '22 min'], ['Camille (vous)', 7, '9 min']].map(([name, points, time], i) => h('tr', { key: name, class: 'nyx-table__row', 'aria-current': i === 2 ? 'true' : null },
        h('th', { class: 'nyx-table__cell', scope: 'row' }, name), h('td', { class: 'nyx-table__cell nyx-table__cell--number' }, String(points)), h('td', { class: 'nyx-table__cell nyx-table__cell--number' }, time))))))),
  section('Panneau',
    h(Disclosure, { id: 'aide', title: 'Aide', level: 3, open: true }, 'Contenu visible du panneau.'),
    h(Disclosure, { id: 'details', title: 'Détails', level: 3 }, 'Contenu replié.'),
    h('div', { class: 'side' }, h('section', { class: 'nyx-panel nyx-panel--side' }, h('h3', { class: 'nyx-panel__title' }, 'Colonne latérale'), h('div', { class: 'nyx-panel__content' }, 'Toute la hauteur, un seul trait.')))),
];

const deadline = Date.now() + 25000;
let page = null;

class Page extends Component {
  constructor(props) {
    super(props);
    page = this;
    this.state = {
      open: false, closed: 0,
      toasts: [{ id: 1, text: 'Profil enregistré.', type: 'success' }, { id: 2, title: 'Copie impossible', text: 'Notez le code affiché.', type: 'danger' }],
    };
  }

  render() {
    const { open, toasts } = this.state;
    const close = () => this.setState({ open: false });
    return h('div', { class: 'gallery' },
      ...gallery(),
      section('Onglets', h(Tabs, { id: 'demo', label: 'Démonstration', tabs: [
        { id: 'un', label: 'Historique', content: 'Panneau de l\'historique' },
        { id: 'deux', label: 'Messages', extra: h('span', { class: 'nyx-badge nyx-badge--count' }, '3'), content: 'Panneau des messages' },
      ] })),
      section('Compte à rebours',
        h(Countdown, { deadline, total: 30, label: 'Temps restant', shape: 'ring' }),
        h(Countdown, { deadline: deadline - 17000, total: 30, label: 'Temps presque écoulé', shape: 'bar' })),
      section('Fenêtre modale', button('Ouvrir la fenêtre', '', { id: 'open', onClick: () => this.setState({ open: true }) }),
        h(Modal, { id: 'fenetre', title: 'Quitter la page ?', size: 'sm', open, onClose: () => this.setState({ open: false, closed: this.state.closed + 1 }), actions: [button('Rester', '', { id: 'stay', onClick: close }), button('Quitter', 'nyx-button--danger')] }, 'Les modifications non enregistrées seront perdues.')),
      h(Toaster, { key: 'toasts', toasts, duration: 600000, onDismiss: (id) => this.setState({ toasts: this.state.toasts.filter((toast) => toast.id !== id) }) }));
  }
}

render(h(Page), document.getElementById('stage'));

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
const $ = (selector) => document.querySelector(selector);
const $$ = (selector) => [...document.querySelectorAll(selector)];
const css = (element, property, pseudo) => getComputedStyle(element, pseudo).getPropertyValue(property);
const shown = (element) => element.getClientRects().length > 0;
const forced = matchMedia('(forced-colors: active)').matches;
const results = [];

async function check(id, label, run) {
  try {
    const problem = await run();
    results.push({ id, label, ok: !problem, detail: problem });
  } catch (error) {
    results.push({ id, label, ok: false, detail: `exception : ${error.message}` });
  }
}

await wait(400);

await check('JS-UI-NAV-01', 'rien ne déborde de la page en largeur', () => {
  const { scrollWidth, clientWidth } = document.documentElement;
  if (scrollWidth <= clientWidth) return '';
  const wide = $$('#stage *').filter((element) => element.getBoundingClientRect().right > clientWidth + 1 && !element.closest('.nyx-table-scroll'));
  return `${scrollWidth} pour ${clientWidth} : ${wide.slice(0, 3).map((element) => element.className).join(', ')}`;
});

await check('JS-UI-NAV-02', 'cibles d\'au moins 44 sur 44 (2.75rem) ; petit bouton : zone agrandie', () => {
  const small = $$('.nyx-button:not(.nyx-button--sm), .nyx-choice__option, .nyx-tabs__tab, .nyx-panel__toggle, .nyx-table__sort, .nyx-tile--interactive, .nyx-field--check .nyx-field__label')
    .filter((element) => shown(element) && element.getBoundingClientRect().height < 43.9)
    .map((element) => `${element.className} ${element.getBoundingClientRect().height}`);
  if (parseFloat(css($('#small'), 'height', '::after')) < 43.9) small.push('petit bouton');
  return small.join(' ; ');
});

await check('JS-UI-NAV-03', 'le contenu masqué par hidden l\'est vraiment (onglet, panneau), la fenêtre fermée aussi', () => {
  const problems = [];
  if (shown($('#demo-panneau-deux')) || !shown($('#demo-panneau-un'))) problems.push('onglets');
  if (shown($('#details-contenu')) || !shown($('#aide-contenu'))) problems.push('panneaux');
  if (shown($('#fenetre'))) problems.push('fenêtre fermée visible');
  return problems.join(' ; ');
});

await check('JS-UI-NAV-04', 'fenêtre : modale, focus sur la première action, retour au bouton qui l\'a ouverte', async () => {
  $('#open').focus();
  $('#open').click();
  await wait(50);
  if (!$('#fenetre').matches(':modal')) return 'pas modale';
  if (document.activeElement !== $('#stay')) return `focus sur ${document.activeElement.id || document.activeElement.tagName}`;
  $('#stay').click();
  await wait(50);
  if ($('#fenetre').open) return 'encore ouverte';
  if (document.activeElement !== $('#open')) return `focus rendu à ${document.activeElement.id || document.activeElement.tagName}`;
  return page.state.closed === 0 ? '' : 'onClose appelé pour une fermeture du parent';
});

await check('JS-UI-NAV-05', 'fermeture par le navigateur (Échap) : onClose appelé une fois, réouverture possible', async () => {
  $('#open').click();
  await wait(50);
  $('#fenetre').close();
  await wait(50);
  if (page.state.closed !== 1 || page.state.open) return `closed ${page.state.closed}, open ${page.state.open}`;
  $('#open').click();
  await wait(50);
  const reopened = $('#fenetre').open;
  $('#stay').click();
  await wait(50);
  return reopened ? '' : 'ne se rouvre pas';
});

await check('JS-UI-NAV-06', 'onglets : clic et flèche changent le panneau visible et déplacent le focus', async () => {
  $('#demo-onglet-deux').click();
  await wait(30);
  if (!shown($('#demo-panneau-deux'))) return 'clic sans effet';
  $('#demo-onglet-deux').dispatchEvent(Object.assign(new Event('keydown', { bubbles: true, cancelable: true }), { key: 'ArrowLeft' }));
  await wait(30);
  return shown($('#demo-panneau-un')) && document.activeElement === $('#demo-onglet-un') ? '' : 'flèche sans effet';
});

await check('JS-UI-NAV-07', 'chargement : même largeur, texte caché à l\'œil mais présent', () => {
  const [idle, loading] = [$('#idle'), $('#loading')];
  if (Math.abs(idle.offsetWidth - loading.offsetWidth) > 1) return `${idle.offsetWidth} puis ${loading.offsetWidth}`;
  if (loading.textContent !== 'Enregistrer') return 'texte absent';
  const spinner = css(loading, 'content', '::before');
  if ((spinner === 'none') !== forced) return `indicateur : ${spinner}`;
  const hidden = css(loading, 'color') === 'rgba(0, 0, 0, 0)';
  return hidden === !forced ? '' : 'texte et indicateur invisibles ensemble, ou visibles ensemble';
});

await check('JS-UI-NAV-08', 'onglet actif distingué de l\'autre, même en couleurs forcées', () => {
  const [first, second] = $$('.nyx-tabs__tab').map((tab) => css(tab, 'border-bottom-color'));
  return first !== second ? '' : `deux fois ${first}`;
});

await check('JS-UI-NAV-09', 'jauge : la part restante est appliquée malgré la CSP', () => {
  const ratio = Number(css($('.nyx-countdown__gauge'), '--nyx-countdown-ratio'));
  return ratio > 0.5 && ratio < 0.9 ? '' : `vaut ${ratio}`;
});

await check('JS-UI-NAV-10', 'notifications : au-dessus de la page, région live, bouton « Fermer »', async () => {
  const stack = $('.nyx-toaster');
  if (css(stack, 'position') !== 'fixed' || stack.getAttribute('role') !== 'status') return 'position ou rôle';
  const close = $$('.nyx-toast .nyx-button')[0];
  const box = close.getBoundingClientRect();
  if (!close.contains(document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2))) return 'bouton recouvert';
  close.click();
  await wait(30);
  const left = $$('.nyx-toast').length;
  page.setState({ toasts: [{ id: 3, text: 'Profil enregistré.', type: 'success' }, ...page.state.toasts] });
  return left === 1 ? '' : `${left} message(s)`;
});

document.activeElement?.blur();
if (params.get('ouvert') === 'modal') page.setState({ open: true });
for (const { id, label, ok, detail } of results) {
  const item = document.createElement('li');
  item.textContent = `${ok ? 'OK' : 'ÉCHEC'} ${id} : ${label}${detail ? ` (${detail})` : ''}`;
  document.getElementById('results').append(item);
}
const failed = results.filter((result) => !result.ok).length;
document.getElementById('summary').textContent = `${results.length - failed}/${results.length} vérifications réussies.`;
document.documentElement.dataset.result = failed === 0 ? 'ok' : 'echec';
