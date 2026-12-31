import { BASE_CORNERS, CELLS, ROWS, START_SEATS, centerOf, piecesByCell } from '../game/board.js';
import { cardInfo } from '../game/cards.js';
import { choose, chooseTarget, sameMove } from '../game/choice.js';
import { SAFE_SQUARES } from '../game/rules.js';
import { isProtected } from '../game/targets.js';
import { CHARACTERS, cellName, pieceName, seatInfo, squareNumber, trapName } from '../game/words.js';
import { Component, T, gridTarget, h } from '../nyx.js';
import { icon } from './icon.js';
import { pieceMarker } from './piece.js';
import { trapMarker } from './trap.js';

const SEAT_NUMBERS = [1, 2, 3, 4];
/** Case sous la cible d'un événement, ou null. */
const cellIdAt = (target) => target.closest?.('[data-cell]')?.getAttribute('data-cell') ?? null;

/**
 * Plateau (composants.md, L1 et L2) : grille ARIA de 15 × 15, jouable au clavier et à la souris.
 *
 * - **Une seule case dans l'ordre de tabulation** (roving tabindex) ; les flèches vont à la
 *   case suivante, Début et Fin aux bords. Quand un choix est attendu, c'est la case du
 *   premier personnage jouable.
 * - **Deux temps** : choisir un personnage montre sa case d'arrivée et y amène le focus ;
 *   valider cette case joue le coup. Échap annule. Une touche tenue enfoncée ne valide rien.
 * - **Passifs** (US-24) : la case survolée, sinon celle qui a le focus, montre sous le plateau le
 *   nom et le passif de ses personnages. Les lecteurs d'écran lisent le même texte, en
 *   description de la case.
 * - **Choix d'une cible** (L9) : si `targets` est donné, les autres personnages sont estompés ;
 *   valider une case choisit sa cible, sans rien envoyer ; Échap abandonne le choix.
 * - **Dernier coup** (`trail`, rejeu) : flèches et contours des déplacements passés, sans rien
 *   rendre jouable. Le texte du coup est écrit à côté du plateau.
 * - Les cases ont une clé stable : le focus reste en place quand la partie avance.
 *
 * Le fond (bases, zone d'arrivée, flèches) est décoratif et caché aux lecteurs d'écran.
 */
export class Board extends Component {
  static props = {
    label: T.string,
    pieces: T.array,
    traps: T.array.optional,
    moves: T.array,
    hinted: T.string.optional,
    busy: T.boolean,
    onPlay: T.func,
    targets: T.array.optional,
    targeted: T.string.optional,
    onTarget: T.func.optional,
    onCancelTarget: T.func.optional,
    trail: T.array.optional,
  };

  constructor(props) {
    super(props);
    this.state = { current: props.moves[0]?.fromCell ?? 'goal', selected: null, pointed: null, active: false };
    this.grid = null;
    this.setGrid = (element) => {
      this.grid = element;
    };
    this.onKeyDown = (event) => this.keyDown(event);
    this.onClick = (event) => this.activate(cellIdAt(event.target));
    this.onFocusIn = (event) => {
      const id = cellIdAt(event.target);
      if (id !== null) this.setState({ current: id, active: true });
    };
    this.onFocusOut = () => this.setState({ active: false });
    this.onMouseOver = (event) => {
      const id = cellIdAt(event.target);
      if (id !== this.state.pointed) this.setState({ pointed: id });
    };
    this.onMouseLeave = () => this.setState({ pointed: null });
  }

  /** Nouveau choix à faire : la tabulation entre sur le premier personnage jouable. */
  onUpdate(prevProps) {
    if (prevProps.moves === this.props.moves) return;
    if (this.state.selected !== null) this.setState({ selected: null });
    const first = this.props.moves[0]?.fromCell;
    if (first !== undefined && !this.grid.contains(globalThis.document.activeElement)) this.setState({ current: first });
  }

  /** Coup choisi, s'il est toujours possible. */
  get selected() {
    return this.props.moves.find((move) => sameMove(move, this.state.selected)) ?? null;
  }

  focusCell(id) {
    this.grid.querySelector(`[data-cell="${id}"]`)?.focus();
  }

  keyDown(event) {
    const id = cellIdAt(event.target);
    if (id === null || event.altKey || event.metaKey) return;
    if (event.key === 'Enter' || event.key === ' ') {
      event.preventDefault();
      if (!event.repeat) this.activate(id);
      return;
    }
    if (event.key === 'Escape') {
      if (this.props.targets) this.props.onCancelTarget();
      else this.cancel();
      return;
    }
    const target = gridTarget(CELLS, id, event.key, { ctrlKey: event.ctrlKey });
    if (target === null) return;
    event.preventDefault();
    this.focusCell(target);
  }

