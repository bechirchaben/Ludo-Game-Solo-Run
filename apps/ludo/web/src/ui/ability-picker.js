import { abilitySummary } from '../game/targeting.js';
import { CHARACTERS } from '../game/words.js';
import { Component, T, h } from '../nyx.js';
import { icon } from './icon.js';

/**
 * Choix d'une capacité et de sa cible (composants.md, L9), équivalent complet du plateau.
 *
 * - Deux groupes de boutons radio natifs (G3 `--list`) : le personnage, puis la cible. Un seul
 *   arrêt de tabulation par groupe, les flèches changent le choix.
 * - Un personnage sans cible **reste atteignable** et dit pourquoi : un lecteur d'écran peut le lire.
 * - Rien ne part avant le bouton, qui résume l'action. Échap annule.
 *
 * Le choix est tenu par l'écran de partie, pour rester le même ici et sur le plateau.
 */
export class AbilityPicker extends Component {
  static props = {
    options: T.array,
    character: T.string,
    target: T.object.optional,
    busy: T.boolean,
    onCharacter: T.func,
    onTarget: T.func,
    onSubmit: T.func,
    onCancel: T.func,
  };

  constructor(props) {
    super(props);
    this.first = null;
    this.setFirst = (element) => {
      if (element !== null) this.first = element;
    };
    this.onSubmit = (event) => {
      event.preventDefault();
      this.props.onSubmit();
    };
    this.onKeyDown = (event) => {
      if (event.key === 'Escape') this.props.onCancel();
    };
  }

  onMount() {
    this.first?.focus();
  }

  option({ name, value, label, help, checked, onChange }) {
    return h('label', { key: value, class: 'nyx-choice__option' },
      h('input', { class: 'nyx-choice__input', type: 'radio', name, value, checked, onChange, ref: name === 'capacite' && checked ? this.setFirst : null }),
      icon('check', 'nyx-choice__check'),
      h('span', { class: 'nyx-choice__label' }, label, h('span', { class: 'nyx-choice__help' }, help)));
  }

  render() {
    const { options, character, target, busy, onCharacter, onTarget, onCancel } = this.props;
    const current = options.find((option) => option.character === character);
    const ready = target !== undefined && !busy;
    return h('form', { id: 'choix-capacite', class: 'ludo-targets', 'aria-label': 'Choix de la capacité', novalidate: '', onSubmit: this.onSubmit, onKeyDown: this.onKeyDown },
      h('fieldset', { class: 'nyx-choice nyx-choice--list' },
        h('legend', { class: 'nyx-choice__legend' }, 'Capacité'),
        h('div', { class: 'nyx-choice__options' }, options.map((option) => {
          const { label, ability } = CHARACTERS[option.character];
          return this.option({
            name: 'capacite', value: option.character, label: `${label} : ${ability.name}`,
            help: option.reason === null ? ability.effect : `Impossible. ${option.reason}`,
            checked: option.character === character, onChange: () => onCharacter(option.character),
          });
        }))),
      current.targets.some(({ key }) => key !== '') ? h('fieldset', { key: `cibles-${character}`, class: 'nyx-choice nyx-choice--list' },
        h('legend', { class: 'nyx-choice__legend' }, 'Cible'),
        h('div', { class: 'nyx-choice__options' }, current.targets.map(({ key, label, effect }) => this.option({
          name: 'cible', value: key, label, help: effect, checked: key === target?.key, onChange: () => onTarget(key),
        })))) : null,
      h('div', { class: 'ludo-targets__buttons' },
        h('button', { type: 'submit', class: 'nyx-button nyx-button--primary ludo-targets__submit', 'aria-disabled': ready ? null : 'true' }, abilitySummary(current, target ?? null)),
        h('button', { type: 'button', class: 'nyx-button', onClick: onCancel }, 'Annuler')));
  }
}
