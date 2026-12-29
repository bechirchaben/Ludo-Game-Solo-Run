import { Component } from '../component/component.js';
import { T } from '../types/types.js';
import { h } from '../vdom/h.js';

/** Secondes entières restantes : 30 tant qu'il reste plus de 29 s, 0 seulement à l'échéance. */
export function remainingSeconds(deadline, now) {
  return Math.max(0, Math.ceil((deadline - now) / 1000));
}

/** Millisecondes jusqu'au prochain changement de seconde (1 à 1000). */
export function delayToNextSecond(deadline, now) {
  return ((deadline - now) % 1000) || 1000;
}

/**
 * Seuil franchi entre deux battements, ou null. Après un saut (onglet en veille), seul le plus
 * bas compte : annoncer « 10 secondes » puis « 5 secondes » d'affilée serait faux.
 */
export function crossedThreshold(previous, current, thresholds) {
  if (current === 0) return null;
  const crossed = thresholds.filter((threshold) => current <= threshold && threshold < previous);
  return crossed.length === 0 ? null : Math.min(...crossed);
}

/**
 * Compte à rebours (nyx-js.md § 6.5, bloc .nyx-countdown de nyx-sass).
 *
 * La référence est l'échéance (`deadline`, en millisecondes), pas un décompte local : chaque
 * battement relit l'horloge, et l'onglet qui redevient visible se recale aussitôt. Si l'échéance
 * vient d'un serveur, `now` doit rendre l'heure de ce serveur (heure locale + décalage mesuré).
 *
 * Le composant n'est pas une région live : `onThreshold(secondes)` est appelé une fois par seuil
 * et `onEnd()` une fois à zéro ; l'application décide quoi annoncer, et à qui.
 */
export class Countdown extends Component {
  static props = {
    deadline: T.number,
    total: T.number,
    label: T.string,
    shape: T.oneOf(['ring', 'bar']).optional,
    thresholds: T.arrayOf(T.integer).optional,
    warningAt: T.integer.optional,
    onThreshold: T.func.optional,
    onEnd: T.func.optional,
    icon: T.any.optional,
    now: T.func.optional,
  };

  constructor(props) {
    super(props);
    this.state = { remaining: remainingSeconds(props.deadline, this.now()) };
    this.stop = null;
    this.restart();
    this.root = null;
    this.setRoot = (element) => {
      this.root = element;
    };
  }

  now() {
    return (this.props.now ?? Date.now)();
  }

  restart() {
    this.previous = Infinity;
    this.ended = false;
  }

  onMount() {
    this.listen(this.root.ownerDocument, 'visibilitychange', () => this.beat());
    this.beat();
  }

  onUpdate(prevProps) {
    if (prevProps.deadline === this.props.deadline) return;
    this.restart();
    this.beat();
  }

  /** Relit l'horloge, prévient des seuils, puis attend la seconde suivante (un seul minuteur). */
  beat() {
    this.stop?.();
    this.stop = null;
    const { deadline, thresholds = [10, 5], onThreshold, onEnd } = this.props;
    const now = this.now();
    const remaining = remainingSeconds(deadline, now);
    const threshold = crossedThreshold(this.previous, remaining, thresholds);
    this.previous = remaining;
    if (remaining !== this.state.remaining) this.setState({ remaining });
    if (remaining > 0) {
      this.stop = this.after(delayToNextSecond(deadline, now), () => this.beat());
    }
    if (threshold !== null) onThreshold?.(threshold);
    if (remaining === 0 && !this.ended) {
      this.ended = true;
      onEnd?.();
    }
  }

  render() {
    const { total, label, shape, warningAt = 10, icon } = this.props;
    const { remaining } = this.state;
    const warning = remaining <= warningAt;
    const classes = ['nyx-countdown', shape && `nyx-countdown--${shape}`, warning && 'nyx-countdown--warning'];
    return h('div', { class: classes.filter(Boolean).join(' '), role: 'timer', 'aria-label': label, ref: this.setRoot },
      shape ? h('span', {
        class: 'nyx-countdown__gauge',
        'aria-hidden': 'true',
        style: { '--nyx-countdown-ratio': String(Math.min(1, remaining / total)) },
      }) : null,
      warning && icon ? icon : null,
      h('span', { class: 'nyx-countdown__value' }, `${remaining} s`));
  }
}
