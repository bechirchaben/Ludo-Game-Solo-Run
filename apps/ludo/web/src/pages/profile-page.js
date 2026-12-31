import { Component, Tabs, h } from '../nyx.js';
import { formatRate, memberSince, profileChanges } from '../account/profile.js';
import { clientErrors, serverErrors, summary } from '../account/form-errors.js';
import { NICKNAME_HELP, validateProfile } from '../account/rules.js';
import { avatarBadge } from '../ui/avatar.js';
import { AvatarChoice } from '../ui/avatar-choice.js';
import { FormField } from '../ui/form-field.js';
import { History } from '../ui/history.js';
import { icon } from '../ui/icon.js';

const LABELS = { nickname: 'Pseudonyme', avatarId: 'Avatar' };

/**
 * Page /profil (S2-03, US-03, maquette E6) : identité modifiable et statistiques.
 *
 * - Chargement : profil et avatars en parallèle ; l'en-tête et le titre utilisent déjà la
 *   session, la page n'est donc jamais vide. Un échec propose « Réessayer ».
 * - Enregistrement : mêmes règles et même affichage des erreurs que l'inscription (bandeau
 *   `role="alert"`, message sous le champ, focus sur le premier champ fautif). Seuls les
 *   champs modifiés partent ; la session suit, donc l'en-tête aussi.
 * - Jeton expiré (401) : la session est fermée et le joueur renvoyé à la connexion, avec
 *   /profil comme adresse de retour.
 *
 * Onglets « Historique » et « Statistiques » (S3-06) ; la page des données personnelles arrive
 * avec S3-14.
 *
 * @param {{ session: object, notices: object, accounts: object, results: object, layout: Function, fragment: Function, memberHeader: Function }} services
 */
