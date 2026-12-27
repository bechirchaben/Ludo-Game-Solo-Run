/**
 * Vérifications du DOM virtuel dans un vrai navigateur, avec un vrai MutationObserver.
 * Complète les tests Node (faux DOM) : focus réel, CSP réelle, analyseur HTML réel.
 * Les résultats sont écrits par textContent, sans passer par le code vérifié.
 */
import { Component, HttpClient, Router, T, configure, h, render } from '../../src/index.js';

const stage = document.getElementById('stage');
const results = [];

/** Mutations observées pendant `work`, lues de façon synchrone (takeRecords). */
function observe(target, work) {
  const observer = new MutationObserver(() => {});
  observer.observe(target, { subtree: true, childList: true, attributes: true, characterData: true });
  work();
  const records = observer.takeRecords();
  observer.disconnect();
  return records;
}

function check(id, label, run) {
  const container = document.createElement('div');
  stage.appendChild(container);
  try {
    const problem = run(container);
    results.push({ id, label, ok: problem === null, detail: problem ?? '' });
  } catch (error) {
    results.push({ id, label, ok: false, detail: `exception : ${error.message}` });
  }
}

const list = (keys) => h('ul', null, keys.map((key) => h('li', { key }, h('button', { type: 'button' }, key))));

// innerHTML et outerHTML sont piégés pendant toutes les vérifications : le framework ne doit jamais les écrire.
const trapped = ['innerHTML', 'outerHTML'].map((name) => [name, Object.getOwnPropertyDescriptor(Element.prototype, name)]);
for (const [name, descriptor] of trapped) {
  Object.defineProperty(Element.prototype, name, {
    configurable: true,
    get: descriptor.get,
    set() { throw new Error(`${name} écrit par le framework`); },
  });
}

check('JS-VDOM-04', 'un texte modifié : une seule mutation, sur ce nœud texte', (container) => {
  const view = (title) => h('section', null, h('h2', null, title), h('p', null, 'Fixe'));
  render(view('Avant'), container);
  const paragraph = container.querySelector('p');
  const records = observe(container, () => render(view('Après'), container));
  if (records.length !== 1 || records[0].type !== 'characterData') return `${records.length} mutation(s) : ${records.map((r) => r.type).join(', ')}`;
  if (container.querySelector('p') !== paragraph) return 'le paragraphe inchangé a été recréé';
  return null;
});

check('JS-VDOM-04', 'liste à clés : le dernier passe en tête sans recréation ni perte du focus', (container) => {
  render(list(['A', 'B', 'C', 'D']), container);
  const before = [...container.querySelectorAll('li')];
  const focused = before[1].querySelector('button');
  focused.focus();
  const records = observe(container, () => render(list(['D', 'A', 'B', 'C']), container));
  const after = [...container.querySelectorAll('li')];
  if (after.map((li) => li.textContent).join('') !== 'DABC') return `ordre : ${after.map((li) => li.textContent).join('')}`;
  if (!after.every((li) => before.includes(li))) return 'un élément a été recréé';
  const touched = new Set(records.flatMap((r) => [...r.addedNodes, ...r.removedNodes]));
  if (touched.size !== 1 || !touched.has(before[3])) return `nœuds touchés : ${touched.size}`;
  if (document.activeElement !== focused) return 'le focus a été perdu';
  return null;
});

check('JS-VDOM-04', 'gestionnaire remplacé : le courant est appelé, aucune mutation', (container) => {
  const calls = [];
  render(h('button', { type: 'button', onClick: () => calls.push(1) }, 'Go'), container);
  const records = observe(container, () => render(h('button', { type: 'button', onClick: () => calls.push(2) }, 'Go'), container));
  container.querySelector('button').click();
  if (records.length !== 0) return `${records.length} mutation(s)`;
  if (calls.join() !== '2') return `appels : ${calls.join()}`;
  return null;
});

check('JS-VDOM-05', 'un texte hostile reste du texte : aucun élément créé, aucun script exécuté', (container) => {
  window.nyxInjected = false;
  const hostile = '<img src=x onerror="window.nyxInjected = true"><script>window.nyxInjected = true</script>';
  render(h('p', null, hostile), container);
  if (container.querySelector('img, script') !== null) return 'un élément a été interprété';
  if (container.textContent !== hostile) return 'le texte affiché diffère';
  return null;
});

