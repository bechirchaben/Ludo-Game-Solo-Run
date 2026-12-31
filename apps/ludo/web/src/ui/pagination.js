import { h } from '../nyx.js';
import { icon } from './icon.js';

/**
 * Pagination (classement général, historique) : « Précédent », « Page 1 sur 3 », « Suivant ».
 *
 * Au bout, le bouton reste atteignable (`aria-disabled`) : un bouton `disabled` perdrait le
 * focus au moment où l'on arrive sur la première ou la dernière page. Le numéro est dans une
 * région polie : le changement de page est annoncé.
 *
 * @param {{ page: number, totalPages: number, label: string, onPage: (page: number) => void }} options
 */
export function pagination({ page, totalPages, label, onPage }) {
  if (totalPages <= 1 && page <= 1) return null;
  const last = Math.max(1, totalPages);
  const button = (key, text, name, target) => {
    const open = target >= 1 && target <= last && target !== page;
    return h('button', {
      key,
      type: 'button',
      class: 'nyx-button',
      'aria-disabled': open ? null : 'true',
      onClick: () => {
        if (open) onPage(target);
      },
    }, icon(name), text);
  };
  return h('nav', { class: 'ludo-pagination', 'aria-label': label },
    // Une page trop loin (adresse écrite à la main) revient à la dernière.
    button('precedent', 'Précédent', 'chevron-left', Math.min(page - 1, last)),
    h('p', { key: 'page', role: 'status' }, `Page ${page} sur ${last}`),
    button('suivant', 'Suivant', 'chevron-right', page + 1));
}
