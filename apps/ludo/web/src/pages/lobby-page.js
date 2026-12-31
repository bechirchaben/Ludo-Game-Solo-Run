import { Component, Poller, h } from '../nyx.js';
import { CODE_MESSAGES, SORTS, createdAgo, freeSeats, joinError, normalizeCode, validateCode, visibleGames } from '../lobby/lobby.js';
import { avatarBadge } from '../ui/avatar.js';
import { FormField } from '../ui/form-field.js';
import { icon } from '../ui/icon.js';
import { Invitations } from '../ui/invitations.js';

/** Rythme d'interrogation du salon (synchronisation.md § 5.1). */
const POLL_INTERVAL = 3000;

/**
 * Échecs consécutifs avant le bandeau « Connexion perdue » : un échec isolé (3G) ne doit pas
 * faire clignoter l'interface (synchronisation.md § 7.2). L'événement offline l'affiche tout de suite.
 */
const FAILURES_BEFORE_BANNER = 2;

/** Rafraîchit « Créée il y a … » même quand le salon ne change pas (réponse 304). */
const CLOCK_INTERVAL = 30_000;

/**
 * Page /salon (S2-04, US-04 à US-06, maquette E2).
 *
 * - Parties ouvertes et joueurs en ligne, interrogés toutes les 3 s par le Poller de nyx-js
 *   (pause quand l'onglet est masqué, attente croissante après un échec, réponse 304 tant
 *   que rien ne change). Après 2 échecs consécutifs (ou hors ligne), « Connexion perdue »
 *   s'affiche sans effacer la liste ; « Connexion rétablie » est annoncé au retour.
 * - Recherche et tri **locaux** : aucune requête (US-04, critère 3).
 * - Créer une partie publique ou privée, rejoindre depuis la liste ou par code : la vue de
 *   la salle reçue est gardée (rooms) et le joueur va dans la salle d'attente.
 *
 * Les invitations à une revanche (S3-06) ont leur composant et leur propre rythme.
 *
 * @param {{ session: object, notices: object, lobby: object, results: object, rooms: object, layout: Function, fragment: Function, memberHeader: Function }} services
 */
