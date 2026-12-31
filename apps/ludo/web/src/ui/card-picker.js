import { cardInfo } from '../game/cards.js';
import { Component, T, h } from '../nyx.js';
import { choiceList } from './choice-list.js';

/** Au-delà, une liste déroulante native : un piège a jusqu'à 44 cases possibles. */
const MAX_RADIOS = 12;

/**
 * Choix à faire pour jouer une carte (composants.md, L9), équivalent complet du plateau : une
 * valeur, une case, un personnage ou un adversaire. Sans choix à faire (Sprint Double), il
 * reste la confirmation.
 *
 * Rien ne part avant le bouton, qui résume l'action. Échap annule. Le choix est tenu par
 * l'écran de partie, pour rester le même ici et sur le plateau.
 */
export class CardPicker extends Component {
  static props = {
    option: T.object,
    target: T.object.optional,
    busy: T.boolean,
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
    this.onSelect = (event) => this.props.onTarget(event.target.value);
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

  choices() {
    const { option, target, onTarget } = this.props;
    const { legend, targets } = option;
    if (targets[0].label === '') return null;
    if (targets.length <= MAX_RADIOS) {
      return choiceList({
        name: 'choix', variant: option.card === 'LOADED_DIE' ? 'segmented' : 'list', legend, items: targets.map(({ key, label, effect }) => ({ value: key, label, help: effect })),
        value: target?.key ?? null, onChange: onTarget, setFirst: this.setFirst,
      });
    }
    return h('div', { class: 'nyx-field' },
      h('label', { class: 'nyx-field__label', for: 'choix-case' }, legend),
      h('select', { id: 'choix-case', class: 'nyx-field__input', 'aria-describedby': 'choix-case-aide', onChange: this.onSelect, ref: this.setFirst },
        h('option', { key: '', value: '', disabled: true, selected: target === undefined }, 'Choisissez une case'),
        targets.map(({ key, label }) => h('option', { key, value: key, selected: key === target?.key }, label))),
      h('p', { id: 'choix-case-aide', class: 'nyx-field__help' }, 'Ou choisissez une case en pointillé sur le plateau.'));
  }

  render() {
    const { option, target, busy, onCancel } = this.props;
    const choices = this.choices();
    const ready = target !== undefined && !busy;
    return h('form', { id: 'choix-carte', class: 'ludo-targets', 'aria-label': `Jouer ${cardInfo(option.card).name}`, novalidate: '', onSubmit: this.onSubmit, onKeyDown: this.onKeyDown },
      choices,
      option.note === '' ? null : h('p', { class: 'ludo-muted' }, option.note),
      h('div', { class: 'ludo-targets__buttons' },
        h('button', { type: 'submit', class: 'nyx-button nyx-button--primary ludo-targets__submit', 'aria-disabled': ready ? null : 'true', ref: choices === null ? this.setFirst : null }, target?.summary ?? 'Faites votre choix'),
        h('button', { type: 'button', class: 'nyx-button', onClick: onCancel }, 'Annuler')));
  }
}
