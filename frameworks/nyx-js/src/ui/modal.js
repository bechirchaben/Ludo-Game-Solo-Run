import { Component } from '../component/component.js';
import { T } from '../types/types.js';
import { h } from '../vdom/h.js';

/**
 * Fenêtre modale (nyx-js.md § 6.5, bloc .nyx-modal de nyx-sass).
 *
 * Un <dialog> natif ouvert par showModal() : le navigateur rend le reste de la page inerte,
 * garde le focus dans la fenêtre, la ferme avec Échap et rend le focus à l'élément qui l'avait.
 * Le composant ne fait que relier cet état natif à la prop `open`.
 *
 * - `open` est décidé par le parent ; `onClose` lui signale une fermeture par Échap ;
 * - focus à l'ouverture : premier élément focalisable, ou celui qui porte `autofocus`. Pour une
 *   confirmation, placer l'action la moins dangereuse en premier dans `actions` ;
 * - `size: 'sm'` (confirmation) : le texte est lu avec le titre à l'ouverture (aria-describedby).
 */
export class Modal extends Component {
  static props = {
    id: T.string,
    title: T.string,
    open: T.boolean,
    onClose: T.func,
    size: T.oneOf(['sm', 'md', 'lg']).optional,
    actions: T.any.optional,
  };

  constructor(props) {
    super(props);
    this.dialog = null;
    this.setDialog = (element) => {
      this.dialog = element;
    };
  }

  onMount() {
    if (this.props.open) this.dialog.showModal();
  }

  /** Seul un changement de `open` agit : un autre rendu ne rouvre pas une fenêtre fermée par Échap. */
  onUpdate(prevProps) {
    const { open } = this.props;
    if (prevProps.open === open) return;
    if (open) this.dialog.showModal();
    else this.dialog.close();
  }

  /** « close » arrive aussi, et en différé, quand c'est le parent qui a fermé : rien à lui apprendre. */
  closed() {
    if (this.props.open && !this.dialog.open) this.props.onClose();
  }

  render() {
    const { id, title, size = 'md', actions, children } = this.props;
    return h('dialog', {
      id,
      class: size === 'md' ? 'nyx-modal' : `nyx-modal nyx-modal--${size}`,
      'aria-labelledby': `${id}-titre`,
      'aria-describedby': size === 'sm' ? `${id}-texte` : null,
      ref: this.setDialog,
      onClose: () => this.closed(),
    },
    h('h2', { id: `${id}-titre`, class: 'nyx-modal__title' }, title),
    h('div', { id: `${id}-texte`, class: 'nyx-modal__body' }, ...children),
    actions ? h('div', { class: 'nyx-modal__actions' }, ...[actions].flat()) : null);
  }
}