  activate(id) {
    const { moves, busy, onPlay, targets, targeted, onTarget } = this.props;
    if (id === null || busy) return;
    if (targets) {
      const target = chooseTarget(targets, targeted ?? null, id);
      if (target !== null) onTarget(target.key);
      return;
    }
    const choice = choose(moves, this.selected, id);
    if (choice?.type === 'play') onPlay(choice.move);
    else if (choice?.type === 'select') this.select(choice.move);
    else if (choice?.type === 'cancel') this.cancel();
  }

  select(move) {
    this.setState({ selected: move });
    this.focusCell(move.toCell);
  }

  cancel() {
    const { selected } = this;
    if (selected === null) return;
    this.setState({ selected: null });
    this.focusCell(selected.fromCell);
  }

  /** @param {object | null} focused seul coup montré (choisi ici, ou pointé dans la liste) */
  cell(cell, content, focused) {
    const { occupants = [], arrivals = [], departures = [], targets = [], targeted, trap = null } = content;
    const isTargeted = targets.some(({ key }) => key === targeted);
    const shownArrivals = focused === null ? arrivals : arrivals.filter((move) => sameMove(move, focused));
    const start = cell.kind === 'track' ? START_SEATS.get(cell.square) : undefined;
    const zone = cell.seat ?? start;
    const classes = ['ludo-board__cell', `ludo-board__cell--${cell.kind}`];
    if (zone !== undefined) classes.push('ludo-zone', `ludo-zone--${seatInfo(zone).key}`);
    if (start !== undefined) classes.push('ludo-board__cell--start');
    else if (SAFE_SQUARES.has(cell.square)) classes.push('ludo-board__cell--safe');
    if (shownArrivals.length > 0) classes.push(shownArrivals.some((move) => move.captured) ? 'ludo-board__cell--capture' : 'ludo-board__cell--legal');
    if (targets.length > 0) classes.push('ludo-board__cell--target');
    if (content.trailed) classes.push('ludo-board__cell--trail');
    if (occupants.length > 4) classes.push('ludo-board__cell--crowd');
    else if (occupants.length > 1) classes.push('ludo-board__cell--stack');
    const isStar = SAFE_SQUARES.has(cell.square);
    const playable = departures.length > 0 || arrivals.length > 0 || targets.length > 0;
    return h('div', {
      key: cell.id,
      role: 'gridcell',
      class: classes.join(' '),
      'data-cell': cell.id,
      tabindex: cell.id === this.state.current ? '0' : '-1',
      'aria-colindex': cell.col + 1,
      'aria-rowspan': cell.rowSpan ?? null,
      'aria-colspan': cell.colSpan ?? null,
      'aria-selected': playable ? String(isTargeted || departures.some((move) => sameMove(move, this.selected))) : null,
      'aria-describedby': occupants.length > 0 ? [...new Set(occupants.map((piece) => `passif-${piece.character}`))].join(' ') : null,
      'aria-label': cellName(cell, { ...content, arrivals: shownArrivals }),
      style: { '--row': cell.row + 1, '--col': cell.col + 1, '--rows': cell.rowSpan ?? 1, '--cols': cell.colSpan ?? 1 },
    },
    cell.kind === 'track' && !isStar && occupants.length === 0 && trap === null ? h('span', { class: 'ludo-board__num', 'aria-hidden': 'true' }, squareNumber(cell.square)) : null,
    isStar && occupants.length === 0 ? icon('case-sure') : null,
    shownArrivals.some((move) => move.captured) ? icon('sword', 'ludo-board__sword') : null,
    trap === null ? null : trapMarker(trap),
    occupants.map((piece) => pieceMarker(piece, departures.some((move) => move.character === piece.character))));
  }

  /** Fond décoratif : quatre bases et zone d'arrivée. */
  backdrop() {
    return h('div', { class: 'ludo-board__backdrop', 'aria-hidden': 'true' },
      SEAT_NUMBERS.map((seat) => {
        const [row, col] = BASE_CORNERS[seat];
        return h('div', { key: `base-${seat}`, class: `ludo-board__base ludo-zone ludo-zone--${seatInfo(seat).key}`, style: { '--row': row + 1, '--col': col + 1 } });
      }),
      h('div', { key: 'finish', class: 'ludo-board__finish' },
        SEAT_NUMBERS.map((seat) => h('span', { key: seat, class: `ludo-board__wedge ludo-zone ludo-zone--${seatInfo(seat).key}` })),
        h('span', { key: 'label', class: 'ludo-board__goal' }, 'Arrivée')));
  }

