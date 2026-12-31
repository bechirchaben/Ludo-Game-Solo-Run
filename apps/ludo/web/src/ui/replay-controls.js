import { Component, T, h } from '../nyx.js';
import { icon } from './icon.js';

/**
 * Commandes du rejeu (composants.md, L14) : curseur et cinq boutons natifs.
 *
 * - Un bouton sans effet (« Coup suivant » à la fin) reste atteignable, avec `aria-disabled` : le
 *   retirer ferait perdre le focus à qui avance coup par coup.
 * - « Lecture » devient « Pause » : le nom dit ce que fait le bouton. Pas d'`aria-pressed` en
 *   plus, « Pause, enfoncé » se comprendrait à l'envers.
 */
export class ReplayControls extends Component {
  static props = {
    position: T.number,
    total: T.number,
    text: T.string,
    playing: T.boolean,
    onGo: T.func,
    onSlide: T.func,
    onToggle: T.func,
  };

  button(key, iconName, label, target) {
    const { position, onGo } = this.props;
    const useless = target === position;
    return h('button', {
      key, type: 'button', class: 'nyx-button ludo-replay__button', 'aria-disabled': useless ? 'true' : null,
      onClick: () => { if (!useless) onGo(target); },
    }, icon(iconName), h('span', { class: 'ludo-replay__label' }, label));
  }

  render() {
    const { position, total, text, playing, onSlide, onToggle } = this.props;
    return h('div', { class: 'ludo-replay', role: 'group', 'aria-label': 'Commandes du rejeu' },
      // min et max avant value : le navigateur ramène value entre ses bornes dès qu'il la reçoit.
      h('input', {
        type: 'range', class: 'ludo-replay__slider', min: '1', max: String(total), step: '1', value: String(position),
        'aria-label': 'Position dans la partie', 'aria-valuetext': text, onInput: (event) => onSlide(Number(event.target.value)),
      }),
      h('div', { class: 'ludo-replay__buttons' },
        this.button('debut', 'skip-back', 'Début', 1),
        this.button('precedent', 'chevron-left', 'Coup précédent', Math.max(1, position - 1)),
        h('button', { key: 'lecture', type: 'button', class: 'nyx-button nyx-button--primary ludo-replay__button', onClick: onToggle },
          icon(playing ? 'pause' : 'play'), h('span', { class: 'ludo-replay__label' }, playing ? 'Pause' : 'Lecture')),
        this.button('suivant', 'chevron-right', 'Coup suivant', Math.min(total, position + 1)),
        this.button('fin', 'skip-forward', 'Fin', total)));
  }
}
