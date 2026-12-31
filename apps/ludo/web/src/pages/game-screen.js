import { cardInfo } from '../game/cards.js';
import { moveLabel, previewMoves } from '../game/preview.js';
import { LAST_ON_TRACK } from '../game/rules.js';
import { endReason, journal, playerName, turnSentence } from '../game/story.js';
import { abilityOptions } from '../game/targeting.js';
import { seatInfo } from '../game/words.js';
import { Component, T, h } from '../nyx.js';
import { AbilityPicker } from '../ui/ability-picker.js';
import { avatarBadge } from '../ui/avatar.js';
import { Board } from '../ui/board.js';
import { die } from '../ui/die.js';
import { icon } from '../ui/icon.js';
import { seatMarker } from '../ui/seat-marker.js';

/** Limite de durée (règles § 9.3). */
const MAX_ROUNDS = 40;
const LEFT = { abandoned: 'A abandonné', excluded: 'Exclu' };

/**
 * Écran de partie (S2-09, maquette E4) : plateau, actions du tour, main, joueurs et journal.
 *
 * Il ne parle pas au serveur : il reçoit la vue et rend une intention par `onAct`. L'aperçu
 * des coups est calculé ici, à partir de la vue (preview.js).
 *
 * Focus : un bouton utilisé puis retiré (le dé, un coup) rend le focus à la consigne du
 * tour, juste avant les choix suivants ; jamais à un bouton, qu'une touche tenue activerait.
 *
 * Capacité (S3-02) : le choix en cours (`picking`) est tenu ici, car la liste et le plateau le
 * montrent tous les deux. Annuler rend le focus au bouton « Capacité… ».
 */
export class GameScreen extends Component {
  static props = {
    view: T.object,
    pending: T.string.optional,
    launched: T.boolean.optional,
    onAct: T.func,
  };

  constructor(props) {
    super(props);
    this.state = { hinted: null, picking: null };
    this.abilityButton = null;
    this.sentence = null;
    this.result = null;
    this.log = null;
    this.lastFocused = null;
    this.logAtEnd = true;
    this.previewed = { view: null, moves: [], options: [] };
    this.setAbilityButton = (element) => {
      this.abilityButton = element;
    };
    this.togglePicker = () => (this.picker === null ? this.openPicker() : this.closePicker());
    this.closePicker = () => {
      this.setState({ picking: null });
      this.abilityButton?.focus({ preventScroll: true });
    };
    this.pickCharacter = (character) => this.setState({ picking: { character, target: this.onlyTarget(character) } });
    this.pickTarget = (target) => this.setState({ picking: { ...this.state.picking, target } });
    this.playAbility = () => {
      const target = this.picker?.target;
      if (target) this.act(target.action);
    };
    this.setSentence = (element) => {
      this.sentence = element;
    };
    this.setResult = (element) => {
      this.result = element;
    };
    this.setLog = (element) => {
      this.log = element;
    };
    this.onFocusIn = (event) => {
      this.lastFocused = event.target;
    };
    this.onLogScroll = () => {
      this.logAtEnd = this.log.scrollTop + this.log.clientHeight >= this.log.scrollHeight - 8;
    };
    this.playMove = (move) => this.act({ type: 'move', character: move.character });
  }

  /** Lancement : les boutons de la salle d'attente viennent de disparaître, le focus va à la consigne. */
  onMount() {
    const { activeElement, body } = globalThis.document;
    if (this.props.launched && (activeElement === null || activeElement === body)) this.focusSentence();
    this.scrollLog();
  }

  onUpdate() {
    // Tour passé, ou capacité jouée : sans cela, le choix se rouvrirait seul au tour suivant.
    if (this.state.picking !== null && this.picker === null) this.setState({ picking: null });
    if (this.lastFocused !== null && !this.lastFocused.isConnected) {
      this.lastFocused = null;
      this.focusSentence();
    }
    this.scrollLog();
  }

  /** Consigne du tour, ou résultat quand la partie est finie. */
  focusSentence() {
    (this.result ?? this.sentence)?.focus({ preventScroll: true });
  }

