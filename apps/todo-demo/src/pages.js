import { Component, Modal, focusHeading, h } from './nyx.js';
import { FILTERS, visibleTasks } from './tasks.js';
import { Notices, TaskItem, TitleForm } from './components.js';

/** Les pages reçoivent le store ici ; le routeur leur donne params, query et router. */
export function createPages(store) {
  const layout = (...content) => h('main', { class: 'nyx-o-container nyx-o-stack todo-page' }, ...content, h(Notices, { store }));

  class ListPage extends Component {
    constructor(props) {
      super(props);
      this.tasks = this.connect(store, (state) => state.tasks);
    }

    toggle(task) {
      store.dispatch({ type: 'change', id: task.id, changes: { done: !task.done } });
      this.toggled = true;
    }

    /** Une tâche cochée peut quitter la liste filtrée : le focus va au titre au lieu de se perdre. */
    onUpdate() {
      if (this.toggled && document.activeElement === document.body) focusHeading(document.body);
      this.toggled = false;
    }

    render() {
      const { filtre = '' } = this.props.query;
      const shown = visibleTasks(this.tasks(), filtre);
      const left = visibleTasks(this.tasks(), 'a-faire').length;
      return layout(
        h('h1', null, 'Mes tâches'),
        h(TitleForm, { label: 'Nouvelle tâche', action: 'Ajouter', onSave: (title) => store.dispatch({ type: 'add', title }) }),
        h('nav', { class: 'nyx-o-cluster', 'aria-label': 'Filtrer les tâches' }, FILTERS.map(({ id, label }) => h('a', {
          key: id, class: `nyx-button nyx-button--${id === filtre ? 'primary' : 'secondary'}`,
          href: id ? `/?filtre=${id}` : '/', 'aria-current': id === filtre ? 'page' : null,
        }, label))),
        h('p', { role: 'status' }, left > 1 ? `${left} tâches à faire` : `${left} tâche à faire`),
        shown.length === 0
          ? h('p', { class: 'nyx-tile nyx-tile--sunken' }, 'Aucune tâche ici.')
          : h('ul', { class: 'nyx-list nyx-list--divided nyx-panel', role: 'list' },
            shown.map((task) => h(TaskItem, { key: task.id, task, onToggle: (item) => this.toggle(item) }))));
    }
  }

  class TaskPage extends Component {
    constructor(props) {
      super(props);
      this.state = { confirming: false };
    }

    leave(action, text) {
      store.dispatch(action);
      store.dispatch({ type: 'notify', text });
      this.props.router.navigate('/');
    }

    render() {
      const task = store.getState().tasks.find(({ id }) => String(id) === this.props.params.id);
      const back = h('p', null, h('a', { href: '/' }, 'Retour à la liste'));
      if (!task) return layout(h('h1', null, 'Tâche introuvable'), back);
      const { id } = task;
      const close = () => this.setState({ confirming: false });
      return layout(
        h('h1', null, 'Modifier la tâche'),
        h(TitleForm, {
          label: 'Titre', action: 'Enregistrer', value: task.title,
          onSave: (title) => this.leave({ type: 'change', id, changes: { title } }, 'Tâche enregistrée.'),
        }),
        h('div', { class: 'nyx-o-cluster' },
          h('button', { class: 'nyx-button nyx-button--danger', type: 'button', onClick: () => this.setState({ confirming: true }) }, 'Supprimer')),
        back,
        h(Modal, {
          id: 'suppression', title: 'Supprimer cette tâche ?', size: 'sm', open: this.state.confirming, onClose: close,
          actions: [
            h('button', { key: 'non', class: 'nyx-button nyx-button--secondary', type: 'button', onClick: close }, 'Garder'),
            h('button', { key: 'oui', class: 'nyx-button nyx-button--danger', type: 'button', onClick: () => this.leave({ type: 'remove', id }, 'Tâche supprimée.') }, 'Supprimer'),
          ],
        }, h('p', null, task.title)));
    }
  }

  return { ListPage, TaskPage };
}
