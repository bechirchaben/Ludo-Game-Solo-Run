import { cardOptions, handReason } from '../game/card-options.js';
import { cardInfo } from '../game/cards.js';
import { DECISION_SECONDS, absence, decisionTimer, departure, exclusionWarning, isPlaying } from '../game/presence.js';
import { moveLabel, previewMoves } from '../game/preview.js';
import { LAST_ON_TRACK } from '../game/rules.js';
import { endReason, journal, playerName, turnSentence } from '../game/story.js';
import { abilityOptions } from '../game/targeting.js';
import { seatInfo } from '../game/words.js';
import { Component, Countdown, T, h } from '../nyx.js';
import { AbilityPicker } from '../ui/ability-picker.js';
import { avatarBadge } from '../ui/avatar.js';
import { Board } from '../ui/board.js';
import { CardPicker } from '../ui/card-picker.js';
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
 * Capacité (S3-02) et carte (S3-03) : le choix en cours (`picking`) est tenu ici, car la liste et
 * le plateau le montrent tous les deux ; en ouvrir un ferme l'autre. Annuler rend le focus au
 * bouton qui l'avait ouvert.
 *
 * Minuteur (S3-04) : le compte à rebours suit l'échéance du serveur (`now` en rend l'heure) ; ses
 * seuils remontent par `onTime`, et la page décide de l'annonce.
 *
 * Discussion (S3-05) : `chat` est le panneau de la page, posé sous la main.
 */
export class GameScreen extends Component {
  static props = {
    view: T.object,
    pending: T.string.optional,
    launched: T.boolean.optional,
    onAct: T.func,
    now: T.func.optional,
    onTime: T.func.optional,
    chat: T.any.optional,
  };