export function createLobbyPage({ session, notices, lobby, results, rooms, layout, fragment, memberHeader }) {
  return class LobbyPage extends Component {
    constructor(props) {
      super(props);
      this.state = {
        status: 'loading',
        games: [],
        online: { count: 0, players: [] },
        lost: false,
        now: Date.now(),
        search: '',
        sort: 'recent',
        visibility: 'public',
        code: '',
        codeError: null,
        banner: null,
        busyGameId: null,
        attempt: 0,
        pending: null,
        leaving: false,
      };
      this.codeInput = null;
      this.focusCode = false;
      this.failures = 0;
      this.title = null;
      this.setTitle = (element) => {
        this.title = element;
      };
      this.onExpired = () => this.expire();
      this.onAccepted = (view, { invitedBy }) => this.enter(view, `Vous avez rejoint la revanche de ${invitedBy.nickname}.`);
      this.onDeclined = ({ invitedBy }) => {
        notices.push(`Revanche de ${invitedBy.nickname} refusée.`);
        // Le bouton utilisé vient de disparaître.
        this.title?.focus();
      };
    }

    onMount() {
      this.poller = new Poller({
        task: (signal) => lobby.list(signal).then((response) => this.received(response)),
        interval: POLL_INTERVAL,
        onError: (error) => this.pollFailed(error),
      });
      this.poller.start();
      // Hors ligne, le Poller se met en pause sans erreur : le bandeau s'affiche quand même ;
      // il disparaît à la première réponse reçue après le retour du réseau.
      this.listen(globalThis, 'offline', () => this.setState({ lost: true }));
      this.every(CLOCK_INTERVAL, () => this.setState({ now: Date.now() }));
    }

    onUnmount() {
      this.poller?.stop();
    }

    onUpdate() {
      if (!this.focusCode) return;
      this.focusCode = false;
      this.codeInput?.focus();
    }

    /** Un 304 renvoie le même objet : setState ne change rien, donc aucun rendu. */
    received(response) {
      this.failures = 0;
      if (response === this.lastResponse && !this.state.lost) return;
      this.lastResponse = response;
      // Une seule annonce au retour (role=status des notifications), pas une par essai.
      if (this.state.lost) notices.push('Connexion rétablie.', 'success');
      this.setState({ status: 'ready', games: response.data, online: response.online, lost: false, now: Date.now() });
    }

    pollFailed(error) {
      if (error?.status === 401) {
        this.expire();
        return;
      }
      this.failures += 1;
      this.setState({
        lost: this.state.lost || this.failures >= FAILURES_BEFORE_BANNER,
        status: this.state.status === 'loading' ? 'error' : this.state.status,
      });
    }

    /** Jeton expiré ou révoqué : retour à la connexion, puis ici. */
    expire() {
      this.poller?.stop();
      session.close();
      notices.push('Votre session a expiré. Reconnectez-vous.');
      this.props.router.navigate('/connexion?retour=%2Fsalon', { replace: true });
    }

    /** Salle créée ou rejointe : sa vue est gardée, puis direction la salle d'attente. */
    enter(view, message) {
      rooms.remember(view);
      notices.push(message);
      this.props.router.navigate(`/salle/${view.gameId}`);
    }

    /** Refus : bandeau (role="alert", rejoué à chaque essai grâce à sa clé) ou erreur sous le champ du code. */
    refused(error, { byCode = false } = {}) {
      if (error?.status === 401) {
        this.expire();
        return;
      }
      const { message, field, gameId } = joinError(error);
      if (field && byCode) {
        this.focusCode = true;
        this.setState({ codeError: message, banner: null, pending: null, busyGameId: null, attempt: this.state.attempt + 1 });
        return;
      }
      this.setState({ banner: { message, gameId }, pending: null, busyGameId: null, attempt: this.state.attempt + 1 });
    }

    async create(event) {
      event.preventDefault();
      if (this.state.pending !== null) return;
      this.setState({ pending: 'create', banner: null });
      try {
        const view = await this.request((signal) => lobby.create(this.state.visibility, signal));
        this.enter(view, view.code
          ? `Partie privée créée. Code d'invitation : ${view.code}.`
          : 'Partie publique créée : elle apparaît dans le salon des autres joueurs.');
      } catch (error) {
        if (error?.code !== 'ABORTED') this.refused(error);
      }
    }

    async joinByCode(event) {
      event.preventDefault();
      if (this.state.pending !== null) return;
      const code = normalizeCode(this.state.code);
      const rule = validateCode(code);
      if (rule !== null) {
        this.focusCode = true;
        this.setState({ code, codeError: CODE_MESSAGES[rule], banner: null, attempt: this.state.attempt + 1 });
        return;
      }
      this.setState({ code, codeError: null, banner: null, pending: 'code' });
      await this.join({ code }, { byCode: true });
    }

    async joinGame(game) {
      if (this.state.pending !== null) return;
      this.setState({ pending: 'list', busyGameId: game.id, banner: null });
      await this.join({ gameId: game.id });
    }

    async join(target, options) {
      try {
        const view = await this.request((signal) => lobby.join(target, signal));
        const host = view.players.find((player) => player.isHost)?.user.nickname ?? '';
        this.enter(view, `Vous avez rejoint la partie de ${host}.`);
      } catch (error) {
        if (error?.code !== 'ABORTED') this.refused(error, options);
      }
    }

    banner() {
      const { banner, attempt } = this.state;
      if (banner === null) return null;
      return h('div', { key: `refus-${attempt}`, class: 'nyx-banner nyx-banner--danger', role: 'alert' },
        icon('circle-alert', 'nyx-banner__icon'),
        h('p', { class: 'nyx-banner__text' }, banner.message, banner.gameId
          ? [' ', h('a', { href: `/salle/${banner.gameId}` }, 'Retourner à votre salle')]
          : null));
    }

    createForm() {
      const { visibility, pending } = this.state;
      const option = (value, label, help) => h('label', { key: value, class: 'nyx-choice__option' },
        h('input', {
          class: 'nyx-choice__input',
          type: 'radio',
          name: 'visibilite',
          value,
          checked: visibility === value,
          onChange: () => this.setState({ visibility: value }),
        }),
        icon('check', 'nyx-choice__check'),
        h('span', { class: 'nyx-choice__label' }, label, h('span', { class: 'nyx-choice__help' }, help)));

      return h('section', { class: 'nyx-tile ludo-lobby__panel', 'aria-labelledby': 'titre-creer' },
        h('h2', { id: 'titre-creer' }, 'Créer une partie'),
        h('form', { class: 'ludo-form', novalidate: '', onSubmit: (event) => this.create(event) },
          h('fieldset', { class: 'nyx-choice nyx-choice--segmented' },
            h('legend', { class: 'nyx-choice__legend' }, 'Visibilité'),
            h('div', { class: 'nyx-choice__options' },
              option('public', 'Publique', 'Visible dans le salon'),
              option('private', 'Privée', 'Sur code d\'invitation'))),
          h('button', {
            type: 'submit',
            class: 'nyx-button nyx-button--primary nyx-button--block',
            'aria-disabled': pending !== null ? 'true' : null,
          }, pending === 'create' ? 'Création…' : 'Créer la partie')));
    }

    codeForm() {
      const { code, codeError, pending } = this.state;
      return h('section', { class: 'nyx-tile ludo-lobby__panel', 'aria-labelledby': 'titre-code' },
        h('h2', { id: 'titre-code' }, 'Rejoindre par code'),
        h('form', { class: 'ludo-form ludo-code', novalidate: '', onSubmit: (event) => this.joinByCode(event) },
          h(FormField, {
            id: 'salon-code',
            name: 'code',
            label: 'Code de la partie (6 caractères)',
            type: 'text',
            autocomplete: 'off',
            value: code,
            error: codeError ?? undefined,
            onInput: (event) => this.setState({ code: event.target.value }),
            inputRef: (element) => {
              this.codeInput = element;
            },
          }),
          h('button', {
            type: 'submit',
            class: 'nyx-button',
            'aria-disabled': pending !== null ? 'true' : null,
          }, pending === 'code' ? 'Recherche…' : 'Rejoindre')));
    }

    gameCard(game) {
      const { now, busyGameId, pending } = this.state;
      const host = game.host.nickname;
      const full = freeSeats(game) === 0;
      return h('li', { key: game.id, class: 'nyx-tile ludo-open-game' },
        h('div', { class: 'ludo-open-game__head' },
          avatarBadge(game.host.avatar),
          h('div', null,
            h('h3', { class: 'ludo-open-game__title' }, `Partie de ${host}`),
            h('p', { class: 'ludo-muted' }, createdAgo(game.createdAt, new Date(now))))),
        h('div', { class: 'ludo-open-game__foot' },
          h('span', { class: 'nyx-badge' }, `${game.playerCount} sur 4 joueurs`),
          full
            ? h('span', { class: 'nyx-badge nyx-badge--neutral' }, 'Complète')
            : h('button', {
              type: 'button',
              class: 'nyx-button',
              'aria-label': `Rejoindre la partie de ${host}`,
              'aria-disabled': pending !== null ? 'true' : null,
              onClick: () => this.joinGame(game),
            }, busyGameId === game.id ? 'Connexion…' : 'Rejoindre')));
    }

    games() {
      const { status, games, search, sort } = this.state;
      const shown = visibleGames(games, { search, sort });
      let list;
      if (status === 'loading') {
        list = h('p', { class: 'ludo-muted', role: 'status' }, 'Chargement des parties…');
      } else if (status === 'error') {
        list = h('p', { class: 'ludo-muted' }, 'Les parties n\'ont pas pu être chargées : nouvelle tentative en cours.');
      } else if (games.length === 0) {
        list = h('p', { class: 'ludo-empty' }, 'Aucune partie ouverte pour l\'instant. Créez la vôtre : elle apparaîtra ici pour les autres joueurs.');
      } else if (shown.length === 0) {
        list = h('p', { class: 'ludo-empty' }, 'Aucune partie ne correspond à votre recherche.');
      } else {
        list = h('ul', { class: 'ludo-games' }, shown.map((game) => this.gameCard(game)));
      }

      return h('section', { class: 'ludo-lobby__games', 'aria-labelledby': 'titre-parties' },
        h('div', { class: 'ludo-lobby__heading' },
          h('h2', { id: 'titre-parties' }, 'Parties ouvertes'),
          h('span', { class: 'nyx-badge nyx-badge--neutral nyx-badge--count', 'aria-hidden': 'true' }, String(games.length))),
        // Annonce polie du nombre de parties : une partie qui arrive est signalée sans voler le focus.
        h('p', { class: 'nyx-u-visually-hidden', 'aria-live': 'polite' }, status === 'ready' ? `${games.length} partie${games.length > 1 ? 's' : ''} ouverte${games.length > 1 ? 's' : ''}.` : ''),
        h('div', { class: 'ludo-lobby__filters' },
          h('div', { class: 'nyx-field' },
            h('label', { class: 'nyx-field__label', for: 'salon-recherche' }, 'Rechercher un hôte'),
            h('input', {
              class: 'nyx-field__input',
              id: 'salon-recherche',
              type: 'search',
              value: search,
              autocomplete: 'off',
              spellcheck: 'false',
              onInput: (event) => this.setState({ search: event.target.value }),
            })),
          h('div', { class: 'nyx-field' },
            h('label', { class: 'nyx-field__label', for: 'salon-tri' }, 'Trier par'),
            h('select', {
              class: 'nyx-field__input',
              id: 'salon-tri',
              value: sort,
              onChange: (event) => this.setState({ sort: event.target.value }),
            }, SORTS.map((item) => h('option', { key: item.value, value: item.value, selected: item.value === sort }, item.label))))),
        list);
    }

    online() {
      const { online } = this.state;
      const others = online.count - online.players.length;
      return h('section', { class: 'nyx-tile ludo-online', 'aria-labelledby': 'titre-en-ligne' },
        h('div', { class: 'ludo-lobby__heading' },
          h('h2', { id: 'titre-en-ligne' }, 'Joueurs en ligne'),
          h('span', { class: 'nyx-badge nyx-badge--neutral nyx-badge--count', 'aria-hidden': 'true' }, String(online.count))),
        h('p', { class: 'nyx-u-visually-hidden' }, `${online.count} joueur${online.count > 1 ? 's' : ''} actif${online.count > 1 ? 's' : ''} ces 2 dernières minutes.`),
        h('ul', { class: 'ludo-online__list' },
          online.players.map((player) => h('li', { key: player.id, class: 'ludo-online__player' },
            avatarBadge(player.avatar, 'sm'),
            h('span', null, player.nickname)))),
        others > 0 ? h('p', { class: 'ludo-muted' }, `et ${others} autre${others > 1 ? 's' : ''}`) : null);
    }

    render() {
      const { lost } = this.state;
      return fragment(layout(memberHeader(this, 'salon'),
        h('h1', { tabindex: '-1', ref: this.setTitle }, 'Salon'),
        lost ? h('div', { class: 'nyx-banner nyx-banner--warning', role: 'status' },
          icon('wifi-off', 'nyx-banner__icon'), h('p', { class: 'nyx-banner__text' }, 'Connexion perdue, nouvelle tentative…')) : null,
        this.banner(),
        h(Invitations, { key: 'invitations', results, onAccepted: this.onAccepted, onDeclined: this.onDeclined, onExpired: this.onExpired }),
        h('div', { class: 'ludo-lobby' },
          h('div', { class: 'ludo-lobby__side' }, this.createForm(), this.codeForm()),
          this.games(),
          this.online())));
    }
  };
}
