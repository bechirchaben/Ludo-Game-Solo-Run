import { Component, T, h } from '../nyx.js';
import { normalize } from '../account/rules.js';
import { clientErrors, serverErrors, summary } from '../account/form-errors.js';
import { FormField } from '../ui/form-field.js';
import { icon } from '../ui/icon.js';

/**
 * Formulaire de compte, commun à la connexion et à l'inscription.
 *
 * Envoi :
 * 1. normalisation puis règles du client : erreurs affichées sans appel réseau ;
 * 2. sinon, appel de l'API ; le bouton reste focalisable mais inactif (aria-disabled)
 *    pendant l'envoi, pour que le focus ne se perde pas ;
 * 3. en cas d'erreur, bandeau `role="alert"` (annoncé tout de suite), message sous chaque
 *    champ fautif, et focus sur le premier d'entre eux (RGAA 11.10 et 11.11).
 *
 * La requête est suivie par request() : quitter la page l'annule.
 */
export class AccountForm extends Component {
  static props = {
    id: T.string,
    fields: T.arrayOf(T.shape({
      name: T.string,
      label: T.string,
      type: T.oneOf(['text', 'email', 'password']),
      autocomplete: T.string,
      help: T.string.optional,
    })),
    validate: T.func,
    send: T.func,
    onSuccess: T.func,
    submitLabel: T.string,
    pendingLabel: T.string,
  };

  constructor(props) {
    super(props);
    this.state = {
      values: Object.fromEntries(props.fields.map((field) => [field.name, ''])),
      errors: {},
      banner: null,
      attempt: 0,
      pending: false,
    };
    this.inputs = {};
    this.focusNext = null;
  }

  labels() {
    return Object.fromEntries(this.props.fields.map((field) => [field.name, field.label]));
  }

  onUpdate() {
    if (this.focusNext === null) return;
    this.inputs[this.focusNext]?.focus();
    this.focusNext = null;
  }

  /** Affiche les erreurs et prépare le focus sur le premier champ fautif (ou le premier champ). */
  fail(errors, banner) {
    this.focusNext = Object.keys(errors)[0] ?? this.props.fields[0].name;
    this.setState({ errors, banner, attempt: this.state.attempt + 1, pending: false });
  }

  async submit(event) {
    event.preventDefault();
    if (this.state.pending) return;

    const values = normalize(this.state.values);
    const rules = this.props.validate(values);
    if (Object.keys(rules).length > 0) {
      const errors = clientErrors(rules, values);
      this.fail(errors, summary(errors, this.labels()));
      return;
    }

    this.setState({ pending: true });
    let response;
    try {
      response = await this.request((signal) => this.props.send(values, signal));
    } catch (error) {
      if (error?.code === 'ABORTED') return;
      const { fields, banner } = serverErrors(error, values, this.labels());
      this.fail(fields, banner);
      return;
    }
    this.props.onSuccess(response);
  }

  render() {
    const { id, fields, submitLabel, pendingLabel } = this.props;
    const { values, errors, banner, attempt, pending } = this.state;

    return h('form', { class: 'ludo-form', id, novalidate: '', onSubmit: (event) => this.submit(event) },
      // Clé liée à l'essai : le même message, après un nouvel échec, est annoncé à nouveau.
      banner ? h('div', { key: `bandeau-${attempt}`, class: 'nyx-banner nyx-banner--danger', role: 'alert' },
        icon('circle-alert', 'nyx-banner__icon'), h('p', { class: 'nyx-banner__text' }, banner)) : null,
      fields.map((field) => h(FormField, {
        key: field.name,
        id: `${id}-${field.name}`,
        name: field.name,
        label: field.label,
        type: field.type,
        autocomplete: field.autocomplete,
        help: field.help,
        value: values[field.name],
        error: errors[field.name],
        onInput: (event) => this.setState({ values: { ...this.state.values, [field.name]: event.target.value } }),
        inputRef: (element) => {
          this.inputs[field.name] = element;
        },
      })),
      h('button', {
        type: 'submit',
        class: 'nyx-button nyx-button--primary nyx-button--block nyx-button--lg',
        'aria-disabled': pending ? 'true' : null,
      }, pending ? pendingLabel : submitLabel));
  }
}