  /** Le journal suit les nouvelles lignes, sauf si le joueur est remonté le lire. */
  scrollLog() {
    if (this.log !== null && this.logAtEnd) this.log.scrollTop = this.log.scrollHeight;
  }

  /** Un seul envoi à la fois : les boutons sont inactifs, et la page le revérifie. */
  act(action) {
    if (this.props.pending) return;
    this.setState({ hinted: null });
    this.props.onAct(action);
  }

  /** Coups et capacités possibles de la vue affichée, calculés une seule fois par vue. */
  get preview() {
    const { view } = this.props;
    if (this.previewed.view !== view) this.previewed = { view, moves: previewMoves(view), options: abilityOptions(view) };
    return this.previewed;
  }

  get moves() {
    return this.preview.moves;
  }

  /** Choix de capacité en cours, ou null ; il s'efface de lui-même quand le tour avance. */
  get picker() {
    const { options } = this.preview;
    const { picking } = this.state;
    if (picking === null || options.length === 0) return null;
    const option = options.find(({ character }) => character === picking.character);
    return { option, target: option.targets.find(({ key }) => key === picking.target) };
  }

  /** Une seule cible : elle est déjà choisie. */
  onlyTarget(character) {
    const { targets } = this.preview.options.find((option) => option.character === character);
    return targets.length === 1 ? targets[0].key : null;
  }

  openPicker() {
    const possible = this.preview.options.find(({ targets }) => targets.length > 0);
    if (possible === undefined || this.props.pending) return;
    this.pickCharacter(possible.character);
  }

  boardPanel(view) {
    const { round, cycle, pieces } = view.board;
    const night = cycle.phase === 'night';
    const time = `${night ? 'Nuit' : 'Jour'} : tour de table ${Math.max(1, round)} sur ${MAX_ROUNDS}`;
    const { picker } = this;
    return h('div', { class: 'ludo-game__center' },
      h('p', { class: 'ludo-cycle' }, icon(night ? 'lune' : 'soleil'), time),
      h(Board, {
        label: `Plateau. ${time}`, pieces, moves: this.moves, hinted: this.state.hinted, busy: Boolean(this.props.pending), onPlay: this.playMove,
        targets: picker?.option.targets, targeted: picker?.target?.key, onTarget: this.pickTarget, onCancelTarget: this.closePicker,
      }),
      h('ul', { class: 'ludo-legend', 'aria-label': 'Légende' },
        h('li', { key: 'sure' }, icon('case-sure', 'ludo-icon--sm'), 'Case sécurisée : pas de capture'),
        h('li', { key: 'coup' }, icon('chevron-right', 'ludo-icon--sm'), 'Contour bleu et flèche : coup possible'),
        h('li', { key: 'capture' }, icon('sword', 'ludo-icon--sm'), 'Contour rouge et épée : capture'),
        picker ? h('li', { key: 'cible' }, h('span', { class: 'ludo-legend__target', 'aria-hidden': 'true' }), 'Contour en pointillé : cible possible') : null),
      h('p', { id: 'aide-plateau', class: 'ludo-muted ludo-game__help' },
        picker ? 'Au clavier : flèches pour se déplacer, Entrée pour choisir une cible, Échap pour annuler. Rien n\'est joué avant le bouton « Jouer ».'
          : 'Au clavier : flèches pour se déplacer, Entrée pour choisir un personnage puis valider sa case d\'arrivée, Échap pour annuler.'));
  }

  /** Pourquoi le bouton « Capacité… » est inactif, ou null. */
  abilityReason({ turn, me, board }) {
    if (turn.abilityUsed) {
      return turn.jumpReady ? 'Saut d\'Obstacle prêt : à ce tour, votre Cheval peut franchir un blocage.' : 'Capacité déjà jouée à ce tour : une seule par tour.';
    }
    if (this.preview.options.some(({ targets }) => targets.length > 0)) return null;
    const out = board.pieces.some((piece) => piece.seat === me.seat && piece.progress >= 0 && piece.progress <= LAST_ON_TRACK);
    return out ? 'Aucune capacité possible : personne n\'est à portée.' : 'Aucune capacité possible : aucun de vos personnages n\'est sur le circuit.';
  }

