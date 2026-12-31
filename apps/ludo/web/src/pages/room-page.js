import { Component, Modal, createIdempotencyKey, h } from '../nyx.js';
import { ChatFeed } from '../chat/chat-feed.js';
import { createIntents, isUnknownOutcome } from '../game/intents.js';
import { isPlaying, leaveMode, timeAlert } from '../game/presence.js';
import { gameChanges, gameError } from '../game/story.js';
import { roomChanges, roomError, startState } from '../lobby/room.js';
import { invitationTo, rematchError } from '../results/results.js';
import { GameSync } from '../sync/game-sync.js';
import { avatarBadge } from '../ui/avatar.js';
import { Chat } from '../ui/chat.js';
import { icon } from '../ui/icon.js';
import { SEATS, seatMarker } from '../ui/seat-marker.js';
import { GameScreen } from './game-screen.js';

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
 *   **« Quitter la salle »** demande confirmation (`Modal` de nyx-js, focus sur « Rester »).
 * - Une simple visite de l'adresse ne fait jamais rejoindre une salle : un joueur qui n'en
 *   est pas membre (403) retourne au salon.
 *
 * Partie lancée (S2-09), la même adresse montre l'écran de partie (`GameScreen`) : la page garde
 * la synchronisation, les annonces et l'envoi ; une action à la fois, une clé par intention.
 *
 * Minuteur et abandon (S3-04) : les seuils du compte à rebours sont annoncés pendant mon tour
 * seulement, à 10 s dans la région polie, à 5 s dans la région immédiate ; « Abandonner »
 * demande confirmation (focus sur « Continuer la partie »).
 *
 * Discussion (S3-05) : interrogée à part, toutes les 3 s ; ouverte en salle d'attente, repliée
 * au lancement. Ses nouveaux messages ont leur propre région polie, pour ne pas remplacer une
 * annonce du jeu qui vient d'être écrite.
 *
 * Revanche (S3-06) : la proposition d'un joueur augmente la version de la partie finie ; la page
 * la reçoit par l'interrogation habituelle, cherche alors l'invitation du joueur, et le bouton
 * « Revanche » devient « Accepter » et « Refuser ».
 *
 * @param {{ session: object, notices: object, room: object, game: object, chat: object, results: object, rooms: object, layout: Function, fragment: Function, memberHeader: Function }} services
 */
