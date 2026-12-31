import { REASONS, chatError, counter, unreadLabel } from '../chat/chat.js';
import { Component, Disclosure, Modal, T, h } from '../nyx.js';
import { choiceList } from './choice-list.js';
import { icon } from './icon.js';
import { seatMarker } from './seat-marker.js';

const time = new Intl.DateTimeFormat('fr-FR', { hour: '2-digit', minute: '2-digit' });

/**
 * Discussion (L13, S3-05) : le même panneau repliable en salle d'attente et en partie.
 *
 * - Le texte des joueurs passe par des nœuds texte du DOM virtuel : du HTML s'affiche tel quel.
 * - Aucune région live ici : la page annonce « 2 nouveaux messages », jamais chaque message.
 * - Après un signalement, le bouton disparaît : le focus va à la mention « Signalé » qui le remplace.
 */
export class Chat extends Component {
  static props = {
    feed: T.object,
    players: T.array,
    canWrite: T.boolean,
    onReported: T.func,
  };

  constructor(props) {
    super(props);
    this.state = { target: null, reason: null, error: null, attempt: 0, busy: false };
    this.chat = this.connect(props.feed.store, (state) => state);
    this.list = null;
    this.input = null;
    this.atEnd = true;
    this.focusReported = null;
    this.setList = (element) => {
      this.list = element;
    };
    this.setInput = (element) => {
      this.input = element;
    };
    this.onScroll = () => {
      // Replié, le panneau n'a pas de hauteur : sa position ne veut rien dire.
      if (this.list.clientHeight > 0) this.atEnd = this.list.scrollTop + this.list.clientHeight >= this.list.scrollHeight - 8;
    };
    this.toggle = (open) => props.feed.toggle(open);
    this.close = () => this.setState({ target: null });
  }

  onMount() {
    this.follow();
  }

  onUpdate() {
    this.follow();
    if (this.focusReported === null) return;
    const mention = this.list?.querySelector(`[data-reported="${this.focusReported}"]`);
    if (!mention) return;
    this.focusReported = null;
    // Après la fermeture de la fenêtre, qui rend d'abord le focus à l'élément d'avant.
    this.after(0, () => mention.focus());
  }

  /** La liste suit les nouveaux messages, sauf si le joueur est remonté lire. */
  follow() {
    if (this.list !== null && this.atEnd) this.list.scrollTop = this.list.scrollHeight;
  }

  async send(event) {
    event.preventDefault();
    this.atEnd = true;
    if (!(await this.props.feed.send())) this.input?.focus();
  }

  ask(message) {
    this.setState({ target: message, reason: null, error: null });
  }

  async report() {
    const { target, reason, busy, attempt } = this.state;
    if (busy || target === null) return;
    if (reason === null) {
      this.setState({ error: 'Choisissez un motif.', attempt: attempt + 1 });
      return;
    }
    this.setState({ busy: true, error: null });
    try {
      await this.request((signal) => this.props.feed.report(target.id, reason, signal));
      this.focusReported = target.id;
      this.setState({ busy: false, target: null });
      this.props.onReported();
    } catch (error) {
      if (error?.code !== 'ABORTED') this.setState({ busy: false, error: chatError(error), attempt: attempt + 1 });
    }
  }

  message(message, reported) {
    const { feed, players } = this.props;
    const { id, author, body, isHidden, createdAt } = message;
    const mine = author.id === feed.userId;
    const player = players.find(({ user }) => user.id === author.id);
    return h('li', { key: id, class: 'ludo-chat__message' },
      // Un joueur parti de la salle n'a plus de siège : son nom suffit.
      player ? seatMarker(player.color) : h('span', null),
      h('div', { class: 'ludo-chat__content' },
        h('p', { class: 'ludo-chat__head' },
          h('strong', null, author.nickname, mine ? ' (vous)' : ''), ' ',
          h('time', { class: 'ludo-muted', datetime: createdAt }, time.format(new Date(createdAt)))),
        isHidden ? h('p', { key: 'masque', class: 'ludo-chat__hidden' }, 'Message masqué par la modération.')
          : h('p', { key: 'texte', class: 'ludo-chat__text' }, body)),
      mine || isHidden ? null : this.reportControl(message, reported));
  }

