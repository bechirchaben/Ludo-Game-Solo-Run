import { journalAt, loadReplay, playersAt, replayError, stepText, trailOf } from '../game/replay.js';
import { Component, h } from '../nyx.js';
import { dayText } from '../results/results.js';
import { Board } from '../ui/board.js';
import { cycleBanner, cycleText } from '../ui/cycle.js';
import { die } from '../ui/die.js';
import { icon } from '../ui/icon.js';
import { playersPanel } from '../ui/players-panel.js';
import { ReplayControls } from '../ui/replay-controls.js';

/** Un coup par seconde (composants.md, L14). */
const STEP_MS = 1000;

/** Toujours le même tableau : le plateau croit sinon à un nouveau choix à chaque coup. */
const NO_MOVES = [];
const nothing = () => {};

/**
 * Page /salle/:id/rejeu (S3-07, US-18, maquette E7) : une partie terminée, coup par coup.
 *
 * - Tout est chargé d'abord ; ensuite, avancer ou reculer ne demande rien au serveur.
 * - La lecture s'arrête à la fin, et dès qu'une autre commande est utilisée (WCAG 2.2.2).
 *   Relancée à la fin, elle repart du début.
 * - Lecteurs d'écran : un coup demandé par un bouton est annoncé ; le curseur lit déjà le sien
 *   (`aria-valuetext`). Pendant la lecture automatique, une phrase par seconde s'empilerait :
 *   seul le coup où elle s'arrête est annoncé.
 *
 * @param {{ session: object, notices: object, results: object, layout: Function, fragment: Function, memberHeader: Function }} services
 */
export function createReplayPage({ session, notices, results, layout, fragment, memberHeader }) {
  return class ReplayPage extends Component {
    constructor(props) {
      super(props);
      this.state = { replay: null, error: null, position: 1, playing: false, announcement: { id: 0, text: '' }, leaving: false };
      this.stopTimer = null;
      this.log = null;
      this.setLog = (element) => {
        this.log = element;
      };
      this.go = (position) => {
        this.pause();
        this.show(position, true);
      };
      this.slide = (position) => {
        this.pause();
        this.show(position, false);
      };
      this.toggle = () => {
        if (!this.state.playing) this.play();
        else {
          this.pause();
          this.show(this.state.position, true);
        }
      };
    }

    onMount() {
      this.load();
    }

    onUpdate() {
      if (this.log !== null) this.log.scrollTop = this.log.scrollHeight;
    }

    async load() {
      const { params, router, url } = this.props;
      this.setState({ error: null });
      try {
        const replay = await this.request((signal) => loadReplay((fromSeq) => results.replay(params.id, fromSeq, signal)));
        this.setState({ replay });
      } catch (error) {
        if (error?.code === 'ABORTED') return;
        if (error?.status !== 401) {
          this.setState({ error: replayError(error) });
          return;
        }
        session.close();
        notices.push('Votre session a expiré. Reconnectez-vous.');
        router.navigate(`/connexion?retour=${encodeURIComponent(url)}`, { replace: true });
      }
    }

    show(position, announced) {
      const { replay, announcement } = this.state;
      this.setState({ position, ...(announced ? { announcement: { id: announcement.id + 1, text: stepText(replay, position) } } : {}) });
    }

    play() {
      const { position, replay } = this.state;
      if (position === replay.steps.length) this.show(1, false);
      this.setState({ playing: true });
      this.stopTimer = this.every(STEP_MS, () => {
        const next = this.state.position + 1;
        const isLast = next >= this.state.replay.steps.length;
        if (isLast) this.pause();
        this.show(Math.min(next, this.state.replay.steps.length), isLast);
      });
    }

    pause() {
      this.stopTimer?.();
      this.stopTimer = null;
      this.setState({ playing: false });
    }

    content() {
      const { replay, error, position, playing } = this.state;
      if (error !== null) {
        return h('div', { key: 'echec', class: 'nyx-banner nyx-banner--danger', role: 'alert' },
          icon('circle-alert', 'nyx-banner__icon'),
          h('p', { class: 'nyx-banner__text' }, error.text),
          error.canRetry ? h('button', { type: 'button', class: 'nyx-button', onClick: () => this.load() }, 'Réessayer')
            : h('a', { class: 'nyx-button', href: '/salon' }, 'Retour au salon'));
      }
      if (replay === null) return h('p', { key: 'attente', class: 'ludo-muted', role: 'status' }, 'Chargement du rejeu…');
      const { board, turn } = replay.steps[position - 1];
      const text = stepText(replay, position);
      return h('div', { key: 'rejeu', class: 'ludo-game', 'data-ludo-cycle': board.cycle.phase },
        h('div', { class: 'ludo-game__players' }, playersPanel(playersAt(replay, position), 'Joueurs à ce coup')),
        h('div', { class: 'ludo-game__center' },
          cycleBanner(board),
          h(Board, {
            label: `Plateau. ${cycleText(board)}`, pieces: board.pieces, traps: board.traps, moves: NO_MOVES, trail: trailOf(replay, position), busy: false, onPlay: nothing,
          }),
          h('ul', { class: 'ludo-legend', 'aria-label': 'Légende' },
            h('li', { key: 'sure' }, icon('case-sure', 'ludo-icon--sm'), 'Case sécurisée'),
            h('li', { key: 'coup' }, icon('chevron-right', 'ludo-icon--sm'), 'Flèche et contour : dernier coup')),
          h('p', { id: 'aide-plateau', class: 'ludo-muted ludo-game__help' }, 'Au clavier : flèches pour parcourir les cases du plateau.')),
        h('div', { class: 'ludo-game__side' },
          h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-coup' },
            h('h2', { id: 'titre-coup', class: 'nyx-u-visually-hidden' }, 'Coup affiché'),
            h('p', { class: 'ludo-replay__text' }, text),
            h(ReplayControls, { position, total: replay.steps.length, text, playing, onGo: this.go, onSlide: this.slide, onToggle: this.toggle }),
            die(turn.dice)),
          h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-journal' },
            h('h2', { id: 'titre-journal' }, 'Journal'),
            h('div', { class: 'ludo-log', ref: this.setLog, tabindex: '0', role: 'region', 'aria-labelledby': 'titre-journal' },
              h('ol', { class: 'ludo-log__list' }, journalAt(replay, position).map(({ seq, text: line, isCurrent }) => h('li', {
                key: seq, class: `ludo-log__item${isCurrent ? ' ludo-log__item--current' : ''}`, 'aria-current': isCurrent ? 'true' : null,
              }, line)))))));
    }

    render() {
      const { replay, announcement } = this.state;
      const host = replay?.players.find(({ user }) => user.id === replay.hostUserId)?.user.nickname;
      return fragment(layout(memberHeader(this),
        h('div', { class: 'ludo-replay-head' },
          h('h1', null, host ? `Rejeu : partie de ${host}` : 'Rejeu'),
          replay === null ? null : h('p', { class: 'ludo-muted' }, dayText(replay.finishedAt))),
        h('div', { class: 'nyx-u-visually-hidden ludo-replay__live', 'aria-live': 'polite' },
          announcement.text === '' ? null : h('p', { key: `annonce-${announcement.id}` }, announcement.text)),
        this.content()));
    }
  };
}