  /** Capacité d'un personnage (US-09), seulement pendant ma phase Action. */
  abilityPanel(view, busy) {
    const { picker } = this;
    const reason = this.abilityReason(view);
    return h('div', { key: 'capacite', class: 'ludo-ability' },
      h('button', {
        type: 'button', class: 'nyx-button nyx-button--block', ref: this.setAbilityButton,
        'aria-expanded': picker ? 'true' : 'false', 'aria-controls': picker ? 'choix-capacite' : null,
        'aria-disabled': busy || reason !== null ? 'true' : null, 'aria-describedby': reason === null ? null : 'raison-capacite',
        onClick: this.togglePicker,
      }, 'Capacité…'),
      reason === null ? null : h('p', { key: 'raison', id: 'raison-capacite', class: 'ludo-muted' }, reason),
      picker ? h(AbilityPicker, {
        key: 'choix', options: this.preview.options, character: picker.option.character, target: picker.target, busy,
        onCharacter: this.pickCharacter, onTarget: this.pickTarget, onSubmit: this.playAbility, onCancel: this.closePicker,
      }) : null);
  }

  actionsPanel(view) {
    const { pending } = this.props;
    const busy = Boolean(pending);
    const { turn, me } = view;
    const canRoll = turn?.seat === me.seat && turn.state !== 'move';
    return h('section', { id: 'actions-du-tour', class: 'nyx-tile ludo-actions', role: 'group', 'aria-label': 'Actions du tour', 'aria-busy': busy ? 'true' : null, tabindex: '-1' },
      h('p', { class: 'ludo-actions__text', tabindex: '-1', ref: this.setSentence }, turnSentence(view)),
      die(turn?.dice ?? null),
      canRoll && turn.state === 'action' ? this.abilityPanel(view, busy) : null,
      canRoll ? h('button', {
        key: 'lancer', type: 'button', class: 'nyx-button nyx-button--primary nyx-button--lg nyx-button--block',
        'aria-disabled': busy ? 'true' : null, onClick: () => this.act({ type: 'roll' }),
      }, pending === 'roll' ? 'Lancer en cours…' : 'Lancer le dé') : null,
      this.moves.length > 0 ? h('ul', { key: 'coups', class: 'ludo-moves', 'aria-label': 'Coups possibles' },
        this.moves.map((move) => {
          const hint = () => this.setState({ hinted: move.character });
          const clear = () => this.setState({ hinted: null });
          return h('li', { key: move.character },
            h('button', {
              type: 'button', class: 'nyx-button nyx-button--block ludo-moves__button', 'aria-disabled': busy ? 'true' : null,
              onClick: () => this.playMove(move), onFocusIn: hint, onFocusOut: clear, onMouseEnter: hint, onMouseLeave: clear,
            }, icon(move.captured ? 'sword' : 'chevron-right'), h('span', null, moveLabel(me.seat, move))));
        })) : null,
      busy ? h('p', { key: 'envoi', class: 'ludo-muted ludo-actions__sending' }, 'Envoi au serveur…') : null);
  }

