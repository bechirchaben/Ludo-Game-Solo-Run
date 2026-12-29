import { Component } from '../component/component.js';
import { T } from '../types/types.js';
import { h } from '../vdom/h.js';

/** Messages qui demandent une action ou une lecture : ils restent jusqu'à « Fermer » (WCAG 2.2.1). */
const LASTING = new Set(['warning', 'danger']);
/** Délai entre la création de la région et ses premiers messages : voir onMount(). */
const READY_DELAY_MS = 100;

/** Messages montrés : les plus récents, dans leur ordre d'arrivée. Les autres attendent. */
export function stackedToasts(toasts, max) {
  return toasts.slice(-max);
}

/**
 * Pile de notifications (nyx-js.md § 6.5, blocs .nyx-toaster et .nyx-toast de nyx-sass).
 *
 * La liste appartient au parent ; le composant demande un retrait par `onDismiss(id)`.
 * - Au plus `max` messages (3) ; `info` et `success` s'effacent après `duration` (5 s),
 *   `warning` et `danger` restent jusqu'à leur bouton ;
 * - la souris ou le focus sur un message met **toute la pile** en pause ; ensuite chaque message
 *   retrouve sa durée entière. Un message ne prend jamais le focus ;
 * - annonces : avec `announce(texte, { priority })`, chaque message est annoncé une fois et la
 *   pile n'est pas une région live. Sans lui, la pile est elle-même une région `role="status"`.
 */
export class Toaster extends Component {
  static props = {
    toasts: T.arrayOf(T.shape({
      id: T.oneOfType([T.number, T.string]),
      text: T.string,
      title: T.string.optional,
      type: T.oneOf(['info', 'success', 'warning', 'danger']).optional,
    })),
    onDismiss: T.func,
    announce: T.func.optional,
    max: T.integer.optional,
    duration: T.number.optional,
    renderIcon: T.func.optional,
    closeLabel: T.string.optional,
    closeContent: T.any.optional,
  };

  constructor(props) {
    super(props);
    this.state = { ready: false };
    this.timers = new Map();
    this.announced = new Set();
    // Message survolé et message qui a le focus : retenus par identifiant, donc un message
    // retiré (dont l'événement de sortie peut manquer) cesse de lui-même de bloquer la pile.
    this.hovered = null;
    this.focused = null;
  }

  /**
   * Un lecteur d'écran n'annonce que ce qui change dans une région déjà présente : les
   * messages créés avant un changement de page sont montrés un instant après le montage.
   */
  onMount() {
    this.after(READY_DELAY_MS, () => this.setState({ ready: true }));
  }

  onUpdate() {
    this.sync();
    this.announce();
  }

  visible() {
    return this.state.ready ? stackedToasts(this.props.toasts, this.props.max ?? 3) : [];
  }

  /** Un minuteur par message temporaire visible, aucun pendant une pause. */
  sync() {
    const visible = this.visible();
    const paused = visible.some(({ id }) => id === this.hovered || id === this.focused);
    for (const [id, stop] of this.timers) {
      if (!paused && visible.some((toast) => toast.id === id)) continue;
      stop();
      this.timers.delete(id);
    }
    if (paused) return;
    for (const { id, type } of visible) {
      if (LASTING.has(type) || this.timers.has(id)) continue;
      this.timers.set(id, this.after(this.props.duration ?? 5000, () => {
        this.timers.delete(id);
        this.props.onDismiss(id);
      }));
    }
  }

  announce() {
    const { announce } = this.props;
    if (!announce) return;
    for (const { id, title, text, type } of this.visible()) {
      if (this.announced.has(id)) continue;
      this.announced.add(id);
      announce(title ? `${title} : ${text}` : text, { priority: type === 'danger' ? 'assertive' : 'polite' });
    }
  }

  hold(kind, id) {
    this[kind] = id;
    this.sync();
  }

  render() {
    const { announce, onDismiss, renderIcon, closeLabel = 'Fermer la notification', closeContent = '×' } = this.props;
    return h('div', { class: 'nyx-toaster', role: announce ? null : 'status', 'aria-atomic': announce ? null : 'false' },
      this.visible().map(({ id, type = 'info', title, text }) => h('div', {
        key: id,
        class: `nyx-toast nyx-toast--${type}`,
        onMouseEnter: () => this.hold('hovered', id),
        onMouseLeave: () => this.hold('hovered', null),
        onFocusIn: () => this.hold('focused', id),
        onFocusOut: () => this.hold('focused', null),
      },
      renderIcon ? renderIcon(type) : null,
      h('div', { class: 'nyx-toast__body' }, title ? h('strong', { class: 'nyx-toast__title' }, title) : null, h('span', null, text)),
      h('button', {
        type: 'button',
        class: 'nyx-button nyx-button--icon nyx-button--ghost',
        'aria-label': closeLabel,
        onClick: () => onDismiss(id),
      }, closeContent))));
  }
}
