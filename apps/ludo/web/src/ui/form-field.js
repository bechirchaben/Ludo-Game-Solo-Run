import { Component, T, h } from '../nyx.js';
import { icon } from './icon.js';

/**
 * Champ de formulaire (composant G2 de l'inventaire) : libellé visible, aide et erreur
 * reliées au champ.
 *
 * Accessibilité (RGAA 11) :
 * - `<label for>` : le libellé est le nom du champ, jamais un texte indicatif ;
 * - `aria-invalid` et `aria-describedby` : le lecteur d'écran lit le message d'erreur,
 *   puis l'aide, quand le champ reçoit le focus ;
 * - l'erreur porte une icône **et** un texte, en plus de la couleur ;
 * - `autocomplete` : le navigateur et les gestionnaires de mots de passe remplissent le champ.
 */
export class FormField extends Component {
  static props = {
    id: T.string,
    name: T.string,
    label: T.string,
    type: T.oneOf(['text', 'email', 'password']),
    value: T.string,
    autocomplete: T.string,
    onInput: T.func,
    help: T.string.optional,
    error: T.string.optional,
    inputRef: T.func.optional,
  };

  render() {
    const { id, name, label, type, value, autocomplete, onInput, help, error, inputRef } = this.props;
    const errorId = error ? `${id}-erreur` : null;
    const helpId = help ? `${id}-aide` : null;
    const describedBy = [errorId, helpId].filter(Boolean).join(' ');

    return h('div', { class: 'nyx-field' },
      h('label', { class: 'nyx-field__label', for: id }, label),
      h('input', {
        class: 'nyx-field__input',
        id,
        name,
        type,
        value,
        autocomplete,
        'aria-required': 'true',
        'aria-invalid': error ? 'true' : null,
        'aria-describedby': describedBy === '' ? null : describedBy,
        // Ni majuscule ni correction automatiques sur une adresse ou un pseudonyme.
        autocapitalize: type === 'password' ? null : 'none',
        spellcheck: 'false',
        onInput,
        ref: inputRef ?? null,
      }),
      error ? h('p', { class: 'nyx-field__error', id: errorId }, icon('circle-alert', 'ludo-icon--sm nyx-field__icon'), h('span', null, error)) : null,
      help ? h('p', { class: 'nyx-field__help', id: helpId }, help) : null);
  }
}
