import { h } from '../nyx.js';

/**
 * Avatar (composant G9) : un disque avec l'initiale de l'animal choisi (maquettes E2 à E6).
 *
 * Toujours décoratif (aria-hidden) : le nom de l'animal ou le pseudonyme est écrit à côté.
 * Plusieurs animaux ont la même initiale (Chat, Corbeau, Cerf) : c'est le nom écrit qui les
 * distingue, jamais le disque seul.
 *
 * @param {{ label: string } | null | undefined} avatar
 * @param {'sm' | 'md' | 'lg'} size
 */
export function avatarBadge(avatar, size = 'md') {
  const initial = typeof avatar?.label === 'string' && avatar.label !== '' ? avatar.label[0].toUpperCase() : '?';
  return h('span', { class: `nyx-avatar nyx-avatar--${size}`, 'aria-hidden': 'true' }, initial);
}
