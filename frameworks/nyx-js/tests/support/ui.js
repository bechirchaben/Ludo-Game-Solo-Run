import { Component, h, render } from '../../src/index.js';
import { FakeDocument } from './fake-dom.js';

/** Laisse passer les microtâches : les rendus groupés ont alors eu lieu. */
export async function settle() {
  for (let i = 0; i < 8; i += 1) await Promise.resolve();
}

/**
 * Monte un composant dans un faux DOM, sous un parent dont on change les props :
 * update() redessine comme le ferait une page. find() cherche par classe, all() aussi.
 */
export async function mountUi(Tested, initial, children = []) {
  const doc = new FakeDocument();
  const root = doc.createElement('div');
  let parent = null;
  class Parent extends Component {
    constructor(props) {
      super(props);
      this.state = { shown: true, given: initial };
      parent = this;
    }

    render() {
      return this.state.shown ? h(Tested, this.state.given, ...children) : null;
    }
  }
  render(h(Parent), root);
  await settle();

  const all = (name, node = root) => (node.childNodes ?? []).flatMap((child) => [
    ...((child.getAttribute?.('class') ?? '').split(' ').includes(name) ? [child] : []),
    ...all(name, child),
  ]);
  return {
    doc,
    root,
    all,
    find: (name) => all(name)[0] ?? null,
    async update(partial) {
      parent.setState({ given: { ...parent.state.given, ...partial } });
      await settle();
    },
    async unmount() {
      parent.setState({ shown: false });
      await settle();
    },
  };
}
