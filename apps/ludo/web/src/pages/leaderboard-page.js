import { formatRate } from '../account/profile.js';
import { Component, h } from '../nyx.js';
import { LEADERBOARD_SORTS, leaderboardQuery, leaderboardUrl, standingText } from '../results/results.js';
import { avatarBadge } from '../ui/avatar.js';
import { icon } from '../ui/icon.js';
import { pagination } from '../ui/pagination.js';

/**
 * Page /classement (S3-06, US-23, maquette E6b) : classement général, 50 joueurs par page.
 *
 * - Page et tri sont **dans l'adresse** (`?page=2&tri=wins`) : « Précédent » du navigateur,
 *   rechargement et partage du lien fonctionnent. Changer l'adresse garde cette page montée
 *   (même route) : `onUpdate` recharge.
 * - Le tri est fait **par le serveur** : trier la seule page affichée donnerait un faux
 *   classement. Il ne change jamais le rang, seulement l'ordre des lignes.
 * - Changer de page amène le focus au titre (routeur) ; trier le laisse sur l'en-tête utilisé.
 *
 * @param {{ session: object, notices: object, results: object, layout: Function, fragment: Function, memberHeader: Function }} services
 */
export function createLeaderboardPage({ session, notices, results, layout, fragment, memberHeader }) {
  return class LeaderboardPage extends Component {
    constructor(props) {
      super(props);
      this.state = { status: 'loading', response: null, sort: 'rank', leaving: false };
      this.go = (page) => this.props.router.navigate(leaderboardUrl({ page, sort: leaderboardQuery(this.props.query).sort }));
    }

    onMount() {
      this.load();
    }

    onUpdate(previous) {
      if (previous.url !== this.props.url) this.load();
    }

    async load() {
      const { url } = this.props;
      const wanted = leaderboardQuery(this.props.query);
      this.setState({ status: 'loading' });
      try {
        const response = await this.request((signal) => results.leaderboard(wanted, signal));
        // Deux clics rapides : seule la réponse de l'adresse affichée compte.
        if (url === this.props.url) this.setState({ status: 'ready', response, sort: wanted.sort });
      } catch (error) {
        if (error?.code === 'ABORTED' || url !== this.props.url) return;
        if (error?.status !== 401) {
          this.setState({ status: 'error' });
          return;
        }
        session.close();
        notices.push('Votre session a expiré. Reconnectez-vous.');
        this.props.router.navigate(`/connexion?retour=${encodeURIComponent(url)}`, { replace: true });
      }
    }

    /** Un nouveau tri repart de la première page ; le routeur a donné le focus au titre, on le reprend. */
    sortBy(sort, button) {
      this.props.router.navigate(leaderboardUrl({ page: 1, sort }), { replace: true });
      button.focus();
    }

    head({ key, label, direction }) {
      const sorted = this.state.sort === key;
      return h('th', { key, class: 'nyx-table__head nyx-table__cell--number', scope: 'col', 'aria-sort': sorted ? direction : 'none' },
        h('button', { type: 'button', class: 'nyx-table__sort', onClick: (event) => this.sortBy(key, event.currentTarget) }, label));
    }

    row({ rank, user, gamesPlayed, wins, winRate }) {
      const isMe = user.id === session.user()?.id;
      const number = (key, value) => h('td', { key, class: 'nyx-table__cell nyx-table__cell--number' }, value);
      return h('tr', { key: user.id, class: 'nyx-table__row', 'aria-current': isMe ? 'true' : null },
        number('rang', String(rank)),
        h('th', { key: 'joueur', class: 'nyx-table__cell', scope: 'row' },
          h('span', { class: 'ludo-ranking__player' },
            avatarBadge(user.avatar, 'sm'),
            h('span', null, user.nickname, isMe ? ' (vous)' : ''),
            rank === 1 ? h('span', { class: 'nyx-badge nyx-badge--warning' }, icon('crown', 'ludo-icon--sm nyx-badge__icon'), '1er') : null)),
        number('parties', String(gamesPlayed)),
        number('victoires', String(wins)),
        number('taux', formatRate(winRate)));
    }

    table({ data, pagination: { page, totalPages } }) {
      const [rank, ...others] = LEADERBOARD_SORTS;
      return h('div', { key: 'tableau', class: 'nyx-table-scroll', role: 'region', 'aria-labelledby': 'titre-tableau', tabindex: '0', 'aria-busy': this.state.status === 'loading' ? 'true' : null },
        h('table', { class: 'nyx-table ludo-ranking' },
          h('caption', { class: 'nyx-table__caption', id: 'titre-tableau' }, `Classement général, page ${page} sur ${Math.max(1, totalPages)}`),
          h('thead', null, h('tr', null,
            this.head(rank),
            h('th', { key: 'joueur', class: 'nyx-table__head', scope: 'col' }, 'Joueur'),
            others.map((column) => this.head(column)))),
          h('tbody', null, data.map((entry) => this.row(entry)))));
    }

    content() {
      const { status, response } = this.state;
      const failed = status === 'error' ? h('div', { key: 'echec', class: 'nyx-banner nyx-banner--danger', role: 'alert' },
        icon('circle-alert', 'nyx-banner__icon'),
        h('p', { class: 'nyx-banner__text' }, 'Le classement n\'a pas pu être chargé. Vérifiez votre connexion, puis réessayez.'),
        h('button', { type: 'button', class: 'nyx-button', onClick: () => this.load() }, 'Réessayer')) : null;
      if (response === null) return [failed ?? h('p', { key: 'attente', class: 'ludo-muted', role: 'status' }, 'Chargement du classement…')];
      const { page, totalItems, totalPages } = response.pagination;
      if (totalItems === 0) return [failed, h('p', { key: 'vide', class: 'ludo-empty' }, 'Personne n\'a encore terminé de partie : la première place est à prendre.')];
      return [failed,
        h('p', { key: 'place' }, standingText(response.me, totalItems)),
        response.data.length === 0 ? h('p', { key: 'trop-loin', class: 'ludo-empty' }, 'Cette page n\'existe pas.') : this.table(response),
        h('div', { key: 'pages' }, pagination({ page, totalPages, label: 'Pages du classement', onPage: this.go }))];
    }

    render() {
      return fragment(layout(memberHeader(this, 'classement'),
        h('h1', null, 'Classement général'),
        h('div', { class: 'ludo-leaderboard' }, this.content())));
    }
  };
}
