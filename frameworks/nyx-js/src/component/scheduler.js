import { report } from '../config.js';
import { DEPTH, DIRTY, RERENDER } from './hooks.js';

/**
 * Ordonnanceur des rendus (nyx-js.md § 3.2, étapes 2 et 3).
 * Les composants à redessiner sont rangés dans un Set, et un seul rendu est programmé
 * par microtâche : dix setState dans le même gestionnaire donnent un seul rendu.
 */
const queue = new Set();
let scheduled = false;

export function schedule(instance) {
  queue.add(instance);
  if (!scheduled) {
    scheduled = true;
    queueMicrotask(flush);
  }
}

/**
 * Du parent vers l'enfant : un enfant déjà redessiné par son parent n'est plus marqué
 * et sort de la file. Une erreur de rendu est signalée sans arrêter les autres.
 */
function flush() {
  scheduled = false;
  const batch = [...queue].sort((a, b) => a[DEPTH] - b[DEPTH]);
  queue.clear();
  for (const instance of batch) {
    if (!instance[DIRTY]) continue;
    try {
      instance[RERENDER]();
    } catch (error) {
      instance[DIRTY] = false;
      report(error);
    }
  }
}