export function createRoomPage({ session, notices, room, game, chat, results, rooms, layout, fragment, memberHeader }) {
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
        urgent: '',
        news: { id: 0, text: '' },
        banner: null,
        attempt: 0,
        pending: null,
        leaving: false,
        confirming: false,
        invitation: undefined,
      };
      this.intents = createIntents(createIdempotencyKey);
      this.play = (action) => this.act(action);
      this.launched = false;
      this.propose = () => this.proposeRematch();
      this.answer = (invitation, status) => this.answerRematch(invitation, status);
      this.feed = new ChatFeed({
        api: chat,
        gameId,
        userId: session.user()?.id,
        onAnnounce: (text) => this.setState({ news: { id: this.state.news.id + 1, text } }),
        onExpired: (error) => this.redirected(error),
      });
      if (this.state.view !== null) this.unfoldChat(this.state.view);
      this.thankReport = () => notices.push('Message signalé. L\'équipe de modération l\'examinera.', 'success');
      this.serverNow = () => Date.now() + (this.sync?.offset ?? 0);
      this.warnTime = (seconds) => this.announceTime(seconds);
      this.askLeave = () => {
        if (this.state.pending === null) this.setState({ confirming: true });
      };
      this.stay = () => this.setState({ confirming: false });
    }

    onMount() {
      this.sync = new GameSync({
        load: (since, signal) => room.state(this.state.gameId, since, signal),
        view: this.state.view,
        onView: (view, known) => this.show(view, known),
        onError: (error) => this.pollFailed(error),
        onLost: () => this.setState({ lost: true }),
        onRestored: () => {
          notices.push('Connexion rétablie.', 'success');
          this.setState({ lost: false });
        },
      });
      this.sync.start();
      if (this.state.view !== null) this.feed.start();
    }

    onUnmount() {
      this.sync?.stop();
      this.feed.stop();
    }

    /** Dépliée en salle d'attente. À régler avant le premier rendu : `Disclosure` ne lit `open` qu'à sa création. */
    unfoldChat(view) {
      if (['waiting', 'ready'].includes(view.status)) this.feed.toggle(true);
    }

    /** Affiche une vue plus récente (interrogation ou réponse à une action) et annonce ce qui a changé. */
    show(view, known) {
      if (view.status === 'cancelled') {
        this.exit('Cette salle a été fermée : 30 minutes sans activité.');
        return;
      }
      const playing = known !== null && ['in_progress', 'finished'].includes(known.status);
      const text = (playing ? gameChanges(known, view) : roomChanges(known, view)).join(' ');
      if (view.status === 'in_progress' && known !== null && !playing) {
        this.launched = true;
        this.feed.toggle(false);
      }
      if (known === null) {
        // Première vue reçue : le joueur est bien membre, la discussion peut être demandée.
        this.unfoldChat(view);
        this.feed.start();
      }
      if (view.status === 'finished') this.feed.finish();
      const proposed = view.result?.rematchGameId ?? null;
      if (proposed !== null && (known?.result?.rematchGameId ?? null) === null) this.findInvitation(proposed, known !== null);
      this.setState({
        view,
        failed: false,
        urgent: '',
        // Une confirmation ouverte ne change pas de sens : « Quitter la salle » n'est pas « Abandonner ».
        confirming: this.state.confirming && leaveMode(view) === leaveMode(this.state.view),
        announcement: text === '' ? this.state.announcement : { id: this.state.announcement.id + 1, text },
      });
    }

    /** Seuil du compte à rebours : seul le joueur qui doit décider est prévenu. */
    announceTime(seconds) {
      const { view, announcement } = this.state;
      if (view.turn?.seat !== view.me.seat) return;
      const { text, urgent } = timeAlert(seconds);
      this.setState(urgent ? { urgent: text } : { announcement: { id: announcement.id + 1, text } });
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
      this.feed.stop();
      notices.push(message);
      this.props.router.navigate('/salon', { replace: true });
    }

    /**
     * Mon invitation à la revanche proposée. Un joueur déjà sur l'écran de fin est prévenu par une
     * notification, seule annonce de cette nouvelle. Si la recherche échoue, l'écran renvoie au
     * salon, où l'invitation attend aussi.
     */
    async findInvitation(roomId, isNews) {
      let invitation = null;
      try {
        const { data } = await this.request((signal) => results.invitations(signal));
        invitation = invitationTo(data, roomId);
      } catch (error) {
        if (error?.code === 'ABORTED' || error?.status === 401) return;
      }
      if (invitation !== null && isNews) notices.push(`${invitation.invitedBy.nickname} propose une revanche.`);
      this.setState({ invitation });
    }

    proposeRematch() {
      return this.run('rematch', (signal) => results.rematch(this.state.gameId, signal), rematchError,
        (view) => this.enterRematch(view, 'Revanche proposée : les autres joueurs sont invités.'));
    }

    answerRematch(invitation, status) {
      return this.run(status, (signal) => results.answer(invitation.id, status, signal), rematchError, ({ game: joined }) => {
        if (joined !== null) {
          this.enterRematch(joined, `Vous avez rejoint la revanche de ${invitation.invitedBy.nickname}.`);
          return;
        }
        notices.push('Revanche refusée.');
        this.setState({ invitation: null });
      });
    }

    /** La nouvelle salle a sa propre page (clé par salle, pages.js) : celle-ci s'arrête en se démontant. */
    enterRematch(view, message) {
      rooms.remember(view);
      notices.push(message);
      this.props.router.navigate(`/salle/${view.gameId}`);
    }

    /** Une seule demande à la fois ; un refus s'affiche dans le bandeau et recharge l'état. */
    async run(pending, call, explain = roomError, done = (view) => this.sync.accept(view)) {
      if (this.state.pending !== null) return;
      this.setState({ pending, banner: null });
      try {
        const response = await this.request(call);
        this.setState({ pending: null });
        done(response);
      } catch (error) {
        if (error?.code === 'ABORTED' || this.redirected(error)) return;
        this.setState({ pending: null, banner: explain(error), attempt: this.state.attempt + 1 });
        this.sync?.now();
      }
    }

    /** Action de jeu : décidée sur la version affichée, la clé ne change pas si l'on redemande la même. */
    act(action) {
      return this.run(action.type, async (signal) => {
        const { key, body } = this.intents.prepare(action, this.state.view.version);
        try {
          const view = await game.act(this.state.gameId, body, key, signal);
          this.intents.settle();
          return view;
        } catch (error) {
          if (!isUnknownOutcome(error)) this.intents.settle();
          throw error;
        }
      }, gameError);
    }

    toggleReady(isReady) {
      return this.run('ready', (signal) => room.ready(this.state.gameId, isReady, signal));
    }

    startGame() {
      if (!startState(this.state.view).canStart) return undefined;
      return this.run('start', (signal) => room.start(this.state.gameId, signal));
    }

    async leave() {
      const playing = isPlaying(this.state.view);
      this.setState({ confirming: false });
      if (this.state.pending !== null) return;
      // L'interrogation s'arrête d'abord : elle recevrait sinon un 403 juste après le départ.
      this.sync?.stop();
      this.setState({ pending: 'leave', banner: null });
      try {
        await this.request((signal) => room.leave(this.state.gameId, signal));
        this.exit(playing ? 'Vous avez abandonné la partie.' : 'Vous avez quitté la salle.');
      } catch (error) {
        if (error?.code === 'ABORTED' || this.redirected(error)) return;
        this.setState({ pending: null, banner: roomError(error), attempt: this.state.attempt + 1 });
        this.sync?.start();
      }
    }

    async copy(code) {
      try {
        await globalThis.navigator.clipboard.writeText(code);
        notices.push(`Code ${code} copié.`, 'success');
      } catch {
        notices.push(`La copie a échoué : notez le code ${code}.`, 'danger');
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
        return h('li', { key: `joueur-${player.user.id}`, class: 'ludo-roster__item' },
          seatMarker(player.color),
          avatarBadge(player.user.avatar, 'sm'),
          h('span', { class: 'ludo-roster__name' }, player.user.nickname, isMe ? ' (vous)' : ''),
          h('span', { class: 'ludo-muted' }, `${seat.label} (${seat.letter})`),
          h('span', { class: 'ludo-roster__chips' },
            player.isHost ? h('span', { class: 'nyx-badge' }, icon('crown', 'ludo-icon--sm nyx-badge__icon'), 'Hôte') : null,
            h('span', { class: `nyx-badge nyx-badge--${player.isReady ? 'success' : 'neutral'}` },
              player.isReady ? icon('check', 'ludo-icon--sm nyx-badge__icon') : null, player.isReady ? 'Prêt' : 'Pas prêt')));
      });
      for (let seat = view.players.length; seat < MAX_PLAYERS; seat += 1) {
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
          onClick: this.askLeave,
        }, 'Quitter la salle'),
        h('p', { id: 'raison-lancer', class: 'ludo-muted ludo-room__hint' }, hint));
    }

    /** Modal de nyx-js : focus sur « Rester » (premier), Échap ferme, retour du focus sur le bouton. */
    confirmation(view) {
      const alone = view.players.length === 1;
      return h(Modal, {
        id: 'quitter',
        title: 'Quitter la salle ?',
        size: 'sm',
        open: this.state.confirming,
        onClose: this.stay,
        actions: [
          h('button', { type: 'button', class: 'nyx-button', onClick: this.stay }, 'Rester'),
          h('button', { type: 'button', class: 'nyx-button nyx-button--danger', onClick: () => this.leave() }, 'Quitter'),
        ],
      }, alone
        ? 'Il n\'y a personne d\'autre dans la salle : elle sera fermée.'
        : 'Votre place sera libérée pour un autre joueur.');
    }

    /** Abandon (US-14) : dit ce qui sera perdu ; le choix sans conséquence vient en premier. */
    abandonment() {
      return h(Modal, {
        key: 'abandon',
        id: 'abandonner',
        title: 'Abandonner la partie ?',
        size: 'sm',
        open: this.state.confirming,
        onClose: this.stay,
        actions: [
          h('button', { type: 'button', class: 'nyx-button', onClick: this.stay }, 'Continuer la partie'),
          h('button', { type: 'button', class: 'nyx-button nyx-button--danger', onClick: () => this.leave() }, 'Abandonner'),
        ],
      }, 'Vos personnages et vos pièges quitteront le plateau, et vous finirez derrière les joueurs encore en jeu. Vous ne pourrez pas revenir.');
    }

    discussion(view) {
      return h(Chat, {
        key: 'discussion',
        feed: this.feed,
        players: view.players,
        canWrite: view.players.find((player) => player.seat === view.me.seat)?.status === 'active',
        onReported: this.thankReport,
      });
    }

    content() {
      const { view, failed } = this.state;
      if (view === null) {
        return failed
          ? h('p', { class: 'ludo-muted' }, 'La salle n\'a pas pu être chargée : nouvelle tentative en cours.')
          : h('p', { class: 'ludo-muted', role: 'status' }, 'Chargement de la salle…');
      }
      if (view.status === 'in_progress' || view.status === 'finished') {
        return h(GameScreen, {
          key: 'partie', view, pending: this.state.pending, launched: this.launched,
          now: this.serverNow, onAct: this.play, onTime: this.warnTime,
          chat: this.discussion(view),
          rematch: { invitation: this.state.invitation, onPropose: this.propose, onAnswer: this.answer },
        });
      }
      return h('div', { key: 'salle', class: 'ludo-room' },
        h('div', { class: 'ludo-room__main' },
          h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-joueurs' },
            h('h2', { id: 'titre-joueurs' }, `Joueurs (${view.players.length} sur ${MAX_PLAYERS})`),
            this.players(view)),
          this.actions(view)),
        h('div', { class: 'ludo-room__aside' },
          h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-invitation' },
            h('h2', { id: 'titre-invitation' }, 'Inviter des joueurs'),
            this.invitation(view)),
          this.discussion(view)),
        this.confirmation(view));
    }

    render() {
      const { view, lost, banner, attempt, announcement, urgent, news, pending } = this.state;
      const playing = isPlaying(view);
      const host = view?.players.find((player) => player.isHost)?.user.nickname;
      let title = host ? `Partie de ${host}` : 'Salle d\'attente';
      if (view?.status === 'finished') title = 'Partie terminée';
      return fragment(layout(memberHeader(this, 'salon', playing ? { onAbandon: this.askLeave, busy: pending !== null } : {}),
        h('h1', null, title),
        // Région toujours présente : un lecteur d'écran ne lit que ce qui change dedans.
        h('div', { class: 'nyx-u-visually-hidden ludo-room__live', 'aria-live': 'polite' },
          announcement.text === '' ? null : h('p', { key: `annonce-${announcement.id}` }, announcement.text)),
        h('div', { class: 'nyx-u-visually-hidden ludo-room__urgent', 'aria-live': 'assertive' }, urgent === '' ? null : h('p', { key: 'temps' }, urgent)),
        h('div', { class: 'nyx-u-visually-hidden ludo-room__news', 'aria-live': 'polite' }, news.text === '' ? null : h('p', { key: `messages-${news.id}` }, news.text)),
        lost ? h('div', { class: 'nyx-banner nyx-banner--warning', role: 'status' },
          icon('wifi-off', 'nyx-banner__icon'), h('p', { class: 'nyx-banner__text' }, 'Connexion perdue, nouvelle tentative…')) : null,
        banner === null ? null : h('div', { key: `refus-${attempt}`, class: 'nyx-banner nyx-banner--danger', role: 'alert' },
          icon('circle-alert', 'nyx-banner__icon'), h('p', { class: 'nyx-banner__text' }, banner)),
        this.content(),
        playing ? this.abandonment() : null));
    }
  };
}
