import { Component } from '../component/component.js';
import { T } from '../types/types.js';
import { h } from '../vdom/h.js';

/**
 * Panneau repliable (nyx-js.md § 6.5, bloc .nyx-panel de nyx-sass).
 *
 * Le titre contient le bouton (motif « disclosure » du guide WAI-ARIA) : les lecteurs d'écran le
 * trouvent dans la liste des titres, avec son état. Entrée et Espace sont natifs. Le contenu
 * replié reste dans la page, masqué par `hidden` : son état (défilement, saisie) est gardé.
 * `open` n'est que l'état de départ. `extra` ajoute un nœud après le titre (une pastille avec un nombre).
 */
export class Disclosure extends Component {
  static props = {
    id: T.string,
    title: T.string,
    extra: T.any.optional,
    level: T.oneOf([2, 3, 4, 5, 6]).optional,
    open: T.boolean.optional,
    side: T.boolean.optional,
    onToggle: T.func.optional,
  };

  constructor(props) {
    super(props);
    this.state = { open: props.open === true };
  }

  toggle() {
    const open = !this.state.open;
    this.setState({ open });
    this.props.onToggle?.(open);
  }

  render() {
    const { id, title, extra, level = 2, side, children } = this.props;
    const { open } = this.state;
    return h('section', { class: `nyx-panel nyx-panel--collapsible${side ? ' nyx-panel--side' : ''}`, 'aria-labelledby': `${id}-bouton` },
      h(`h${level}`, { class: 'nyx-panel__title' },
        h('button', {
          type: 'button',
          id: `${id}-bouton`,
          class: 'nyx-panel__toggle',
          'aria-expanded': open ? 'true' : 'false',
          'aria-controls': `${id}-contenu`,
          onClick: () => this.toggle(),
        }, title, extra ?? null, h('span', { class: 'nyx-panel__marker', 'aria-hidden': 'true' }))),
      h('div', { id: `${id}-contenu`, class: 'nyx-panel__content', hidden: open ? null : '' }, ...children));
  }
}
