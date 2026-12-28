import { Component, h } from '../nyx.js';
import { safeReturn } from '../account/account-api.js';
import { NICKNAME_HELP, validateLogin, validateRegister } from '../account/rules.js';
import { AppHeader } from '../ui/app-header.js';
import { icon } from '../ui/icon.js';
import { Toasts } from '../ui/toasts.js';
import { AccountForm } from './account-form.js';
import { createProfilePage } from './profile-page.js';

/**
 * Pages de l'application (S2-02 : E1 Connexion, inscription, salon provisoire ; S2-03 : E6 Profil).
 *
 * Les pages sont fabriquées avec les services de l'application (session, notifications,
 * API) : pas de variable globale, et un test peut leur passer des doublures. Le routeur
 * leur donne en plus params, query, url et router.
 *
 * @param {{ session: object, notices: object, accounts: object }} services
 */
export function createPages({ session, notices, accounts }) {
  /** Gabarit commun : en-tête, contenu principal (cible du lien d'évitement), notifications. */
  const layout = (header, ...content) => [
    header,
    h('main', { id: 'contenu', class: 'ludo-main' }, ...content),
    h(Toasts, { notices }),
  ];
  const fragment = (children) => h('div', { class: 'ludo-page' }, ...children);

  /**
   * Déconnexion depuis une page de joueur connecté : le bouton reste focalisable mais
   * inactif pendant l'appel (état `leaving` de la page).
   */
  const logout = async (page) => {
    if (page.state.leaving) return;
    page.setState({ leaving: true });
    try {
      await accounts.logout();
    } catch {
      // Jeton déjà expiré ou serveur injoignable : la session est fermée ici quand même.
    }
    session.close();
    notices.push('Vous êtes déconnecté.');
    page.props.router.navigate('/connexion', { replace: true });
  };

  /** En-tête d'une page de joueur connecté : navigation (page courante), avatar, déconnexion. */
  const memberHeader = (page, current) => h(AppHeader, {
    user: session.user() ?? undefined,
    current,
    onLogout: () => logout(page),
    busy: page.state.leaving === true,
  });

  /** Ouvre la session reçue, puis va à l'adresse de retour. */
  const enter = (router, query, response, message) => {
    session.open(response);
    if (message) notices.push(message);
    router.navigate(safeReturn(query.retour), { replace: true });
  };

  /** Lien vers l'autre formulaire, en gardant l'adresse de retour. */
  const otherForm = (path, query) => (query.retour ? `${path}?retour=${encodeURIComponent(safeReturn(query.retour))}` : path);

  const pitch = () => h('section', { class: 'nyx-tile nyx-tile--sunken ludo-auth__pitch', 'aria-labelledby': 'presentation' },
    h('h2', { id: 'presentation', class: 'ludo-auth__pitch-title' }, 'Ludo: Realm of Shadows'),
    h('p', null, 'Un Ludo tactique pour 3 ou 4 joueurs : quatre personnages à capacités, des cartes, et une nuit qui change les règles.'),
    h('ul', { class: 'ludo-features' },
      [['chevalier', 'Cheval, Chevalier, Mage et Voleur : chacun sa capacité.'],
        ['soleil', 'Des cartes Jour pour avancer, piéger ou gêner les autres.'],
        ['lune', 'Toutes les 5 manches, la nuit tombe : pièges et cartes Sombres.']]
        .map(([name, text]) => h('li', { key: name }, icon(name), h('span', null, text)))));

  class LoginPage extends Component {
    render() {
      const { router, query } = this.props;
      return fragment(layout(h(AppHeader, {}),
        h('div', { class: 'ludo-auth' },
          h('section', { class: 'nyx-tile ludo-auth__form', 'aria-labelledby': 'titre-connexion' },
            h('h1', { id: 'titre-connexion' }, 'Connexion'),
            h(AccountForm, {
              id: 'connexion',
              fields: [
                { name: 'email', label: 'Adresse e-mail', type: 'email', autocomplete: 'username' },
                { name: 'password', label: 'Mot de passe', type: 'password', autocomplete: 'current-password' },
              ],
              validate: validateLogin,
              send: accounts.login,
              onSuccess: (response) => enter(router, query, response, null),
              submitLabel: 'Se connecter',
              pendingLabel: 'Connexion…',
            }),
            h('p', null, 'Pas encore de compte ? ', h('a', { href: otherForm('/inscription', query) }, 'Créer un compte'))),
          pitch())));
    }
  }

  class RegisterPage extends Component {
    render() {
      const { router, query } = this.props;
      return fragment(layout(h(AppHeader, {}),
        h('div', { class: 'ludo-auth' },
          h('section', { class: 'nyx-tile ludo-auth__form', 'aria-labelledby': 'titre-inscription' },
            h('h1', { id: 'titre-inscription' }, 'Créer un compte'),
            h('p', { class: 'ludo-muted' }, 'Tous les champs sont obligatoires.'),
            h(AccountForm, {
              id: 'inscription',
              fields: [
                { name: 'email', label: 'Adresse e-mail', type: 'email', autocomplete: 'email' },
                { name: 'nickname', label: 'Pseudonyme', type: 'text', autocomplete: 'nickname', help: NICKNAME_HELP },
                { name: 'password', label: 'Mot de passe', type: 'password', autocomplete: 'new-password', help: '12 à 64 caractères.' },
              ],
              validate: validateRegister,
              send: accounts.register,
              onSuccess: (response) => enter(router, query, response, `Compte créé. Bienvenue, ${response.user.nickname} !`),
              submitLabel: 'Créer mon compte',
              pendingLabel: 'Création du compte…',
            }),
            h('p', null, 'Déjà un compte ? ', h('a', { href: otherForm('/connexion', query) }, 'Se connecter'))),
          pitch())));
    }
  }

  /** Salon provisoire : la liste des parties arrive avec S2-04. */
  class LobbyPage extends Component {
    constructor(props) {
      super(props);
      this.state = { leaving: false };
    }

    render() {
      const user = session.user();
      return fragment(layout(memberHeader(this, 'salon'),
        h('h1', null, 'Salon'),
        h('section', { class: 'nyx-tile' },
          h('p', null, `Bienvenue, ${user?.nickname ?? ''}. Vous êtes connecté.`),
          h('p', { class: 'ludo-muted' }, 'La liste des parties ouvertes et la création de partie arrivent au prochain incrément (ticket S2-04).'))));
    }
  }

  class NotFoundPage extends Component {
    render() {
      return fragment(layout(h(AppHeader, { user: session.user() ?? undefined }),
        h('h1', null, 'Page introuvable'),
        h('p', null, 'Cette adresse ne correspond à aucune page. ', h('a', { href: '/' }, 'Revenir à l\'accueil'))));
    }
  }

  const ProfilePage = createProfilePage({ session, notices, accounts, layout, fragment, memberHeader });

  return { LoginPage, RegisterPage, LobbyPage, ProfilePage, NotFoundPage };
}