  constructor(props) {
    super(props);
    this.state = { hinted: null, picking: null };
    this.abilityButton = null;
    this.hand = null;
    this.sentence = null;
    this.result = null;
    this.log = null;
    this.lastFocused = null;
    this.logAtEnd = true;
    this.previewed = { view: null, moves: [], abilities: [], cards: [] };
    this.setAbilityButton = (element) => {
      this.abilityButton = element;
    };
    this.setHand = (element) => {
      this.hand = element;
    };
    this.toggleAbility = () => (this.picker?.kind === 'ability' ? this.closePicker() : this.openAbility());
    this.closePicker = () => {
      const { picking } = this.state;
      this.setState({ picking: null });
      if (picking?.kind === 'card') this.cardButton(picking.id)?.focus();
      else this.abilityButton?.focus({ preventScroll: true });
    };
    this.pickCharacter = (character) => this.pick('ability', character);
    this.goToHand = () => {
      const playable = this.preview.cards.find(({ targets }) => targets.length > 0);
      if (playable !== undefined) this.cardButton(playable.index)?.focus();
    };
    this.pickTarget = (target) => this.setState({ picking: { ...this.state.picking, target } });
    this.playPicked = () => {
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

  onUpdate(prevProps) {
    // « Abandonner » disparaît avec la partie : s'il avait le focus, ou sa fenêtre, la consigne le reçoit.
    if (isPlaying(prevProps.view) && !isPlaying(this.props.view)) {
      this.after(0, () => {
        const { activeElement, body } = globalThis.document;
        if (activeElement === null || activeElement === body) this.focusSentence();
      });
    }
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

  /** Bouton « Jouer » d'une carte de la main. */
  cardButton(index) {
    return this.hand?.querySelector(`[data-card="${index}"]`);
  }

  /** Coups, capacités et cartes possibles de la vue affichée, calculés une seule fois par vue. */
  get preview() {
    const { view } = this.props;
    if (this.previewed.view !== view) this.previewed = { view, moves: previewMoves(view), abilities: abilityOptions(view), cards: cardOptions(view) };
    return this.previewed;
  }

  get moves() {
    return this.preview.moves;
  }

  /** Choix en cours (capacité ou carte), ou null ; il s'efface de lui-même quand le tour avance. */
  get picker() {
    const { picking } = this.state;
    const option = picking === null ? undefined : this.optionOf(picking.kind, picking.id);
    // Un personnage sans cible reste choisi, pour en lire la raison ; une carte, non.
    if (option === undefined || (picking.kind === 'card' && option.targets.length === 0)) return null;
    return { kind: picking.kind, option, target: option.targets.find(({ key }) => key === picking.target) };
  }

  /** Capacité d'un personnage, ou carte d'après son rang dans la main. */
  optionOf(kind, id) {
    return kind === 'card' ? this.preview.cards[id] : this.preview.abilities.find(({ character }) => character === id);
  }

  /** Ouvre un choix. Une seule cible : elle est déjà choisie. */
  pick(kind, id) {
    const { targets } = this.optionOf(kind, id);
    this.setState({ picking: { kind, id, target: targets.length === 1 ? targets[0].key : null } });
  }

  toggleCard(index) {
    if (this.picker?.kind === 'card' && this.state.picking.id === index) this.closePicker();
    else if (!this.props.pending && this.preview.cards[index]?.targets.length > 0) this.pick('card', index);
  }

  openAbility() {
    const possible = this.preview.abilities.find(({ targets }) => targets.length > 0);
    if (possible === undefined || this.props.pending) return;
    this.pickCharacter(possible.character);
  }

  boardPanel(view) {
    const { round, cycle, pieces, traps = [] } = view.board;
    const night = cycle.phase === 'night';
    const time = `${night ? 'Nuit' : 'Jour'} : tour de table ${Math.max(1, round)} sur ${MAX_ROUNDS}`;
    const { picker } = this;
    return h('div', { class: 'ludo-game__center' },
      h('p', { class: 'ludo-cycle' }, icon(night ? 'lune' : 'soleil'), time),
      h(Board, {
        label: `Plateau. ${time}`, pieces, traps, moves: this.moves, hinted: this.state.hinted, busy: Boolean(this.props.pending), onPlay: this.playMove,
        targets: picker?.option.targets, targeted: picker?.target?.key, onTarget: this.pickTarget, onCancelTarget: this.closePicker,
      }),
      h('ul', { class: 'ludo-legend', 'aria-label': 'Légende' },
        h('li', { key: 'sure' }, icon('case-sure', 'ludo-icon--sm'), 'Case sécurisée : pas de capture'),
        h('li', { key: 'coup' }, icon('chevron-right', 'ludo-icon--sm'), 'Contour bleu et flèche : coup possible'),
        h('li', { key: 'capture' }, icon('sword', 'ludo-icon--sm'), 'Contour rouge et épée : capture'),
        traps.length > 0 ? h('li', { key: 'fosse' }, icon('fosse', 'ludo-icon--sm'), 'Fosse Piégée : prochain tour passé') : null,
        traps.length > 0 ? h('li', { key: 'pics' }, icon('pics', 'ludo-icon--sm'), 'Case à Pics : recul de 5 cases') : null,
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
    if (this.preview.abilities.some(({ targets }) => targets.length > 0)) return null;
    const out = board.pieces.some((piece) => piece.seat === me.seat && piece.progress >= 0 && piece.progress <= LAST_ON_TRACK);
    return out ? 'Aucune capacité possible : personne n\'est à portée.' : 'Aucune capacité possible : aucun de vos personnages n\'est sur le circuit.';
  }

  /** Capacité d'un personnage (US-09), seulement pendant ma phase Action. */
  abilityPanel(view, busy) {
    const picker = this.picker?.kind === 'ability' ? this.picker : null;
    const reason = this.abilityReason(view);
    return h('div', { key: 'capacite', class: 'ludo-ability' },
      h('button', {
        type: 'button', class: 'nyx-button nyx-button--block', ref: this.setAbilityButton,
        'aria-expanded': picker ? 'true' : 'false', 'aria-controls': picker ? 'choix-capacite' : null,
        'aria-disabled': busy || reason !== null ? 'true' : null, 'aria-describedby': reason === null ? null : 'raison-capacite',
        onClick: this.toggleAbility,
      }, 'Capacité…'),
      reason === null ? null : h('p', { key: 'raison', id: 'raison-capacite', class: 'ludo-muted' }, reason),
      picker ? h(AbilityPicker, {
        key: 'choix', options: this.preview.abilities, character: picker.option.character, target: picker.target, busy,
        onCharacter: this.pickCharacter, onTarget: this.pickTarget, onSubmit: this.playPicked, onCancel: this.closePicker,
      }) : null);
  }

  /** Mène à la première carte jouable de la main, plus bas dans la page, ou dit pourquoi il n'y en a pas. */
  cardShortcut(view, busy) {
    const reason = handReason(view, this.preview.cards);
    return h('div', { key: 'carte', class: 'ludo-ability' },
      h('button', {
        type: 'button', class: 'nyx-button nyx-button--block', 'aria-disabled': busy || reason !== null ? 'true' : null,
        'aria-describedby': reason === null ? null : 'raison-carte', onClick: this.goToHand,
      }, 'Jouer une carte'),
      reason === null ? null : h('p', { key: 'raison', id: 'raison-carte', class: 'ludo-muted' }, reason));
  }

  /** Temps restant pour la décision en cours, le mien ou celui d'un autre joueur. */
  timer(view) {
    const timer = decisionTimer(view);
    return timer === null ? null : h(Countdown, {
      key: 'temps', ...timer, total: DECISION_SECONDS, shape: 'ring', icon: icon('circle-alert', 'nyx-countdown__icon'),
      now: this.props.now, onThreshold: this.props.onTime,
    });
  }

  actionsPanel(view) {
    const { pending } = this.props;
    const busy = Boolean(pending);
    const { turn, me } = view;
    const canRoll = turn?.seat === me.seat && turn.state !== 'move';
    const warning = exclusionWarning(view);
    const gone = departure(view);
    return h('section', { id: 'actions-du-tour', class: 'nyx-tile ludo-actions', role: 'group', 'aria-label': 'Actions du tour', 'aria-busy': busy ? 'true' : null, tabindex: '-1' },
      h('p', { class: 'ludo-actions__text', tabindex: '-1', ref: this.setSentence }, turnSentence(view)),
      warning === null ? null : h('p', { key: 'exclusion', class: 'ludo-actions__warning' }, icon('circle-alert'), h('span', null, warning)),
      h('div', { class: 'ludo-actions__state' }, die(turn?.dice ?? null), this.timer(view)),
      gone === null ? null : h('p', { key: 'depart' }, gone),
      gone === null ? null : h('a', { key: 'salon', class: 'nyx-button', href: '/salon' }, 'Retour au salon'),
      canRoll && turn.state === 'action' ? this.cardShortcut(view, busy) : null,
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
    return h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-main', ref: this.setHand },
      h('h2', { id: 'titre-main' }, `Votre main (${hand.length} carte${hand.length > 1 ? 's' : ''})`),
      h('p', { class: 'ludo-muted' }, 'Vous seul voyez vos cartes. Une carte par tour, avant de lancer le dé.'),
      h('ul', { class: 'ludo-hand' }, hand.map((code, i) => {
        const { name, deck, category, effect } = cardInfo(code);
        const option = this.preview.cards[i];
        const picker = option && this.picker?.option === option ? this.picker : null;
        return h('li', { key: `${code}-${i}`, class: `ludo-card${picker ? ' ludo-card--open' : ''}` },
          h('h3', { class: 'ludo-card__name' }, name),
          h('p', { class: 'ludo-card__meta' }, icon(deck === 'dark' ? 'lune' : 'soleil', 'ludo-icon--sm'), [deck === 'dark' ? 'Sombre' : 'Jour', category].filter(Boolean).join(', ')),
          h('p', { class: 'ludo-card__effect' }, effect),
          option ? this.cardButtons(option, name, picker) : null);
      })));
  }

  /** Pendant ma phase Action : bouton « Jouer », raison s'il est inactif, et choix à faire. */
  cardButtons({ index, reason }, name, picker) {
    const busy = Boolean(this.props.pending);
    return h('div', { key: 'jouer', class: 'ludo-ability' },
      reason === null ? null : h('p', { key: 'raison', id: `raison-carte-${index}`, class: 'ludo-muted ludo-card__effect' }, reason),
      h('button', {
        key: 'bouton', type: 'button', class: 'nyx-button nyx-button--block', 'data-card': index, 'aria-label': `Jouer : ${name}`,
        'aria-expanded': picker ? 'true' : 'false', 'aria-controls': picker ? 'choix-carte' : null,
        'aria-disabled': busy || reason !== null ? 'true' : null, 'aria-describedby': reason === null ? null : `raison-carte-${index}`,
        onClick: () => this.toggleCard(index),
      }, 'Jouer'),
      picker ? h(CardPicker, {
        key: 'choix', option: picker.option, target: picker.target, busy,
        onTarget: this.pickTarget, onSubmit: this.playPicked, onCancel: this.closePicker,
      }) : null);
  }

  playersPanel(view) {
    return h('section', { class: 'nyx-tile', 'aria-labelledby': 'titre-joueurs' },
      h('h2', { id: 'titre-joueurs' }, 'Joueurs'),
      h('ol', { class: 'ludo-seats' }, view.players.map((player) => {
        const { label, letter, key } = seatInfo(player.seat);
        const playing = view.turn?.seat === player.seat;
        const left = LEFT[player.status];
        const absent = absence(player);
        return h('li', { key: player.seat, class: `ludo-seats__item ludo-zone--${key}${playing ? ' ludo-seats__item--turn' : ''}`, 'aria-current': playing ? 'true' : null },
          seatMarker(player.color), avatarBadge(player.user.avatar, 'sm'),
          h('span', { class: 'ludo-seats__name' }, player.user.nickname, player.seat === view.me.seat ? ' (vous)' : ''),
          h('span', { class: 'ludo-muted' }, `${label} (${letter})`),
          h('span', { class: 'ludo-seats__chips' },
            left ? h('span', { class: 'nyx-badge nyx-badge--neutral' }, left)
              : view.turn && h('span', { class: 'nyx-badge nyx-badge--neutral' }, `${player.cardCount} carte${player.cardCount > 1 ? 's' : ''}`),
            playing ? h('span', { class: 'nyx-badge' }, 'À son tour') : null,
            absent ? h('span', { class: 'nyx-badge nyx-badge--warning' }, absent) : null,
            player.isCursed ? h('span', { class: 'nyx-badge' }, 'Maudit') : null,
            player.skipNextTurn ? h('span', { class: 'nyx-badge' }, 'Passera son tour') : null));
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
        view.board === null || departure(view) !== null ? null : this.handPanel(view),
        this.props.chat ?? null),
      h('div', { key: 'joueurs', class: 'ludo-game__players' }, this.playersPanel(view), this.logPanel(view)));
  }
}
