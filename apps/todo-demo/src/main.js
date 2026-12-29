import { Router, configure, createStore } from './nyx.js';
import { createPages } from './pages.js';
import { loadTasks, reducer, saveTasks } from './tasks.js';

configure({ dev: ['localhost', '127.0.0.1'].includes(window.location.hostname) });

const storage = () => window.localStorage;
const store = createStore(reducer, { tasks: loadTasks(storage), notices: [] });
store.subscribe(({ tasks }) => saveTasks(storage, tasks));

const { ListPage, TaskPage } = createPages(store);
new Router({
  appName: 'Démo nyx',
  routes: [
    { path: '/', view: ListPage, title: 'Mes tâches' },
    { path: '/taches/:id', view: TaskPage, title: 'Modifier la tâche' },
  ],
}).start(document.getElementById('app'));
