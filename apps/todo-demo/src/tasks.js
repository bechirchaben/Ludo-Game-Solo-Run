/** Tâches : état, actions et stockage. Aucun accès au DOM. */
export const FILTERS = [
  { id: '', label: 'Toutes', keep: () => true },
  { id: 'a-faire', label: 'À faire', keep: (task) => !task.done },
  { id: 'faites', label: 'Faites', keep: (task) => task.done },
];
export const visibleTasks = (tasks, id = '') => tasks.filter((FILTERS.find((f) => f.id === id) ?? FILTERS[0]).keep);

const nextId = (items) => Math.max(0, ...items.map((item) => item.id)) + 1;

/** Reducer pur : { tasks: [{ id, title, done }], notices: [{ id, type, text }] }. */
export function reducer(state, action) {
  const { tasks, notices } = state;
  switch (action.type) {
    case 'add':
      return { ...state, tasks: [...tasks, { id: nextId(tasks), title: action.title, done: false }] };
    case 'change':
      return { ...state, tasks: tasks.map((task) => (task.id === action.id ? { ...task, ...action.changes } : task)) };
    case 'remove':
      return { ...state, tasks: tasks.filter((task) => task.id !== action.id) };
    case 'notify':
      return { ...state, notices: [...notices, { id: nextId(notices), type: 'success', text: action.text }] };
    case 'dismiss':
      return { ...state, notices: notices.filter((notice) => notice.id !== action.id) };
    default:
      return state;
  }
}

const KEY = 'nyx-taches';
const isTask = (t) => Number.isInteger(t?.id) && typeof t.title === 'string' && typeof t.done === 'boolean';

/** Un stockage refusé, vide ou abîmé donne une liste vide, jamais une page en erreur. */
export function loadTasks(storage) {
  try {
    return JSON.parse(storage().getItem(KEY)).filter(isTask);
  } catch {
    return [];
  }
}

export function saveTasks(storage, tasks) {
  try {
    storage().setItem(KEY, JSON.stringify(tasks));
  } catch {
    // Stockage refusé ou plein : les tâches vivent jusqu'à la fermeture de la page.
  }
}
