import { Component, T, Toaster, h } from '../nyx.js';
import { icon } from './icon.js';

/** Une icône par type de message : la couleur n'est jamais seule à le dire. */
const ICONS = { info: 'info', success: 'check', warning: 'circle-alert', danger: 'circle-alert' };

/**
 * Notifications de l'application (composant G6) : relie la file `notices` au `Toaster` de
 * nyx-js, qui gère la pile, les durées, la pause et les annonces.
 */
export class Toasts extends Component {
  static props = { notices: T.shape({ list: T.func, getState: T.func, dismiss: T.func, subscribe: T.func }) };

  constructor(props) {
    super(props);
    // Redessiné à chaque ajout ou retrait (la file renvoie un nouveau tableau).
    this.toasts = this.connect(props.notices, (items) => items);
  }

  render() {
    return h(Toaster, {
      toasts: this.toasts(),
      onDismiss: this.props.notices.dismiss,
      renderIcon: (type) => icon(ICONS[type], 'nyx-toast__icon'),
      closeContent: icon('x'),
    });
  }
}
