import { Component, T, h } from '../nyx.js';
import { avatarBadge } from './avatar.js';
import { icon } from './icon.js';

/** Pages de la navigation principale (gabarit des maquettes) ; le classement arrive avec S3-06. */
const NAVIGATION = [
  { key: 'salon', href: '/salon', label: 'Salon' },
  { key: 'profil', href: '/profil', label: 'Profil' },
];

/**
 * En-tête commun (gabarit des maquettes) : lien d'évitement, marque, et pour un joueur
 * connecté la navigation, son avatar, son pseudonyme et « Se déconnecter ».
 *
 * La page courante est marquée `aria-current="page"` (annoncée « page actuelle ») et
 * soulignée : l'information ne dépend pas de la couleur.
 */
export class AppHeader extends Component {
  static props = {
    user: T.shape({ nickname: T.string }).optional,
    current: T.oneOf(['salon', 'profil']).optional,
    onLogout: T.func.optional,
    busy: T.boolean.optional,
  };

  render() {
    const { user, current, onLogout, busy = false } = this.props;
    return h('header', { class: 'ludo-header' },
      h('div', { class: 'ludo-header__bar' },
        h('a', { class: 'ludo-skip', href: '#contenu' }, 'Aller au contenu'),
        h('a', { class: 'ludo-brand', href: '/' },
          icon('lune', 'ludo-brand__mark'),
          h('span', null, 'Ludo: Realm of Shadows')),
        user ? h('nav', { class: 'ludo-nav', 'aria-label': 'Navigation principale' },
          NAVIGATION.map((item) => h('a', {
            key: item.key,
            class: 'ludo-nav__link',
            href: item.href,
            'aria-current': item.key === current ? 'page' : null,
          }, item.label))) : null,
        user ? h('div', { class: 'ludo-user' },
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
