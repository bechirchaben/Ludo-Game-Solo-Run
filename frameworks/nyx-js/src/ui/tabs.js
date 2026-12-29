import { Component } from '../component/component.js';
import { T } from '../types/types.js';
import { h } from '../vdom/h.js';

/**
 * Onglet où aller pour une touche (motif « tabs » du guide WAI-ARIA), ou null si la touche ne
 * change rien. Les flèches bouclent. Partie pure : le composant déplace le focus.
 *
 * @param {string[]} ids onglets dans l'ordre
 * @param {string} currentId onglet qui a le focus
 * @param {string} key propriété « key » de l'événement clavier
 */
export function tabTarget(ids, currentId, key) {
  const current = ids.indexOf(currentId);
  if (current === -1) return null;
  const targets = {
    ArrowRight: (current + 1) % ids.length,
    ArrowLeft: (current - 1 + ids.length) % ids.length,
    Home: 0,
    End: ids.length - 1,
  };
  const target = targets[key];
  return target === undefined || target === current ? null : ids[target];
}

/**
 * Onglets (nyx-js.md § 6.5, bloc .nyx-tabs de nyx-sass).
 *
 * - Clavier : Tab entre sur l'onglet actif, puis dans le panneau ; flèches, Début et Fin
 *   changent d'onglet et l'activent aussitôt ;
 * - tous les panneaux restent dans la page, masqués par `hidden` : un texte en cours de saisie
 *   n'est pas perdu quand on change d'onglet ;
 * - `extra` ajoute un nœud après le libellé (une pastille avec un nombre).
 */
export class Tabs extends Component {
  static props = {
    id: T.string,
    label: T.string,
    tabs: T.arrayOf(T.shape({ id: T.string, label: T.string, content: T.any, extra: T.any.optional })),
    initial: T.string.optional,
    onChange: T.func.optional,
    fill: T.boolean.optional,
  };

  constructor(props) {
    super(props);
    this.state = { selected: props.initial ?? null };
    this.elements = new Map();
    this.refs = new Map();
  }

  /** Onglet actif ; le premier si aucun n'est choisi ou si celui qui l'était a disparu. */
  selected() {
    const { tabs } = this.props;
    return (tabs.find((tab) => tab.id === this.state.selected) ?? tabs[0])?.id ?? null;
  }

  select(id) {
    if (id === this.selected()) return;
    this.setState({ selected: id });
    this.props.onChange?.(id);
  }

  press(event, id) {
    // Alt + flèche, par exemple, est la page précédente du navigateur : on n'y touche pas.
    if (event.altKey || event.ctrlKey || event.metaKey) return;
    const target = tabTarget(this.props.tabs.map((tab) => tab.id), id, event.key);
    if (target === null) return;
    event.preventDefault();
    this.select(target);
    this.elements.get(target)?.focus();
  }

  /** Une fonction ref par onglet, toujours la même : sinon elle serait rappelée à chaque rendu. */
  ref(id) {
    if (!this.refs.has(id)) {
      this.refs.set(id, (element) => {
        if (element === null) this.elements.delete(id);
        else this.elements.set(id, element);
      });
    }
    return this.refs.get(id);
  }

  render() {
    const { id, label, tabs, fill } = this.props;
    const selected = this.selected();
    return h('div', { class: fill ? 'nyx-tabs nyx-tabs--fill' : 'nyx-tabs' },
      h('div', { class: 'nyx-tabs__list', role: 'tablist', 'aria-label': label },
        tabs.map((tab) => h('button', {
          key: tab.id,
          type: 'button',
          class: 'nyx-tabs__tab',
          role: 'tab',
          id: `${id}-onglet-${tab.id}`,
          'aria-controls': `${id}-panneau-${tab.id}`,
          'aria-selected': tab.id === selected ? 'true' : 'false',
          tabindex: tab.id === selected ? '0' : '-1',
          ref: this.ref(tab.id),
          onClick: () => this.select(tab.id),
          onKeyDown: (event) => this.press(event, tab.id),
        }, tab.label, tab.extra ?? null))),
      tabs.map((tab) => h('div', {
        key: tab.id,
        class: 'nyx-tabs__panel',
        role: 'tabpanel',
        id: `${id}-panneau-${tab.id}`,
        'aria-labelledby': `${id}-onglet-${tab.id}`,
        tabindex: '0',
        hidden: tab.id === selected ? null : '',
      }, tab.content)));
  }
}
