import { Component, T, h } from '../nyx.js';
import { icon } from './icon.js';

/**
 * En-tête commun (gabarit des maquettes) : lien d'évitement, marque, et pour un joueur
 * connecté son pseudonyme et « Se déconnecter ».
 */
export class AppHeader extends Component {
  static props = {
    user: T.shape({ nickname: T.string }).optional,
    onLogout: T.func.optional,
    busy: T.boolean.optional,
  };

  render() {
    const { user, onLogout, busy = false } = this.props;
    return h('header', { class: 'ludo-header' },
      h('div', { class: 'ludo-header__bar' },
        h('a', { class: 'ludo-skip', href: '#contenu' }, 'Aller au contenu'),
        h('a', { class: 'ludo-brand', href: '/' },
          icon('lune', 'ludo-brand__mark'),
          h('span', null, 'Ludo: Realm of Shadows')),
        user ? h('div', { class: 'ludo-user' },
          h('span', { class: 'ludo-user__name' }, user.nickname),
          h('button', {
            type: 'button',
            class: 'nyx-button nyx-button--ghost',
            'aria-disabled': busy ? 'true' : null,
            onClick: onLogout,
          }, icon('log-out'), 'Se déconnecter')) : null));
  }
}
