import { Component, T, h } from '../nyx.js';
import { avatarBadge } from './avatar.js';
import { icon } from './icon.js';

/** Pages de la navigation principale (gabarit des maquettes). */
const NAVIGATION = [
  { key: 'salon', href: '/salon', label: 'Salon' },
  { key: 'profil', href: '/profil', label: 'Profil' },
  { key: 'classement', href: '/classement', label: 'Classement' },
];

/**
 * En-tête commun (gabarit des maquettes) : lien d'évitement, marque, et pour un joueur
 * connecté la navigation, son avatar, son pseudonyme et « Se déconnecter ».
 *
 * La page courante est marquée `aria-current="page"` (annoncée « page actuelle ») et
 * soulignée : l'information ne dépend pas de la couleur.
 *
 * Pendant une partie (`onAbandon`), l'en-tête est réduit : ni navigation ni déconnexion, qui
 * feraient quitter la partie par erreur, mais « Abandonner » (S3-04, maquette E4).
 */
export class AppHeader extends Component {
  static props = {
    user: T.shape({ nickname: T.string }).optional,
    current: T.oneOf(['salon', 'profil', 'classement']).optional,
    onLogout: T.func.optional,
    onAbandon: T.func.optional,
    busy: T.boolean.optional,
  };

  render() {
    const { user, current, onLogout, onAbandon, busy = false } = this.props;
    const reduced = onAbandon !== undefined;
    return h('header', { class: 'ludo-header' },
      h('div', { class: 'ludo-header__bar' },
        h('a', { class: 'ludo-skip', href: '#contenu' }, 'Aller au contenu'),
        h('a', { class: 'ludo-brand', href: '/' },
          icon('lune', 'ludo-brand__mark'),
          h('span', null, 'Ludo: Realm of Shadows')),
        reduced ? h('button', {
          key: 'abandonner',
          type: 'button',
          class: 'nyx-button nyx-button--danger',
          'aria-haspopup': 'dialog',
          'aria-disabled': busy ? 'true' : null,
          onClick: onAbandon,
        }, icon('flag'), 'Abandonner') : null,
        user && !reduced ? h('nav', { class: 'ludo-nav', 'aria-label': 'Navigation principale' },
          NAVIGATION.map((item) => h('a', {
            key: item.key,
            class: 'ludo-nav__link',
            href: item.href,
            'aria-current': item.key === current ? 'page' : null,
          }, item.label))) : null,
        user && !reduced ? h('div', { class: 'ludo-user' },
          avatarBadge(user.avatar, 'sm'),
          h('span', { class: 'ludo-user__name' }, user.nickname),
          h('button', {
            type: 'button',
            class: 'nyx-button nyx-button--ghost',
            'aria-disabled': busy ? 'true' : null,
            onClick: onLogout,
          }, icon('log-out'), 'Se déconnecter')) : null));
  }
}
