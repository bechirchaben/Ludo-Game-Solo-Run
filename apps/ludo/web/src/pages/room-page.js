import { Component, h } from '../nyx.js';
import { firstPlayerSentence, roomChanges, roomError, startState } from '../lobby/room.js';
import { GameSync } from '../sync/game-sync.js';
import { avatarBadge } from '../ui/avatar.js';
import { icon } from '../ui/icon.js';
import { SEATS, seatMarker } from '../ui/seat-marker.js';

const MAX_PLAYERS = 4;

/**
 * Page /salle/:id : salle d'attente en direct (S2-05, US-07 et US-08, maquette E3).
 *
 * - **État versionné** tenu à jour par `GameSync` (`GET …/state?since=V`, 304 si rien n'a
 *   changé) : toutes les 2 s, puis 5 s quand rien ne bouge. Une vue n'est acceptée que si
 *   elle est plus récente que celle affichée.
 * - **Annonces** : les arrivées, départs, « prêt », le nouvel hôte et le lancement sont lus
 *   par une région polie toujours présente ; tout ce qui change dans une réponse forme une
 *   seule annonce (pas de rafale). L'`Announcer` de nyx-js la remplacera (S3-09).
 * - **« Je suis prêt »** est une bascule (`aria-pressed`) ; **« Lancer la partie »** reste
 *   atteignable au clavier quand il est désactivé, avec sa raison reliée (`aria-describedby`) ;
 *   **« Quitter la salle »** demande confirmation (`<dialog>` natif, focus sur « Rester »).
 * - Une simple visite de l'adresse ne fait jamais rejoindre une salle : un joueur qui n'en
 *   est pas membre (403) retourne au salon.
 *
 * Partie lancée, la page annonce le premier joueur ; l'écran de partie arrive avec S2-09.
 *
 * @param {{ session: object, notices: object, room: object, rooms: object, layout: Function, fragment: Function, memberHeader: Function }} services
 */
