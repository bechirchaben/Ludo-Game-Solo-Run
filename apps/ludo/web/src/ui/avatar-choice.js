import { Component, T, h } from '../nyx.js';
import { avatarBadge } from './avatar.js';
import { icon } from './icon.js';

/**
 * Choix de l'avatar (composant G3 `.nyx-choice--visual`) : un groupe de boutons radio natifs.
 *
 * Clavier (US-03, critère du ticket) : le navigateur le gère seul. Tab entre dans le groupe
 * sur l'option cochée (un seul arrêt) ; les flèches changent l'option et la cochent ; Entrée
 * envoie le formulaire. Le lecteur d'écran annonce le nom de l'avatar, « coché » et sa
 * position (« 3 sur 6 »).
 *
 * L'option cochée se voit par trois moyens : bordure épaisse, fond teinté **et** coche.
 */
export class AvatarChoice extends Component {
  static props = {
    id: T.string,
    legend: T.string,
    avatars: T.arrayOf(T.shape({ id: T.number, label: T.string })),
    value: T.number,
    onChange: T.func,
    error: T.string.optional,
    inputRef: T.func.optional,
  };

  render() {
    const { id, legend, avatars, value, onChange, error, inputRef } = this.props;
    const errorId = error ? `${id}-erreur` : null;

    return h('fieldset', { class: 'nyx-choice nyx-choice--visual', id, 'aria-describedby': errorId },
      h('legend', { class: 'nyx-choice__legend' }, legend),
      error ? h('p', { class: 'nyx-field__error', id: errorId }, icon('circle-alert', 'ludo-icon--sm nyx-field__icon'), h('span', null, error)) : null,
      h('div', { class: 'nyx-choice__options' },
        avatars.map((avatar) => {
          const checked = avatar.id === value;
          return h('label', { key: avatar.id, class: 'nyx-choice__option' },
            h('input', {
              class: 'nyx-choice__input',
              type: 'radio',
              name: id,
              value: String(avatar.id),
              checked,
              onChange: () => onChange(avatar.id),
              // Le focus d'erreur va sur l'option cochée : c'est là que Tab entre dans le groupe.
              ref: checked ? inputRef ?? null : null,
            }),
            avatarBadge(avatar, 'sm'),
            h('span', { class: 'nyx-choice__label' }, avatar.label),
            icon('check', 'nyx-choice__check'));
        })));
  }
}