export function createProfilePage({ session, notices, accounts, results, layout, fragment, memberHeader }) {
  return class ProfilePage extends Component {
    constructor(props) {
      super(props);
      this.state = {
        status: 'loading',
        me: null,
        avatars: [],
        values: { nickname: '', avatarId: 0 },
        errors: {},
        banner: null,
        attempt: 0,
        pending: false,
        leaving: false,
      };
      this.inputs = {};
      this.focusNext = null;
      this.onExpired = () => this.expire();
    }

    onMount() {
      this.load();
    }

    onUpdate() {
      if (this.focusNext === null) return;
      this.inputs[this.focusNext]?.focus();
      this.focusNext = null;
    }

    async load() {
      this.setState({ status: 'loading' });
      try {
        const [me, avatars] = await this.request((signal) => Promise.all([accounts.me(signal), accounts.avatars(signal)]));
        session.update(me);
        this.setState({ status: 'ready', me, avatars: avatars.data, values: { nickname: me.nickname, avatarId: me.avatar.id } });
      } catch (error) {
        if (error?.code === 'ABORTED') return;
        if (error?.status === 401) this.expire();
        else this.setState({ status: 'error' });
      }
    }

    /** Jeton expiré ou révoqué : retour à la connexion, puis ici. */
    expire() {
      session.close();
      notices.push('Votre session a expiré. Reconnectez-vous.');
      this.props.router.navigate('/connexion?retour=%2Fprofil', { replace: true });
    }

    fail(errors, banner) {
      this.focusNext = Object.keys(errors)[0] ?? 'nickname';
      this.setState({ errors, banner, attempt: this.state.attempt + 1, pending: false });
    }

    async save(event) {
      event.preventDefault();
      if (this.state.pending) return;

      const values = { ...this.state.values, nickname: this.state.values.nickname.trim() };
      const rules = validateProfile(values);
      if (Object.keys(rules).length > 0) {
        const errors = clientErrors(rules, values);
        this.fail(errors, summary(errors, LABELS));
        return;
      }
      const changes = profileChanges(this.state.me, values);
      if (Object.keys(changes).length === 0) {
        notices.push('Aucune modification à enregistrer.');
        return;
      }

      this.setState({ pending: true });
      let me;
      try {
        me = await this.request((signal) => accounts.updateMe(changes, signal));
      } catch (error) {
        if (error?.code === 'ABORTED') return;
        if (error?.status === 401) {
          this.expire();
          return;
        }
        const { fields, banner } = serverErrors(error, values, LABELS);
        this.fail(fields, banner);
        return;
      }
      session.update(me);
      this.setState({ me, values: { nickname: me.nickname, avatarId: me.avatar.id }, errors: {}, banner: null, pending: false });
      notices.push('Profil enregistré.', 'success');
    }

    identity() {
      const { me, avatars, values, errors, banner, attempt, pending } = this.state;
      return h('section', { class: 'nyx-tile ludo-profile__identity', 'aria-labelledby': 'titre-identite' },
        h('h2', { id: 'titre-identite' }, 'Identité'),
        h('div', { class: 'ludo-identity' },
          avatarBadge(me.avatar, 'lg'),
          h('div', null,
            h('p', { class: 'ludo-identity__name' }, me.nickname),
            h('p', { class: 'ludo-muted' }, `Avatar : ${me.avatar.label}`),
            h('p', { class: 'ludo-muted' }, memberSince(me.createdAt)))),
        h('form', { class: 'ludo-form', id: 'profil', novalidate: '', onSubmit: (event) => this.save(event) },
          banner ? h('div', { key: `bandeau-${attempt}`, class: 'nyx-banner nyx-banner--danger', role: 'alert' },
            icon('circle-alert', 'nyx-banner__icon'), h('p', { class: 'nyx-banner__text' }, banner)) : null,
          h(FormField, {
            id: 'profil-nickname',
            name: 'nickname',
            label: LABELS.nickname,
            type: 'text',
            autocomplete: 'nickname',
            help: NICKNAME_HELP,
            value: values.nickname,
            error: errors.nickname,
            onInput: (event) => this.setState({ values: { ...this.state.values, nickname: event.target.value } }),
            inputRef: (element) => {
              this.inputs.nickname = element;
            },
          }),
          h(AvatarChoice, {
            id: 'profil-avatar',
            legend: LABELS.avatarId,
            avatars,
            value: values.avatarId,
            error: errors.avatarId,
            onChange: (avatarId) => this.setState({ values: { ...this.state.values, avatarId } }),
            inputRef: (element) => {
              this.inputs.avatarId = element;
            },
          }),
          h('button', {
            type: 'submit',
            class: 'nyx-button nyx-button--primary nyx-button--block',
            'aria-disabled': pending ? 'true' : null,
          }, pending ? 'Enregistrement…' : 'Enregistrer')));
    }

    statistics() {
      const { stats } = this.state.me;
      const tiles = [
        ['Parties jouées', String(stats.gamesPlayed)],
        ['Victoires', String(stats.wins)],
        ['Taux de victoire', formatRate(stats.winRate)],
      ];
      return h('div', { class: 'ludo-profile__stats' },
        h('dl', { class: 'ludo-stats' },
          tiles.map(([label, value]) => h('div', { key: label, class: 'ludo-stat' },
            h('dt', { class: 'ludo-stat__label' }, label),
            h('dd', { class: 'ludo-stat__value' }, value)))),
        h('p', { class: 'ludo-muted' }, stats.gamesPlayed === 0
          ? 'Aucune partie terminée pour l\'instant : vos statistiques se rempliront à la fin de votre première partie.'
          : 'Calculées sur vos parties terminées ; une partie quittée en cours compte comme perdue.'));
    }

    games() {
      const { me } = this.state;
      return h('section', { class: 'nyx-tile ludo-profile__games', 'aria-labelledby': 'titre-parties' },
        h('h2', { id: 'titre-parties' }, 'Mes parties'),
        h(Tabs, {
          id: 'parties',
          label: 'Mes parties',
          tabs: [
            { id: 'historique', label: 'Historique', content: h(History, { results, userId: me.id, onExpired: this.onExpired }) },
            { id: 'statistiques', label: 'Statistiques', content: this.statistics() },
          ],
        }));
    }

    content() {
      const { status } = this.state;
      if (status === 'loading') {
        return h('p', { class: 'ludo-muted', role: 'status' }, 'Chargement du profil…');
      }
      if (status === 'error') {
        return h('div', { class: 'nyx-banner nyx-banner--danger', role: 'alert' },
          icon('circle-alert', 'nyx-banner__icon'),
          h('p', { class: 'nyx-banner__text' }, 'Le profil n\'a pas pu être chargé. Vérifiez votre connexion, puis réessayez.'),
          h('button', { type: 'button', class: 'nyx-button', onClick: () => this.load() }, 'Réessayer'));
      }
      return h('div', { class: 'ludo-profile' }, this.identity(), this.games());
    }

    render() {
      const nickname = this.state.me?.nickname ?? session.user()?.nickname ?? '';
      return fragment(layout(memberHeader(this, 'profil'),
        h('h1', null, `Profil de ${nickname}`),
        this.content()));
    }
  };
}
