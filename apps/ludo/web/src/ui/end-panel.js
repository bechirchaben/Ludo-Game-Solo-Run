import { Component, T, h } from '../nyx.js';
import { outcome, replayUrl, standings } from '../results/results.js';
import { avatarBadge } from './avatar.js';
import { icon } from './icon.js';
import { seatMarker } from './seat-marker.js';

const COLUMNS = ['Arrivés', 'Cases', 'Captures', 'Cartes jouées', 'Capacités'];

/**
 * Fin de partie (S3-06, US-17, maquette E5) : gagnant, classement final avec les statistiques
 * de la partie, puis la revanche et le rejeu.
 *
 * - Le classement est un vrai tableau : sur un écran étroit, lui seul défile (région nommée,
 *   atteignable au clavier).
 * - `rematch.invitation` : `undefined` tant qu'aucune revanche n'est proposée (ou que la
 *   réponse n'est pas arrivée), l'invitation reçue, ou null s'il n'y a rien à accepter ici.
 * - « Revanche » et « Accepter » ont des clés différentes : une touche tenue au moment du
 *   remplacement n'accepte pas à la place du joueur.
 */
export class EndPanel extends Component {
  static props = {
    view: T.object,
    pending: T.string.optional,
    rematch: T.shape({ invitation: T.any.optional, onPropose: T.func, onAnswer: T.func }),
    titleRef: T.func.optional,
  };

  row(line) {
    const number = (key, value) => h('td', { key, class: 'nyx-table__cell nyx-table__cell--number' }, String(value));
    return h('tr', { key: line.seat, class: 'nyx-table__row', 'aria-current': line.isMe ? 'true' : null },
      number('rang', line.rank),
      h('th', { key: 'joueur', class: 'nyx-table__cell', scope: 'row' },
        h('span', { class: 'ludo-ranking__player' },
          seatMarker(line.color), avatarBadge(line.user.avatar, 'sm'),
          h('span', null, line.user.nickname, line.isMe ? ' (vous)' : ''),
          line.isWinner ? h('span', { class: 'nyx-badge nyx-badge--warning' }, icon('crown', 'ludo-icon--sm nyx-badge__icon'), 'Vainqueur') : null,
          line.departed ? h('span', { class: 'nyx-badge nyx-badge--neutral' }, line.departed) : null)),
      [line.arrived, line.progress, line.captures, line.cardsPlayed, line.abilitiesUsed]
        .map((value, index) => number(COLUMNS[index], value)));
  }

  table() {
    return h('div', { class: 'nyx-table-scroll', role: 'region', 'aria-labelledby': 'titre-classement', tabindex: '0' },
      h('table', { class: 'nyx-table ludo-ranking' },
        h('caption', { class: 'nyx-table__caption', id: 'titre-classement' }, 'Classement final'),
        h('thead', null, h('tr', null,
          h('th', { class: 'nyx-table__head nyx-table__cell--number', scope: 'col' }, 'Rang'),
          h('th', { class: 'nyx-table__head', scope: 'col' }, 'Joueur'),
          COLUMNS.map((label) => h('th', { key: label, class: 'nyx-table__head nyx-table__cell--number', scope: 'col' }, label)))),
        h('tbody', null, standings(this.props.view).map((line) => this.row(line)))));
  }

  /** Proposer, répondre, ou dire que c'est déjà fait. */
  choices() {
    const { view, pending, rematch } = this.props;
    const { invitation, onPropose, onAnswer } = rematch;
    const button = (key, tone, onClick, ...content) => h('button', {
      key, type: 'button', class: `nyx-button${tone}`, 'aria-disabled': pending ? 'true' : null, onClick,
    }, ...content);
    if (view.result.rematchGameId === null) {
      return [button('proposer', ' nyx-button--primary', onPropose, pending === 'rematch' ? 'Création de la salle…' : 'Revanche'),
        h('p', { key: 'aide', class: 'ludo-muted' }, 'Ouvre une nouvelle salle privée et y invite les joueurs de cette partie.')];
    }
    if (invitation === undefined) return [h('p', { key: 'attente', class: 'ludo-muted' }, 'Une revanche est proposée…')];
    if (invitation === null) {
      return [h('p', { key: 'deja' }, 'Une revanche a déjà été proposée pour cette partie. Si une invitation vous attend, elle est dans le salon.')];
    }
    const { nickname } = invitation.invitedBy;
    return [h('p', { key: 'proposee' }, `${nickname} propose une revanche.`),
      button('accepter', ' nyx-button--primary', () => onAnswer(invitation, 'accepted'), icon('check'), `Accepter (${nickname})`),
      button('refuser', '', () => onAnswer(invitation, 'declined'), 'Refuser')];
  }

  render() {
    const { title, detail } = outcome(this.props.view);
    return h('div', { class: 'ludo-end' },
      h('div', { class: 'nyx-banner nyx-banner--success ludo-end__banner' },
        icon('crown', 'nyx-banner__icon'),
        h('div', { class: 'nyx-banner__text' },
          h('h2', { id: 'titre-fin', tabindex: '-1', ref: this.props.titleRef }, title),
          h('p', null, detail))),
      this.table(),
      h('section', { class: 'nyx-tile ludo-end__next', 'aria-labelledby': 'titre-suite' },
        h('h2', { id: 'titre-suite' }, 'Et maintenant ?'),
        this.choices(),
        h('a', { key: 'rejeu', class: 'nyx-button', href: replayUrl(this.props.view.gameId) }, 'Revoir la partie'),
        h('a', { key: 'salon', class: 'nyx-button', href: '/salon' }, 'Retour au salon')));
  }
}