  reportControl(message, reported) {
    if (reported) return h('span', { key: 'signale', class: 'nyx-badge nyx-badge--neutral', tabindex: '-1', 'data-reported': message.id }, 'Signalé');
    return h('button', {
      key: 'signaler', type: 'button', class: 'nyx-button nyx-button--ghost nyx-button--icon', 'aria-haspopup': 'dialog',
      'aria-label': `Signaler le message de ${message.author.nickname}`, onClick: () => this.ask(message),
    }, icon('flag'));
  }

  history({ status, messages, reported }) {
    if (status === 'loading') return h('p', { key: 'chargement', class: 'ludo-muted' }, 'Chargement de la discussion…');
    if (status === 'error') return h('p', { key: 'echec', class: 'ludo-muted' }, 'La discussion n\'a pas pu être chargée : nouvelle tentative en cours.');
    if (messages.length === 0) return h('p', { key: 'vide', class: 'ludo-muted' }, 'Aucun message pour l\'instant.');
    return h('div', { key: 'messages', class: 'ludo-chat__scroll', ref: this.setList, onScroll: this.onScroll, tabindex: '0', role: 'region', 'aria-label': 'Messages' },
      h('ol', { class: 'ludo-chat__list' }, messages.map((message) => this.message(message, reported.includes(message.id)))));
  }

  form({ draft, sending, error, attempt }) {
    if (!this.props.canWrite) return h('p', { key: 'lecture', class: 'ludo-muted' }, 'Vous ne jouez plus : vous pouvez lire la discussion, sans y écrire.');
    return h('form', { key: 'envoi', class: 'nyx-field nyx-field--inline', novalidate: '', onSubmit: (event) => this.send(event) },
      h('label', { class: 'nyx-field__label', for: 'discussion-message' }, 'Votre message'),
      h('input', {
        id: 'discussion-message', class: 'nyx-field__input', type: 'text', name: 'message', autocomplete: 'off', value: draft, ref: this.setInput,
        'aria-invalid': error === null ? null : 'true', 'aria-describedby': error === null ? 'discussion-compteur' : 'discussion-erreur discussion-compteur',
        onInput: (event) => this.props.feed.type(event.target.value),
      }),
      h('button', { type: 'submit', class: 'nyx-button', 'aria-disabled': sending ? 'true' : null }, sending ? 'Envoi…' : 'Envoyer'),
      error === null ? null : h('p', { key: `erreur-${attempt}`, id: 'discussion-erreur', class: 'nyx-field__error', role: 'alert' },
        icon('circle-alert', 'ludo-icon--sm nyx-field__icon'), h('span', null, error)),
      h('p', { key: 'compteur', id: 'discussion-compteur', class: 'nyx-field__counter' }, counter(draft)));
  }

  reportModal() {
    const { target, reason, error, attempt, busy } = this.state;
    return h(Modal, {
      id: 'signaler', title: 'Signaler ce message', open: target !== null, onClose: this.close,
      actions: [
        h('button', { type: 'button', class: 'nyx-button', onClick: this.close }, 'Annuler'),
        h('button', { type: 'button', class: 'nyx-button nyx-button--primary', 'aria-disabled': busy ? 'true' : null, onClick: () => this.report() }, busy ? 'Envoi…' : 'Signaler'),
      ],
    }, target === null ? null : h('div', { key: target.id, class: 'ludo-chat__report' },
      h('blockquote', { class: 'ludo-chat__quote' }, h('strong', null, target.author.nickname), ' : ', target.body),
      choiceList({ name: 'motif', legend: 'Motif', items: REASONS, value: reason, onChange: (value) => this.setState({ reason: value, error: null }) }),
      error === null ? null : h('p', { key: `erreur-${attempt}`, class: 'nyx-field__error', role: 'alert' },
        icon('circle-alert', 'ludo-icon--sm nyx-field__icon'), h('span', null, error)),
      h('p', { key: 'suite', class: 'ludo-muted' }, 'L\'équipe de modération l\'examinera. Son auteur ne saura pas qui l\'a signalé.')));
  }

  render() {
    const chat = this.chat();
    const unread = unreadLabel(chat, this.props.feed.userId);
    return h('div', { class: 'ludo-chat' },
      h(Disclosure, {
        id: 'discussion', title: 'Discussion', open: chat.open, onToggle: this.toggle,
        extra: unread === null ? null : h('span', { key: 'non-lus', class: 'nyx-badge' }, unread),
      }, this.history(chat), this.form(chat)),
      this.reportModal());
  }
}
