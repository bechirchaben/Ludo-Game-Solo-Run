import { Component, T, Toaster, h } from './nyx.js';

/** Formulaire d'un seul champ : ajouter une tâche ou la renommer. */
export class TitleForm extends Component {
  static props = { label: T.string, action: T.string, value: T.string.optional, onSave: T.func };

  constructor(props) {
    super(props);
    this.state = { value: props.value ?? '', error: false };
  }

  submit(event) {
    event.preventDefault();
    const title = this.state.value.trim();
    this.input.focus();
    if (title === '') {
      this.setState({ error: true });
      return;
    }
    if (this.props.value === undefined) this.setState({ value: '' });
    this.props.onSave(title);
  }

  render() {
    const { value, error } = this.state;
    return h('form', { class: 'nyx-field nyx-field--inline', novalidate: true, onSubmit: (event) => this.submit(event) },
      h('label', { class: 'nyx-field__label', for: 'titre' }, this.props.label),
      h('input', {
        class: 'nyx-field__input', id: 'titre', type: 'text', maxlength: '80', autocomplete: 'off', value,
        'aria-required': 'true', 'aria-invalid': error ? 'true' : null, 'aria-describedby': error ? 'titre-erreur' : null,
        onInput: (event) => this.setState({ value: event.target.value, error: false }),
        ref: (element) => { this.input = element; },
      }),
      h('button', { class: 'nyx-button nyx-button--primary', type: 'submit' }, this.props.action),
      error ? h('p', { class: 'nyx-field__error', id: 'titre-erreur' }, 'Erreur : écrivez un titre.') : null);
  }
}

/** Une ligne de la liste : case à cocher et lien vers le détail. */
export class TaskItem extends Component {
  static props = { task: T.shape({ id: T.integer, title: T.string, done: T.boolean }), onToggle: T.func };

  render() {
    const { task, onToggle } = this.props;
    const id = `tache-${task.id}`;
    return h('li', { class: 'nyx-list__item' },
      h('div', { class: 'nyx-field nyx-field--check todo-item__check' },
        h('input', { class: 'nyx-field__input', id, type: 'checkbox', checked: task.done, onChange: () => onToggle(task) }),
        h('label', { class: 'nyx-field__label', for: id }, task.title)),
      h('a', { class: 'nyx-button nyx-button--ghost', href: `/taches/${task.id}`, 'aria-label': `Modifier : ${task.title}` }, 'Modifier'));
  }
}

/** Notifications du store. */
export class Notices extends Component {
  static props = { store: T.object };

  constructor(props) {
    super(props);
    this.notices = this.connect(props.store, (state) => state.notices);
  }

  render() {
    return h(Toaster, { toasts: this.notices(), onDismiss: (id) => this.props.store.dispatch({ type: 'dismiss', id }) });
  }
}
