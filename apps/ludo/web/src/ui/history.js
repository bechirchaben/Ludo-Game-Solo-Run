import { SEATS, seatMarker } from './seat-marker.js';
import { Component, T, h } from '../nyx.js';
import { seatColor } from '../game/words.js';
import { dayText, historyLine, replayUrl } from '../results/results.js';
import { icon } from './icon.js';
import { pagination } from './pagination.js';

/**
 * Historique du joueur (S3-06, maquette E6) : ses parties terminées, 10 par page. La page
 * affichée reste en place pendant le chargement de la suivante. « Revoir » ouvre le
 * rejeu (S3-07) ; son nom accessible dit de quelle partie, car il est répété à chaque ligne.
 */
export class History extends Component {
  static props = { results: T.object, userId: T.number, onExpired: T.func };

  constructor(props) {
    super(props);
    this.state = { status: 'loading', response: null };
    this.wanted = 1;
    this.go = (page) => this.load(page);
  }

  onMount() {
    this.load(1);
  }

  async load(page) {
    this.wanted = page;
    this.setState({ status: 'loading' });
    try {
      const response = await this.request((signal) => this.props.results.history(page, signal));
      if (this.wanted === page) this.setState({ status: 'ready', response });
    } catch (error) {
      if (error?.code === 'ABORTED' || this.wanted !== page) return;
      if (error?.status === 401) this.props.onExpired();
      else this.setState({ status: 'error' });
    }
  }

  item(game) {
    const line = historyLine(game, this.props.userId);
    const { label, letter } = SEATS[seatColor(line.seat)];
    return h('li', { key: game.gameId, class: 'nyx-list__item' },
      seatMarker(seatColor(line.seat)),
      h('span', { class: 'ludo-history__game' },
        h('span', { class: 'ludo-history__outcome' }, line.outcome),
        h('span', { class: 'ludo-muted' }, `${line.detail}, vous jouiez ${label} (${letter})`)),
      h('span', { class: `nyx-badge${line.isWon ? ' nyx-badge--warning' : ' nyx-badge--neutral'}` },
        line.isWon ? icon('crown', 'ludo-icon--sm nyx-badge__icon') : null, line.place),
      h('a', { class: 'nyx-button nyx-button--sm', href: replayUrl(game.gameId), 'aria-label': `Revoir la partie du ${dayText(game.finishedAt)}` }, 'Revoir'));
  }

  render() {
    const { status, response } = this.state;
    const failed = status === 'error' ? h('div', { key: 'echec', class: 'nyx-banner nyx-banner--danger', role: 'alert' },
      icon('circle-alert', 'nyx-banner__icon'),
      h('p', { class: 'nyx-banner__text' }, 'L\'historique n\'a pas pu être chargé.'),
      h('button', { type: 'button', class: 'nyx-button', onClick: () => this.load(this.wanted) }, 'Réessayer')) : null;
    if (response === null) return failed ?? h('p', { class: 'ludo-muted', role: 'status' }, 'Chargement de l\'historique…');
    if (response.pagination.totalItems === 0) return h('p', { class: 'ludo-empty' }, 'Aucune partie terminée pour l\'instant. Vos parties apparaîtront ici.');
    const { page, totalPages } = response.pagination;
    return h('div', { class: 'ludo-history', 'aria-busy': status === 'loading' ? 'true' : null },
      failed,
      h('ul', { key: 'liste', class: 'nyx-list nyx-list--divided', role: 'list' }, response.data.map((game) => this.item(game))),
      pagination({ page, totalPages, label: 'Pages de l\'historique', onPage: this.go }));
  }
}