  handPanel(view) {
    const { hand } = view.me;
    return h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-main' },
      h('h2', { id: 'titre-main' }, `Votre main (${hand.length} carte${hand.length > 1 ? 's' : ''})`),
      h('p', { class: 'ludo-muted' }, 'Vous seul voyez vos cartes. Elles ne peuvent pas encore être jouées dans cette version.'),
      h('ul', { class: 'ludo-hand' }, hand.map((code, i) => {
        const { name, deck, category, effect } = cardInfo(code);
        return h('li', { key: `${code}-${i}`, class: 'ludo-card' },
          h('h3', { class: 'ludo-card__name' }, name),
          h('p', { class: 'ludo-card__meta' }, icon(deck === 'dark' ? 'lune' : 'soleil', 'ludo-icon--sm'), [deck === 'dark' ? 'Sombre' : 'Jour', category].filter(Boolean).join(', ')),
          h('p', { class: 'ludo-card__effect' }, effect));
      })));
  }

  playersPanel(view) {
    return h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-joueurs' },
      h('h2', { id: 'titre-joueurs' }, 'Joueurs'),
      h('ol', { class: 'ludo-seats' }, view.players.map((player) => {
        const { label, letter, key } = seatInfo(player.seat);
        const playing = view.turn?.seat === player.seat;
        const left = LEFT[player.status];
        return h('li', { key: player.seat, class: `ludo-seats__item ludo-zone--${key}${playing ? ' ludo-seats__item--turn' : ''}`, 'aria-current': playing ? 'true' : null },
          seatMarker(player.color), avatarBadge(player.user.avatar, 'sm'),
          h('span', { class: 'ludo-seats__name' }, player.user.nickname, player.seat === view.me.seat ? ' (vous)' : ''),
          h('span', { class: 'ludo-muted' }, `${label} (${letter})`),
          h('span', { class: 'ludo-seats__chips' },
            left ? h('span', { class: 'nyx-badge nyx-badge--neutral' }, left)
              : view.turn && h('span', { class: 'nyx-badge nyx-badge--neutral' }, `${player.cardCount} carte${player.cardCount > 1 ? 's' : ''}`),
            playing ? h('span', { class: 'nyx-badge' }, 'À son tour') : null,
            player.isCursed ? h('span', { class: 'nyx-badge' }, 'Maudit') : null));
      })));
  }

  /** Pas de région live ici : les mêmes phrases sont annoncées par la page (L11). */
  logPanel(view) {
    return h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-journal' },
      h('h2', { id: 'titre-journal' }, 'Journal'),
      h('div', { class: 'ludo-log', ref: this.setLog, onScroll: this.onLogScroll, tabindex: '0', role: 'region', 'aria-labelledby': 'titre-journal' },
        h('ol', { class: 'ludo-log__list' }, journal(view).map(({ seq, text }) => h('li', { key: seq, class: 'ludo-log__item' }, text)))));
  }

  /** Fin de partie, version courte ; l'écran complet (classement, revanche) arrive avec S3-06. */
  resultPanel(view) {
    const { endReason: reason, ranking } = view.result;
    const winner = ranking[0];
    return h('section', { class: 'nyx-tile ludo-actions', 'aria-labelledby': 'titre-fin' },
      h('h2', { id: 'titre-fin', tabindex: '-1', ref: this.setResult }, winner.seat === view.me.seat ? 'Vous avez gagné !' : `${playerName(view, winner.seat)} a gagné`),
      h('p', null, `Partie terminée : ${endReason(reason)}.`),
      h('ol', { class: 'ludo-ranking' }, ranking.map((entry) => h('li', { key: entry.seat },
        `${playerName(view, entry.seat)} : ${entry.piecesArrived} arrivé${entry.piecesArrived > 1 ? 's' : ''}, ${entry.finalProgress} case${entry.finalProgress > 1 ? 's' : ''}`))),
      h('a', { class: 'nyx-button nyx-button--primary', href: '/salon' }, 'Retour au salon'));
  }

  render() {
    const { view } = this.props;
    const finished = view.status === 'finished';
    return h('div', { class: 'ludo-game', 'data-ludo-cycle': view.board?.cycle.phase ?? 'day', onFocusIn: this.onFocusIn },
      finished || view.board === null ? null : h('a', { key: 'evitement', class: 'ludo-skip', href: '#actions-du-tour' }, 'Aller aux actions du tour'),
      view.board === null ? null : this.boardPanel(view),
      h('div', { key: 'actions', class: 'ludo-game__side' },
        finished && view.result ? this.resultPanel(view) : null,
        view.board === null ? null : this.actionsPanel(view),
        view.board === null ? null : this.handPanel(view)),
      h('div', { key: 'joueurs', class: 'ludo-game__players' }, this.playersPanel(view), this.logPanel(view)));
  }
}
