import { Component, h } from '../nyx.js';
import { icon } from '../ui/icon.js';
import { SEATS, seatMarker } from '../ui/seat-marker.js';

const MAX_PLAYERS = 4;

/**
 * Page /salle/:id (S2-04, maquette E3) : **première version** de la salle d'attente, celle
 * où l'on arrive après avoir créé ou rejoint une partie (US-05, critère 1 ; US-06, critère 1).
 *
 * - Affiche la vue reçue à la création ou à l'arrivée (rooms) : hôte, code d'une partie
 *   privée avec « Copier », places occupées (marqueur de siège : couleur, forme, lettre) et
 *   places libres.
 * - Après un rechargement, la vue est redemandée seulement si le joueur est bien dans cette
 *   partie (`currentGameId` du profil) : rejoindre est idempotent pour un membre. Sinon,
 *   retour au salon. Une simple visite de l'adresse ne fait donc jamais rejoindre une salle.
 *
 * La mise à jour en direct, « Prêt », « Lancer » et « Quitter » arrivent avec S2-05 (#42),
 * sur l'état versionné de S2-06 (#43).
 *
 * @param {{ session: object, notices: object, accounts: object, lobby: object, rooms: object, layout: Function, fragment: Function, memberHeader: Function }} services
 */
export function createRoomPage({ session, notices, accounts, lobby, rooms, layout, fragment, memberHeader }) {
  return class RoomPage extends Component {
    constructor(props) {
      super(props);
      const gameId = Number(props.params?.id);
      const view = rooms.take(gameId);
      this.state = { gameId, view, status: view ? 'ready' : 'loading', leaving: false };
    }

    onMount() {
      if (this.state.view === null) this.load();
    }

    async load() {
      const { gameId } = this.state;
      try {
        const me = await this.request((signal) => accounts.me(signal));
        if (me.currentGameId !== gameId) {
          notices.push('Vous n\'êtes pas dans cette partie. Choisissez-en une dans le salon.');
          this.props.router.navigate('/salon', { replace: true });
          return;
        }
        const view = await this.request((signal) => lobby.join({ gameId }, signal));
        this.setState({ view, status: 'ready' });
      } catch (error) {
        if (error?.code === 'ABORTED') return;
        if (error?.status === 401) {
          session.close();
          notices.push('Votre session a expiré. Reconnectez-vous.');
          this.props.router.navigate(`/connexion?retour=${encodeURIComponent(`/salle/${gameId}`)}`, { replace: true });
          return;
        }
        this.setState({ status: 'error' });
      }
    }

    async copy(code) {
      try {
        await globalThis.navigator.clipboard.writeText(code);
        notices.push(`Code ${code} copié.`);
      } catch {
        notices.push(`La copie a échoué : notez le code ${code}.`);
      }
    }

    invitation(view) {
      if (!view.code) {
        return h('p', { class: 'ludo-muted' }, 'Partie publique : elle est visible dans le salon des autres joueurs.');
      }
      return h('div', { class: 'ludo-invite' },
        h('p', { class: 'ludo-invite__label', id: 'libelle-code' }, 'Code d\'invitation'),
        h('p', { class: 'ludo-invite__code', 'aria-labelledby': 'libelle-code' }, view.code),
        h('button', { type: 'button', class: 'nyx-button', onClick: () => this.copy(view.code) }, icon('copy'), 'Copier le code'),
        h('p', { class: 'ludo-muted ludo-invite__help' }, 'Partie privée : seuls les joueurs qui ont ce code peuvent la rejoindre.'));
    }

    players(view) {
      const items = view.players.map((player) => {
        const seat = SEATS[player.color];
        const isMe = player.seat === view.me.seat;
        return h('li', { key: `place-${player.seat}`, class: 'ludo-roster__item' },
          seatMarker(player.color),
          h('span', { class: 'ludo-roster__name' }, player.user.nickname, isMe ? ' (vous)' : ''),
          h('span', { class: 'ludo-muted' }, `${seat.label} (${seat.letter})`),
          player.isHost ? h('span', { class: 'nyx-chip' }, icon('crown'), 'Hôte') : null,
          h('span', { class: 'nyx-chip nyx-chip--muted' }, player.isReady ? 'Prêt' : 'Pas prêt'));
      });
      for (let seat = view.players.length; seat < MAX_PLAYERS; seat += 1) {
        items.push(h('li', { key: `libre-${seat}`, class: 'ludo-roster__item ludo-roster__item--free' }, 'Place libre'));
      }
      return h('ul', { class: 'ludo-roster' }, items);
    }

    content() {
      const { status, view } = this.state;
      if (status === 'loading') return h('p', { class: 'ludo-muted', role: 'status' }, 'Chargement de la salle…');
      if (status === 'error') {
        return h('div', { class: 'nyx-banner nyx-banner--danger', role: 'alert' },
          icon('circle-alert'),
          h('p', null, 'La salle n\'a pas pu être chargée. Vérifiez votre connexion, puis réessayez.'),
          h('button', { type: 'button', class: 'nyx-button', onClick: () => { this.setState({ status: 'loading' }); this.load(); } }, 'Réessayer'));
      }
      return h('div', { class: 'ludo-room' },
        h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-joueurs' },
          h('h2', { id: 'titre-joueurs' }, `Joueurs (${view.players.length} sur ${MAX_PLAYERS})`),
          this.players(view),
          h('p', { class: 'ludo-muted' }, 'La partie se joue à 3 ou 4 joueurs.')),
        h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-invitation' },
          h('h2', { id: 'titre-invitation' }, 'Inviter des joueurs'),
          this.invitation(view)),
        h('p', null, h('a', { href: '/salon' }, 'Revenir au salon')));
    }

    render() {
      const { view } = this.state;
      const host = view?.players.find((player) => player.isHost)?.user.nickname;
      return fragment(layout(memberHeader(this, 'salon'),
        h('h1', null, host ? `Partie de ${host}` : 'Salle d\'attente'),
        this.content()));
    }
  };
}