  /** Nom et passif des personnages d'une case, piège compris ; case vide : le mode d'emploi. */
  details(occupants, shielded, trap) {
    return h('div', { class: 'ludo-passives' },
      trap === null ? null : h('p', { key: 'piege' }, h('strong', null, trapName(trap)), `. ${cardInfo(trap.card).effect}`),
      occupants.length === 0 && trap === null
        ? h('p', { key: 'aide', class: 'ludo-muted' }, 'Survolez un personnage, ou donnez-lui le focus, pour lire son passif.')
        : occupants.map((piece) => h('p', { key: `${piece.seat}-${piece.character}` },
          h('strong', null, `${pieceName(piece)}${shielded.includes(piece) ? ', protégé' : ''}`), `. ${CHARACTERS[piece.character].passive}`)),
      Object.entries(CHARACTERS).map(([character, { passive }]) => h('span', { key: character, id: `passif-${character}`, hidden: '' }, passive)));
  }

  /** Une flèche par coup montré, au-dessus des cases ; les clics la traversent. */
  arrows(shown) {
    return h('svg', { class: 'ludo-board__arrows', viewBox: '0 0 15 15', 'aria-hidden': 'true', focusable: 'false' },
      h('defs', null, h('marker', { id: 'pointe-de-fleche', viewBox: '0 0 10 10', refX: '7', refY: '5', markerWidth: '5', markerHeight: '5', orient: 'auto' },
        h('path', { class: 'ludo-board__tip', d: 'M0 0 L10 5 L0 10 z' }))),
      shown.map((move) => {
        const a = centerOf(move.fromCell);
        const b = centerOf(move.toCell);
        const bend = { x: (a.x + b.x) / 2 + (b.y - a.y) * 0.35, y: (a.y + b.y) / 2 - (b.x - a.x) * 0.35 };
        return h('path', { key: `${move.fromCell}-${move.toCell}`, class: 'ludo-board__arrow', d: `M${a.x} ${a.y} Q${bend.x} ${bend.y} ${b.x} ${b.y}`, 'marker-end': 'url(#pointe-de-fleche)' });
      }));
  }

  render() {
    const { label, pieces, traps = [], moves, hinted, busy, targets, targeted, trail = [] } = this.props;
    const { selected } = this;
    const occupants = piecesByCell(pieces);
    const shielded = pieces.filter((piece) => isProtected(pieces, piece));
    const { pointed, active, current } = this.state;
    const focused = selected ?? moves.find((move) => move.character === hinted) ?? null;
    const trapAt = (id) => traps.find(({ square }) => id === `track-${square}`) ?? null;
    const looked = pointed ?? (active ? current : null);
    // Cible choisie : ses déplacements sont montrés avant l'envoi, comme un coup.
    const paths = targets?.find(({ key }) => key === targeted)?.paths ?? [];
    const shown = [...(focused === null ? moves : [focused]), ...paths, ...trail];
    return h('div', null,
      h('div', { class: 'ludo-board-wrap' }, h('div', { class: `ludo-board${targets?.some(({ cells }) => cells.length > 0) ? ' ludo-board--targeting' : ''}` },
        this.backdrop(),
        h('div', {
          class: 'ludo-board__grid', role: 'grid', 'aria-label': label, 'aria-describedby': 'aide-plateau', 'aria-busy': busy ? 'true' : null,
          'aria-rowcount': 15, 'aria-colcount': 15, ref: this.setGrid,
          onKeyDown: this.onKeyDown, onClick: this.onClick, onFocusIn: this.onFocusIn,
          onFocusOut: this.onFocusOut, onMouseOver: this.onMouseOver, onMouseLeave: this.onMouseLeave,
        },
        ROWS.map((cells, row) => h('div', { key: row, role: 'row', class: 'ludo-board__row', 'aria-rowindex': row + 1 },
          cells.map((cell) => this.cell(cell, {
            occupants: occupants.get(cell.id),
            shielded,
            arrivals: moves.filter((move) => move.toCell === cell.id),
            departures: moves.filter((move) => move.fromCell === cell.id),
            targets: targets?.filter(({ cells: aimed }) => aimed.includes(cell.id)),
            targeted,
            trap: trapAt(cell.id),
            trailed: trail.some(({ toCell }) => toCell === cell.id),
          }, focused))))),
        this.arrows(shown))),
      this.details(occupants.get(looked) ?? [], shielded, trapAt(looked)));
  }
}
