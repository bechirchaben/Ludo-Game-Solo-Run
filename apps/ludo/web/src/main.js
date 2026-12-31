/**
 * Amorçage de l'application (chargée par index.html, sans bundler).
 *
 * Services créés une fois, puis donnés aux pages : session (localStorage), notifications,
 * client HTTP (avec le jeton de la session), API des comptes, du salon, de la salle, de la partie, de la discussion et des résultats, dernière salle reçue.
 */
import { HttpClient, Router, configure } from './nyx.js';
import { createAccountApi } from './account/account-api.js';
import { createSession } from './account/session.js';
import { createChatApi } from './chat/chat-api.js';
import { createGameApi } from './game/game-api.js';
import { createLobbyApi } from './lobby/lobby-api.js';
import { createRoomApi } from './lobby/room-api.js';
import { createRooms } from './lobby/rooms.js';
import { createPages } from './pages/pages.js';
import { createResultsApi } from './results/results-api.js';
import { createRoutes } from './routes.js';
import { createNotices } from './ui/notices.js';

// Contrôles du mode développement (props, clés) sur la machine du développeur seulement.
configure({ dev: ['localhost', '127.0.0.1'].includes(window.location.hostname) });

/** localStorage peut être refusé (réglages de confidentialité) : la session vit alors en mémoire. */
function browserStorage() {
  try {
    return window.localStorage;
  } catch {
    return null;
  }
}

const session = createSession(browserStorage());
const notices = createNotices();
const http = new HttpClient({ getToken: () => session.token() });
const pages = createPages({
  session,
  notices,
  accounts: createAccountApi(http),
  lobby: createLobbyApi(http),
  room: createRoomApi(http),
  game: createGameApi(http),
  chat: createChatApi(http),
  results: createResultsApi(http),
  rooms: createRooms(),
});

const router = new Router({
  routes: createRoutes(session, pages),
  notFound: pages.NotFoundPage,
  appName: 'Ludo: Realm of Shadows',
});
router.start(document.getElementById('app'));
