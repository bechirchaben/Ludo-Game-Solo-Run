import { Component, T, h } from '../nyx.js';
import { icon } from './icon.js';

/** Durée d'affichage d'une notification (WCAG 2.2.1 : fermeture possible avant, au clavier). */
const DISPLAY_MS = 8000;
/** Délai avant de montrer les notifications déjà en file : voir onMount(). */
const ANNOUNCE_DELAY_MS = 100;

/**
 * Notifications (composant G6 de l'inventaire) : une région `role="status"` toujours
 * présente, où les messages arrivent et partent.
 *
 * Un lecteur d'écran n'annonce un texte que s'il **change** dans une région déjà présente.
 * Une notification créée avant un changement de page (« Session expirée ») est donc
 * montrée un instant après le montage, une fois la région en place.
 */
export class Toasts extends Component {
  static props = { notices: T.shape({ list: T.func, getState: T.func, dismiss: T.func, subscribe: T.func }) };

  constructor(props) {
    super(props);
    this.state = { ready: false };
    this.timers = new Map();
  }

  onMount() {
    // Redessiné à chaque ajout ou retrait (la file renvoie un nouveau tableau).
    this.connect(this.props.notices, (items) => items);
    this.after(ANNOUNCE_DELAY_MS, () => this.setState({ ready: true }));
  }

  onUpdate() {
    // Chaque message visible s'efface seul après DISPLAY_MS (minuteur nettoyé au démontage).
    for (const item of this.visible()) {
      if (this.timers.has(item.id)) continue;
      this.timers.set(item.id, this.after(DISPLAY_MS, () => {
        this.timers.delete(item.id);
        this.props.notices.dismiss(item.id);
      }));
    }
  }

  visible() {
    return this.state.ready ? this.props.notices.list() : [];
  }

  render() {
    return h('div', { class: 'ludo-toasts', role: 'status' },
      this.visible().map((item) => h('div', { key: item.id, class: 'nyx-toast' },
        h('span', null, item.text),
        h('button', {
          type: 'button',
          class: 'nyx-button nyx-button--icon nyx-button--ghost',
          'aria-label': 'Fermer la notification',
          onClick: () => this.props.notices.dismiss(item.id),
        }, icon('x')))));
  }
}