check('JS-VDOM-05', 'style : propriétés personnalisées appliquées par element.style malgré la CSP', (container) => {
  render(h('div', { style: { '--nyx-col': 3 } }), container);
  const value = getComputedStyle(container.firstChild).getPropertyValue('--nyx-col').trim();
  if (value !== '3') return `valeur calculée : « ${value} »`;
  if (container.firstChild.hasAttribute('style') && container.firstChild.getAttribute('style') !== '--nyx-col: 3;') return 'attribut style inattendu';
  return null;
});

check('CSP', 'la page est bien servie avec style-src \'self\' : un attribut style écrit en texte est bloqué', (container) => {
  const probe = document.createElement('span');
  container.appendChild(probe);
  probe.setAttribute('style', 'display: none');
  return getComputedStyle(probe).display === 'none' ? 'CSP absente : servir la page avec l\'en-tête de nginx' : null;
});

for (const [name, descriptor] of trapped) Object.defineProperty(Element.prototype, name, descriptor);

// Composants (S1-10) avec les vrais queueMicrotask et setInterval du navigateur.
{
  const container = document.createElement('div');
  stage.appendChild(container);
  let renders = 0;
  let ticks = 0;
  let instance = null;
  class Ticker extends Component {
    state = { n: 0 };

    onMount() {
      instance = this;
      this.every(10, () => {
        ticks += 1;
      });
    }

    render() {
      renders += 1;
      return h('output', null, this.state.n);
    }
  }
  render(h(Ticker), container);
  instance.setState({ n: 1 });
  instance.setState({ n: instance.state.n + 1 });
  await Promise.resolve();
  const batched = renders === 2 && container.textContent === '2';
  results.push({ id: 'JS-COMP-02', label: 'deux setState : un seul rendu, après la microtâche', ok: batched, detail: batched ? '' : `${renders} rendu(s), « ${container.textContent} »` });

  await new Promise((resolve) => setTimeout(resolve, 60));
  render(null, container);
  const ticksAtUnmount = ticks;
  await new Promise((resolve) => setTimeout(resolve, 60));
  const stopped = ticksAtUnmount > 0 && ticks === ticksAtUnmount;
  results.push({ id: 'JS-COMP-03', label: 'setInterval réel arrêté au démontage', ok: stopped, detail: stopped ? '' : `${ticksAtUnmount} puis ${ticks} tic(s)` });
}

// Routeur (S1-11) avec la vraie History API : clic sur un lien, focus, titre, précédent.
{
  const container = document.createElement('div');
  stage.appendChild(container);
  const start = location.pathname;
  const zone = start.replace(/[^/]*$/, 'zone/:id');
  class Home extends Component {
    render() {
      return h('section', null, h('h1', null, 'Départ'), h('a', { href: zone.replace(':id', '7') }, 'Aller en zone 7'));
    }
  }
  class Zone extends Component {
    render() {
      return h('section', null, h('h1', null, `Zone ${this.props.params.id}`));
    }
  }
  const router = new Router({
    appName: 'Démo',
    routes: [
      { path: start, view: Home, title: 'Départ' },
      { path: zone, view: Zone, title: (match) => `Zone ${match.params.id}` },
    ],
  });
  router.start(container);
  const entries = history.length;
  container.querySelector('a').click();
  const h1 = container.querySelector('h1');
  const forward = location.pathname.endsWith('/zone/7') && history.length === entries + 1
    && h1?.textContent === 'Zone 7' && document.activeElement === h1 && h1.getAttribute('tabindex') === '-1'
    && document.title === 'Zone 7 – Démo';
  results.push({ id: 'JS-ROUT-02', label: 'clic sur un lien : nouvelle entrée sans rechargement, focus sur le h1, titre mis à jour', ok: forward, detail: forward ? '' : `${location.pathname}, ${history.length - entries} entrée(s), focus sur ${document.activeElement?.localName}, titre « ${document.title} »` });

  await new Promise((resolve) => {
    window.addEventListener('popstate', () => setTimeout(resolve, 0), { once: true });
    history.back();
  });
  const back = container.querySelector('h1');
  const returned = location.pathname === start && back?.textContent === 'Départ' && document.activeElement === back;
  results.push({ id: 'JS-ROUT-04', label: 'précédent : la vue de départ revient et reçoit le focus', ok: returned, detail: returned ? '' : `${location.pathname}, « ${back?.textContent} », focus sur ${document.activeElement?.localName}` });
  router.stop();
}

