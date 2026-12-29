/**
 * File des notifications (toasts) : « Session expirée : reconnectez-vous. »,
 * « Vous êtes déconnecté. »…
 *
 * Une notification survit à un changement de page : elle est créée avant la navigation et
 * affichée par la page suivante. Chaque page monte une région aria-live (composant
 * Toasts) qui la lit, puis la retire après un délai ou sur « Fermer ».
 */
export function createNotices() {
  let items = [];
  let next = 1;
  const listeners = new Set();
  const emit = () => {
    for (const listener of listeners) listener(items);
  };

  return {
    list: () => items,
    /** Même interface qu'un store de nyx-js : Component.connect() peut s'y abonner. */
    getState: () => items,
    /**
     * Ajoute un message ; renvoie son identifiant. Le type (info, success, warning, danger)
     * choisit la couleur et l'icône ; warning et danger restent affichés jusqu'à « Fermer ».
     */
    push(text, type = 'info') {
      const id = next;
      next += 1;
      items = [...items, { id, text, type }];
      emit();
      return id;
    },
    dismiss(id) {
      const kept = items.filter((item) => item.id !== id);
      if (kept.length === items.length) return;
      items = kept;
      emit();
    },
    subscribe(listener) {
      listeners.add(listener);
      return () => listeners.delete(listener);
    },
  };
}