export function createRoomPage({ session, notices, room, rooms, layout, fragment, memberHeader }) {
  return class RoomPage extends Component {
    constructor(props) {
      super(props);
      const gameId = Number(props.params?.id);
      this.state = {
        gameId,
        view: rooms.take(gameId),
        failed: false,
        lost: false,
        announcement: { id: 0, text: '' },
        banner: null,
        attempt: 0,
        pending: null,
        leaving: false,
      };
      this.dialog = null;
      this.startedTitle = null;
      this.focusStarted = false;
      this.setDialog = (element) => {
        this.dialog = element;
      };
      this.setStartedTitle = (element) => {
        this.startedTitle = element;
      };
    }

    onMount() {
      this.sync = new GameSync({
        load: (since, signal) => room.state(this.state.gameId, since, signal),
        view: this.state.view,
        onView: (view, known) => this.show(view, known),
        onError: (error) => this.pollFailed(error),
        onLost: () => this.setState({ lost: true }),
        onRestored: () => {
          notices.push('Connexion rétablie.');
          this.setState({ lost: false });
        },
      });
      this.sync.start();
    }

    onUnmount() {
      this.sync?.stop();
    }

    /** Lancement : les boutons disparaissent, le focus va au titre qui les remplace. */
    onUpdate() {
      if (!this.focusStarted || this.startedTitle === null) return;
      this.focusStarted = false;
      const active = globalThis.document.activeElement;
      if (active === null || active === globalThis.document.body) this.startedTitle.focus();
    }

    /** Affiche une vue plus récente (interrogation ou réponse à une action) et annonce ce qui a changé. */
    show(view, known) {
      if (view.status === 'cancelled') {
        this.exit('Cette salle a été fermée : 30 minutes sans activité.');
        return;
      }
      const text = roomChanges(known, view).join(' ');
      if (view.status === 'in_progress' && known?.status !== 'in_progress') {
        this.focusStarted = true;
        this.dialog?.close();
      }
      this.setState({
        view,
        failed: false,
        announcement: text === '' ? this.state.announcement : { id: this.state.announcement.id + 1, text },
      });
    }

    pollFailed(error) {
      if (this.redirected(error)) return;
      this.setState({ failed: this.state.view === null });
    }

    /** Session expirée, ou joueur qui n'est pas (ou plus) dans la partie : on ne reste pas ici. */
    redirected(error) {
      if (error?.status === 401) {
        this.sync?.stop();
        session.close();
        notices.push('Votre session a expiré. Reconnectez-vous.');
        this.props.router.navigate(`/connexion?retour=${encodeURIComponent(`/salle/${this.state.gameId}`)}`, { replace: true });
        return true;
      }
      if (error?.status === 403 && error.code === 'NOT_A_MEMBER') {
        this.exit('Vous n\'êtes pas dans cette partie. Choisissez-en une dans le salon.');
        return true;
      }
      if (error?.status === 404) {
        this.exit('Cette partie n\'existe pas ou n\'est plus ouverte.');
        return true;
      }
      return false;
    }

    exit(message) {
      this.sync?.stop();
      notices.push(message);
      this.props.router.navigate('/salon', { replace: true });
    }

    /** Une seule demande à la fois ; un refus s'affiche dans le bandeau et recharge l'état. */
    async run(pending, call) {
      if (this.state.pending !== null) return;
      this.setState({ pending, banner: null });
      try {
        const view = await this.request(call);
        this.setState({ pending: null });
        this.sync.accept(view);
      } catch (error) {
        if (error?.code === 'ABORTED' || this.redirected(error)) return;
        this.setState({ pending: null, banner: roomError(error), attempt: this.state.attempt + 1 });
        this.sync?.now();
      }
    }

    toggleReady(isReady) {
      return this.run('ready', (signal) => room.ready(this.state.gameId, isReady, signal));
    }

    startGame() {
      if (!startState(this.state.view).canStart) return undefined;
      return this.run('start', (signal) => room.start(this.state.gameId, signal));
    }

    async leave() {
      this.dialog?.close();
      if (this.state.pending !== null) return;
      // L'interrogation s'arrête d'abord : elle recevrait sinon un 403 juste après le départ.
      this.sync?.stop();
      this.setState({ pending: 'leave', banner: null });
      try {
        await this.request((signal) => room.leave(this.state.gameId, signal));
        this.exit('Vous avez quitté la salle.');
      } catch (error) {
        if (error?.code === 'ABORTED' || this.redirected(error)) return;
        this.setState({ pending: null, banner: roomError(error), attempt: this.state.attempt + 1 });
        this.sync?.start();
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
      const waiting = view.status !== 'in_progress';
      const items = view.players.map((player) => {
        const seat = SEATS[player.color];
        const isMe = player.seat === view.me.seat;
        return h('li', { key: `joueur-${player.user.id}`, class: 'ludo-roster__item' },
          seatMarker(player.color),
          avatarBadge(player.user.avatar, 'sm'),
          h('span', { class: 'ludo-roster__name' }, player.user.nickname, isMe ? ' (vous)' : ''),
          h('span', { class: 'ludo-muted' }, `${seat.label} (${seat.letter})`),
          h('span', { class: 'ludo-roster__chips' },
            player.isHost ? h('span', { class: 'nyx-chip' }, icon('crown'), 'Hôte') : null,
            waiting ? h('span', { class: `nyx-chip nyx-chip--${player.isReady ? 'success' : 'muted'}` },
              player.isReady ? icon('check') : null, player.isReady ? 'Prêt' : 'Pas prêt') : null));
      });
      for (let seat = view.players.length; waiting && seat < MAX_PLAYERS; seat += 1) {
        items.push(h('li', { key: `libre-${seat}`, class: 'ludo-roster__item ludo-roster__item--free' }, 'Place libre : en attente d\'un joueur'));
      }
      return h('ul', { class: 'ludo-roster' }, items);
    }

    actions(view) {
      const { pending } = this.state;
      const isReady = view.players.find((player) => player.seat === view.me.seat)?.isReady === true;
      const { canStart, hint } = startState(view);
      const busy = pending !== null;
      return h('div', { class: 'ludo-room__actions' },
        h('button', {
          type: 'button',
          class: 'nyx-button',
          'aria-pressed': isReady ? 'true' : 'false',
          'aria-disabled': busy ? 'true' : null,
          onClick: () => this.toggleReady(!isReady),
        }, isReady ? icon('check') : null, 'Je suis prêt'),
        h('button', {
          type: 'button',
          class: 'nyx-button nyx-button--primary',
          'aria-disabled': busy || !canStart ? 'true' : null,
          'aria-describedby': 'raison-lancer',
          onClick: () => this.startGame(),
        }, pending === 'start' ? 'Lancement…' : 'Lancer la partie'),
        h('button', {
          type: 'button',
          class: 'nyx-button',
          'aria-haspopup': 'dialog',
          'aria-disabled': busy ? 'true' : null,
          onClick: () => { if (this.state.pending === null) this.dialog?.showModal(); },
        }, 'Quitter la salle'),
        h('p', { id: 'raison-lancer', class: 'ludo-muted ludo-room__hint' }, hint));
    }

    /** <dialog> natif : focus gardé à l'intérieur, Échap ferme, retour du focus sur le bouton. */
    confirmation(view) {
      const alone = view.players.length === 1;
      return h('dialog', { class: 'nyx-modal', 'aria-labelledby': 'titre-quitter', 'aria-describedby': 'texte-quitter', ref: this.setDialog },
        h('h2', { id: 'titre-quitter' }, 'Quitter la salle ?'),
        h('p', { id: 'texte-quitter' }, alone
          ? 'Il n\'y a personne d\'autre dans la salle : elle sera fermée.'
          : 'Votre place sera libérée pour un autre joueur.'),
        h('div', { class: 'nyx-modal__actions' },
          h('button', { type: 'button', class: 'nyx-button', onClick: () => this.dialog?.close() }, 'Rester'),
          h('button', { type: 'button', class: 'nyx-button nyx-button--danger', onClick: () => this.leave() }, 'Quitter')));
    }

    started(view) {
      return h('section', { class: 'nyx-tile ludo-room__started', 'aria-labelledby': 'titre-lancee' },
        h('h2', { id: 'titre-lancee', tabindex: '-1', ref: this.setStartedTitle }, 'La partie commence'),
        h('p', null, h('strong', null, firstPlayerSentence(view)), ' Premier joueur tiré au sort.'),
        h('p', { class: 'ludo-muted' }, 'Le plateau de jeu n\'est pas encore disponible dans cette version.'));
    }

    content() {
      const { view, failed } = this.state;
      if (view === null) {
        return failed
          ? h('p', { class: 'ludo-muted' }, 'La salle n\'a pas pu être chargée : nouvelle tentative en cours.')
          : h('p', { class: 'ludo-muted', role: 'status' }, 'Chargement de la salle…');
      }
      const inProgress = view.status === 'in_progress';
      return h('div', { class: 'ludo-room' },
        h('div', { class: 'ludo-room__main' },
          inProgress ? this.started(view) : null,
          h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-joueurs' },
            h('h2', { id: 'titre-joueurs' }, inProgress ? `Joueurs (${view.players.length})` : `Joueurs (${view.players.length} sur ${MAX_PLAYERS})`),
            this.players(view)),
          inProgress ? null : this.actions(view)),
        inProgress ? null : h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-invitation' },
          h('h2', { id: 'titre-invitation' }, 'Inviter des joueurs'),
          this.invitation(view)),
        inProgress ? null : this.confirmation(view));
    }

    render() {
      const { view, lost, banner, attempt, announcement } = this.state;
      const host = view?.players.find((player) => player.isHost)?.user.nickname;
      return fragment(layout(memberHeader(this, 'salon'),
        h('h1', null, host ? `Partie de ${host}` : 'Salle d\'attente'),
        // Région toujours présente : un lecteur d'écran ne lit que ce qui change dedans.
        h('div', { class: 'nyx-u-visually-hidden ludo-room__live', 'aria-live': 'polite' },
          announcement.text === '' ? null : h('p', { key: `annonce-${announcement.id}` }, announcement.text)),
        lost ? h('div', { class: 'nyx-banner nyx-banner--warning', role: 'status' },
          icon('wifi-off'), h('p', null, 'Connexion perdue, nouvelle tentative…')) : null,
        banner === null ? null : h('div', { key: `refus-${attempt}`, class: 'nyx-banner nyx-banner--danger', role: 'alert' },
          icon('circle-alert'), h('p', null, banner)),
        this.content()));
    }
  };
}