// Client HTTP (S1-12) avec le vrai fetch du navigateur, sous la CSP (connect-src 'self').
{
  const base = location.pathname.replace(/\/[^/]*$/, '');
  const http = new HttpClient({ baseUrl: base, maxAttempts: 1 });
  let detail = '';
  try {
    const data = await http.get('/reponse.json');
    detail = JSON.stringify(data) === '{"items":[1,2,3]}' ? '' : `reçu ${JSON.stringify(data)}`;
  } catch (error) {
    detail = `${error.name} ${error.code ?? ''} ${error.message}`;
  }
  results.push({ id: 'JS-HTTP-01', label: 'vrai fetch : réponse JSON lue', ok: detail === '', detail });

  let missing = null;
  try {
    await http.get('/absent.json');
  } catch (error) {
    missing = error;
  }
  const notFound = missing?.name === 'HttpError' && missing.status === 404 && missing.code === 'HTTP_404';
  results.push({ id: 'JS-HTTP-01', label: 'vrai fetch : 404 transformé en HttpError', ok: notFound, detail: notFound ? '' : `${missing?.name} ${missing?.status} ${missing?.code}` });

  const controller = new AbortController();
  const pending = http.get('/reponse.json', { signal: controller.signal });
  controller.abort();
  let cancelled = null;
  try {
    await pending;
  } catch (error) {
    cancelled = error;
  }
  const abortedOk = cancelled?.code === 'ABORTED';
  results.push({ id: 'JS-HTTP-02', label: 'vrai AbortController : requête annulée (ABORTED)', ok: abortedOk, detail: abortedOk ? '' : `${cancelled?.name} ${cancelled?.code}` });
}

// type_checker (S1-13) en mode développement, avec les vrais objets du navigateur.
{
  configure({ dev: true, warn: () => {} });
  class Plain extends Component {
    render() {
      return h('p', null, 'ok');
    }
  }
  let detail = '';
  try {
    new Router({ window, routes: [{ path: '/', view: Plain, title: 'Accueil' }] });
    new HttpClient({ baseUrl: '/api' });
  } catch (error) {
    detail = error.message;
  }
  results.push({ id: 'JS-TYPE-03', label: 'vraie fenêtre et fetch du navigateur acceptés par les options vérifiées', ok: detail === '', detail });

  class Gauge extends Component {
    static props = { value: T.number };

    render() {
      return h('meter', { value: this.props.value });
    }
  }
  const container = document.createElement('div');
  stage.appendChild(container);
  let message = '';
  try {
    render(h(Gauge, { value: '3' }), container);
  } catch (error) {
    message = error.message;
  }
  const expected = '[nyx] <Gauge> prop "value" : nombre attendu, reçu "3" (chaîne)';
  results.push({ id: 'JS-TYPE-02', label: 'props fautives refusées, avec le composant et la prop', ok: message === expected, detail: message === expected ? '' : `« ${message} »` });
  configure({ dev: false, warn: null });
}

// L'onerror d'une image injectée serait asynchrone : on attend un peu avant de conclure.
setTimeout(() => {
  if (window.nyxInjected) results.push({ id: 'JS-VDOM-05', label: 'aucun script injecté exécuté', ok: false, detail: 'script exécuté' });
  const list = document.getElementById('results');
  for (const result of results) {
    const item = document.createElement('li');
    item.textContent = `${result.ok ? 'RÉUSSI' : 'ÉCHEC'} · ${result.id} · ${result.label}${result.detail === '' ? '' : ` (${result.detail})`}`;
    list.appendChild(item);
  }
  const passed = results.filter((result) => result.ok).length;
  const summary = `${passed}/${results.length} vérifications réussies`;
  document.getElementById('summary').textContent = summary;
  document.title = `nyx-js : ${summary}`;
  document.documentElement.dataset.result = passed === results.length ? 'ok' : 'echec';
}, 300);
