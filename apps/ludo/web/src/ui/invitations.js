import { Component, Poller, T, h } from '../nyx.js';
import { rematchError } from '../results/results.js';
import { avatarBadge } from './avatar.js';
import { icon } from './icon.js';

/** Une invitation peut attendre quelques secondes : interrogation plus lente que le salon. */
const POLL_INTERVAL = 10_000;

/**
 * Invitations à une revanche, dans le salon (S3-06, US-17, maquette E2). Rien ne s'affiche
 * sans invitation ; la région polie est toujours là, pour annoncer celle qui arrive.
 *
 * Un échec d'interrogation est silencieux : le salon, interrogé plus souvent, affiche déjà
 * « Connexion perdue ». Accepter mène à la salle ; après un refus, la page replace le focus.
 */
export class Invitations extends Component {
  static props = {
    results: T.object,
    onAccepted: T.func,
    onDeclined: T.func,
    onExpired: T.func,
  };

  constructor(props) {
    super(props);
    this.state = { items: [], pending: null, error: null, attempt: 0 };
  }

  onMount() {
    this.poller = new Poller({
      task: (signal) => this.props.results.invitations(signal).then((response) => {
        if (!signal.aborted && response !== this.last) {
          this.last = response;
          this.setState({ items: response.data });
        }
      }),
      interval: POLL_INTERVAL,
      onError: (error) => {
        if (error?.status === 401) this.props.onExpired();
      },
    });
    this.poller.start();
  }

  onUnmount() {
    this.poller?.stop();
  }

  async answer(invitation, status) {
    if (this.state.pending !== null) return;
    this.setState({ pending: invitation.id, error: null });
    let response;
    try {
      response = await this.request((signal) => this.props.results.answer(invitation.id, status, signal));
    } catch (error) {
      if (error?.code === 'ABORTED') return;
      if (error?.status === 401) {
        this.props.onExpired();
        return;
      }
      this.setState({ pending: null, error: rematchError(error), attempt: this.state.attempt + 1 });
      this.poller.now();
      return;
    }
    if (response.game !== null) {
      this.props.onAccepted(response.game, invitation);
      return;
    }
    this.setState({ pending: null, items: this.state.items.filter(({ id }) => id !== invitation.id) });
    this.props.onDeclined(invitation);
  }

  item(invitation) {
    const { nickname, avatar } = invitation.invitedBy;
    const button = (status, tone, label) => h('button', {
      key: status,
      type: 'button',
      class: `nyx-button${tone}`,
      'aria-label': `${label} la revanche de ${nickname}`,
      'aria-disabled': this.state.pending !== null ? 'true' : null,
      onClick: () => this.answer(invitation, status),
    }, label);
    return h('li', { key: invitation.id, class: 'nyx-list__item' },
      avatarBadge(avatar, 'sm'),
      h('span', { class: 'ludo-invitations__text' }, `${nickname} propose une revanche.`),
      button('accepted', ' nyx-button--primary', 'Accepter'),
      button('declined', '', 'Refuser'));
  }

  render() {
    const { items, error, attempt } = this.state;
    const names = items.map(({ invitedBy }) => `${invitedBy.nickname} propose une revanche.`).join(' ');
    return h('div', { class: 'ludo-invitations' },
      h('p', { class: 'nyx-u-visually-hidden', 'aria-live': 'polite' }, names),
      error === null ? null : h('div', { key: `refus-${attempt}`, class: 'nyx-banner nyx-banner--danger', role: 'alert' },
        icon('circle-alert', 'nyx-banner__icon'), h('p', { class: 'nyx-banner__text' }, error)),
      items.length === 0 ? null : h('section', { key: 'liste', class: 'nyx-tile', 'aria-labelledby': 'titre-invitations' },
        h('h2', { id: 'titre-invitations' }, 'Invitations'),
        h('ul', { class: 'nyx-list nyx-list--divided', role: 'list' }, items.map((invitation) => this.item(invitation)))));
  }
}
