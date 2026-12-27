import { afterEach, beforeEach, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { Component, configure, createStore, h, render } from '../../src/index.js';
import { FakeDocument, serialize } from '../support/fake-dom.js';
import { installFakeTimers } from '../support/fake-timers.js';

let doc;
let root;

beforeEach(() => {
  doc = new FakeDocument();
  root = doc.createElement('div');
  doc.observe(root);
});

afterEach(() => configure({ dev: false, warn: null, onError: null }));

/** Laisse passer les microtâches : les rendus groupés ont alors eu lieu. */
async function settle() {
  for (let i = 0; i < 5; i += 1) await Promise.resolve();
}

/** Journal partagé des appels de cycle de vie. */
let journal;
beforeEach(() => {
  journal = [];
});

class Label extends Component {
  onMount() {
    journal.push(`mount ${this.props.text} (dans le DOM : ${root.textContent.includes(this.props.text)})`);
  }

  onUpdate(prevProps) {
    journal.push(`update ${prevProps.text} → ${this.props.text}`);
  }

  onUnmount() {
    journal.push(`unmount ${this.props.text}`);
  }

  render() {
    journal.push(`render ${this.props.text}`);
    return h('span', { class: 'nyx-label' }, this.props.text);
  }
}

describe('JS-COMP-01 : composants, props et cycle de vie', () => {
  test('montage : render(), DOM inséré, puis onMount ; les enfants arrivent dans props.children', () => {
    class Panel extends Component {
      onMount() {
        journal.push('mount panel');
      }

      render() {
        return h('section', null, h(Label, { text: 'titre' }), ...this.props.children);
      }
    }

    render(h(Panel, null, h('p', null, 'corps')), root);

    assert.equal(serialize(root), '<div><section><span class="nyx-label">titre</span><p>corps</p></section></div>');
    assert.deepEqual(journal, ['render titre', 'mount titre (dans le DOM : true)', 'mount panel']);
  });

  test('nouvelles props du parent : même instance, état local gardé, onUpdate(prevProps)', () => {
    let instance = null;
    class Counter extends Component {
      state = { clicks: 2 };

      constructor(props) {
        super(props);
        instance = this;
      }

      render() {
        return h('p', null, `${this.props.label} : ${this.state.clicks}`);
      }
    }

    render(h('div', null, h(Counter, { label: 'A' })), root);
    const kept = instance;
    const paragraph = root.firstChild.firstChild;
    render(h('div', null, h(Counter, { label: 'B' })), root);

    assert.equal(instance, kept);
    assert.equal(root.firstChild.firstChild, paragraph);
    assert.equal(paragraph.textContent, 'B : 2');
  });

  test('changement de classe à la même place : ancienne instance démontée, nouvelle montée', () => {
    class Other extends Component {
      onMount() {
        journal.push('mount other');
      }

      render() {
        return h('em', null, 'autre');
      }
    }

    render(h('div', null, h(Label, { text: 'a' })), root);
    journal.length = 0;
    render(h('div', null, h(Other)), root);

    assert.deepEqual(journal, ['unmount a', 'mount other']);
    assert.equal(serialize(root), '<div><div><em>autre</em></div></div>');
  });

  test('onUpdate reçoit les props précédentes ; shouldUpdate peut ignorer un rendu', () => {
    class Quiet extends Component {
      shouldUpdate(nextProps) {
        return nextProps.text !== 'ignoré';
      }

      render() {
        journal.push(`render ${this.props.text}`);
        return h('b', null, this.props.text);
      }
    }

    render(h(Label, { text: 'un' }), root);
    render(h(Label, { text: 'deux' }), root);
    render(h(Quiet, { text: 'x' }), root);
    render(h(Quiet, { text: 'ignoré' }), root);

    assert.deepEqual(journal.filter((line) => !line.startsWith('mount')), [
      'render un', 'render deux', 'update un → deux', 'unmount deux', 'render x',
    ]);
    assert.equal(serialize(root), '<div><b>x</b></div>');
  });

  test('liste de composants à clés réordonnée : instances et nœuds conservés', () => {
    const view = (keys) => h('ul', null, keys.map((key) => h(Label, { key, text: key })));
    render(view(['a', 'b', 'c']), root);
    const spans = [...root.firstChild.childNodes];
    journal.length = 0;

    render(view(['c', 'a', 'b']), root);

    assert.deepEqual([...root.firstChild.childNodes], [spans[2], spans[0], spans[1]]);
    assert.ok(journal.every((line) => !line.startsWith('mount') && !line.startsWith('unmount')));
  });

  test('render() qui renvoie null : rien n\'est affiché, puis le contenu apparaît à sa place', async () => {
    let toggle = null;
    class Maybe extends Component {
      state = { visible: false };

      onMount() {
        toggle = () => this.setState({ visible: true });
      }

      render() {
        return this.state.visible ? h('strong', null, 'visible') : null;
      }
    }

    render(h('p', null, 'avant ', h(Maybe), ' après'), root);
    assert.equal(root.textContent, 'avant  après');

    toggle();
    await settle();

    assert.equal(serialize(root), '<div><p>avant <strong>visible</strong> après</p></div>');
  });

  test('un type qui n\'est ni un nom d\'élément ni un composant est refusé', () => {
    assert.throws(() => h(() => 'fonction'), TypeError);
    assert.throws(() => h(class NotAComponent {}), TypeError);
  });
});

describe('JS-COMP-02 : plusieurs setState → un seul rendu, groupé par microtâche', () => {
  test('trois setState dans le même gestionnaire : état fusionné tout de suite, un seul rendu ensuite', async () => {
    let renders = 0;
    let instance = null;
    class Form extends Component {
      state = { a: 0, b: 0, c: 'x' };

      onMount() {
        instance = this;
      }

      render() {
        renders += 1;
        return h('p', null, `${this.state.a}-${this.state.b}-${this.state.c}`);
      }
    }
    render(h(Form), root);

    instance.setState({ a: 1 });
    instance.setState({ b: instance.state.a + 1 });
    instance.setState({ a: instance.state.a + 10 });

    assert.deepEqual(instance.state, { a: 11, b: 2, c: 'x' });
    assert.equal(renders, 1);
    assert.equal(root.textContent, '0-0-x');

    await settle();

    assert.equal(renders, 2);
    assert.equal(root.textContent, '11-2-x');
  });

  test('onUpdate reçoit l\'état du rendu précédent', async () => {
    const updates = [];
    let instance = null;
    class Step extends Component {
      state = { n: 1 };

      onMount() {
        instance = this;
      }

      onUpdate(prevProps, prevState) {
        updates.push([prevState.n, this.state.n]);
      }

      render() {
        return h('i', null, this.state.n);
      }
    }
    render(h(Step), root);

    instance.setState({ n: 2 });
    instance.setState({ n: 3 });
    await settle();

    assert.deepEqual(updates, [[1, 3]]);
  });

  test('parent et enfant modifiés ensemble : chacun n\'est dessiné qu\'une fois, le parent d\'abord', async () => {
    const renders = [];
    let parent = null;
    let child = null;
    class Child extends Component {
      state = { mark: '' };

      onMount() {
        child = this;
      }

      render() {
        renders.push(`enfant ${this.props.value}${this.state.mark}`);
        return h('span', null, `${this.props.value}${this.state.mark}`);
      }
    }
    class Parent extends Component {
      state = { value: 1 };

      onMount() {
        parent = this;
      }

      render() {
        renders.push(`parent ${this.state.value}`);
        return h('div', null, h(Child, { value: this.state.value }));
      }
    }
    render(h(Parent), root);
    renders.length = 0;

    child.setState({ mark: '!' });
    parent.setState({ value: 2 });
    await settle();

    assert.deepEqual(renders, ['parent 2', 'enfant 2!']);
    assert.equal(root.textContent, '2!');
  });

  test('setState dans onMount : un rendu supplémentaire, groupé', async () => {
    let renders = 0;
    class Loader extends Component {
      state = { ready: false };

      onMount() {
        this.setState({ ready: true });
        this.setState({ ready: true });
      }

      render() {
        renders += 1;
        return h('p', null, this.state.ready ? 'prêt' : 'attente');
      }
    }

    render(h(Loader), root);
    await settle();

    assert.equal(renders, 2);
    assert.equal(root.textContent, 'prêt');
  });

  test('setState après le démontage : ignoré, signalé en mode développement', async () => {
    const warnings = [];
    configure({ dev: true, warn: (message) => warnings.push(message) });
    let instance = null;
    class Late extends Component {
      onMount() {
        instance = this;
      }

      render() {
        return h('p', null, 'x');
      }
    }
    render(h(Late), root);
    render(null, root);

    instance.setState({ x: 1 });
    await settle();

    assert.equal(serialize(root), '<div></div>');
    assert.equal(warnings.length, 1);
    assert.match(warnings[0], /démonté/);
  });

  test('une erreur dans un rendu groupé est signalée sans empêcher les autres rendus', async () => {
    const errors = [];
    configure({ onError: (error) => errors.push(error.message) });
    const instances = [];
    class Fragile extends Component {
      state = { broken: false };

      onMount() {
        instances.push(this);
      }

      render() {
        if (this.state.broken) throw new Error(`cassé ${this.props.name}`);
        return h('span', null, `${this.props.name}${this.state.n ?? ''}`);
      }
    }
    render(h('div', null, h(Fragile, { name: 'a' }), h(Fragile, { name: 'b' })), root);

    instances[0].setState({ broken: true });
    instances[1].setState({ n: 2 });
    await settle();

    assert.deepEqual(errors, ['cassé a']);
    assert.equal(root.textContent, 'ab2');
  });
});

describe('JS-COMP-03 : nettoyage automatique au démontage', () => {
  let timers;
  beforeEach(() => {
    timers = installFakeTimers();
  });
  afterEach(() => timers.uninstall());

  test('aucun minuteur actif après démontage ; écouteurs, abonnements et requêtes libérés', () => {
    const target = doc.createElement('button');
    const store = createStore((state = { n: 0 }, action) => (action.type === 'inc' ? { n: state.n + 1 } : state), { n: 0 });
    const ticks = [];
    let signal = null;
    class Busy extends Component {
      onMount() {
        this.every(250, () => ticks.push('every'));
        this.after(1000, () => ticks.push('after'));
        this.listen(target, 'click', () => ticks.push('click'));
        this.connect(store, (state) => state.n);
        this.request((given) => {
          signal = given;
          return new Promise(() => {});
        });
      }

      render() {
        return h('p', null, 'occupé');
      }
    }

    render(h('div', null, h(Busy)), root);
    timers.tick(500);
    target.fire('click');
    assert.deepEqual(ticks, ['every', 'every', 'click']);
    assert.equal(timers.active(), 2);

    render(h('div', null), root);

    assert.equal(timers.active(), 0);
    assert.equal(target.listeners.get('click').size, 0);
    assert.equal(signal.aborted, true);
    timers.tick(5000);
    target.fire('click');
    store.dispatch({ type: 'inc' });
    assert.deepEqual(ticks, ['every', 'every', 'click']);
  });

  test('démontage par render(null) et par remplacement d\'un élément parent : onUnmount une seule fois', () => {
    class Watch extends Component {
      onMount() {
        this.every(100, () => {});
      }

      onUnmount() {
        journal.push(`unmount ${this.props.name}`);
      }

      render() {
        return h('i', null, this.props.name);
      }
    }

    render(h('div', null, h('section', null, h(Watch, { name: 'profond' })), h(Watch, { name: 'direct' })), root);
    assert.equal(timers.active(), 2);
    render(h('article', null), root);
    assert.deepEqual(journal, ['unmount profond', 'unmount direct']);
    assert.equal(timers.active(), 0);

    render(h(Watch, { name: 'racine' }), root);
    render(null, root);
    render(null, root);
    assert.deepEqual(journal, ['unmount profond', 'unmount direct', 'unmount racine']);
    assert.equal(timers.active(), 0);
  });

  test('une erreur dans onUnmount n\'empêche pas le nettoyage', () => {
    const errors = [];
    configure({ onError: (error) => errors.push(error.message) });
    class Clumsy extends Component {
      onMount() {
        this.every(100, () => {});
      }

      onUnmount() {
        throw new Error('maladroit');
      }

      render() {
        return h('i', null, 'x');
      }
    }

    render(h(Clumsy), root);
    render(null, root);

    assert.equal(timers.active(), 0);
    assert.deepEqual(errors, ['maladroit']);
  });

  test('un minuteur demandé après le démontage n\'est jamais lancé', () => {
    let instance = null;
    class Gone extends Component {
      onMount() {
        instance = this;
      }

      render() {
        return h('i', null, 'x');
      }
    }
    render(h(Gone), root);
    render(null, root);

    const cancel = instance.after(100, () => journal.push('trop tard'));
    instance.every(100, () => journal.push('trop tard'));
    timers.tick(1000);

    assert.equal(timers.active(), 0);
    assert.deepEqual(journal, []);
    assert.equal(typeof cancel, 'function');
  });

  test('annulation anticipée : la fonction renvoyée retire le minuteur ou l\'écouteur tout de suite', () => {
    const target = doc.createElement('input');
    class Early extends Component {
      onMount() {
        const stop = this.every(100, () => {});
        stop();
        this.listen(target, 'input', () => {})();
      }

      render() {
        return h('i', null, 'x');
      }
    }

    render(h(Early), root);

    assert.equal(timers.active(), 0);
    assert.equal(target.listeners.get('input').size, 0);
  });
});
