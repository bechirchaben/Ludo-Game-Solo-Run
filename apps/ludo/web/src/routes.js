/**
 * Table des routes (nyx-js, routeur à l'API History). Les gardes renvoient true ou
 * l'adresse où aller : un visiteur non connecté est envoyé à la connexion, avec l'adresse
 * demandée en retour ; un joueur connecté n'a rien à faire sur les formulaires.
 */
export function createRoutes(session, pages) {
  const signedOut = () => (session.isOpen() ? '/salon' : true);
  const member = (match) => (session.isOpen() ? true : `/connexion?retour=${encodeURIComponent(match.url)}`);

  return [
    { path: '/', view: pages.LobbyPage, guard: () => (session.isOpen() ? '/salon' : '/connexion') },
    { path: '/connexion', view: pages.LoginPage, title: 'Connexion', guard: signedOut },
    { path: '/inscription', view: pages.RegisterPage, title: 'Créer un compte', guard: signedOut },
    { path: '/salon', view: pages.LobbyPage, title: 'Salon', guard: member },
    { path: '/salle/:id', view: pages.RoomPage, title: 'Salle de jeu', guard: member },
    { path: '/salle/:id/rejeu', view: pages.ReplayPage, title: 'Rejeu', guard: member },
    { path: '/profil', view: pages.ProfilePage, title: 'Profil', guard: member },
    { path: '/classement', view: pages.LeaderboardPage, title: 'Classement général', guard: member },
  ];
}
