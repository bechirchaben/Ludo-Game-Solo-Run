/**
 * Point d'accès unique à nyx-js pour l'application.
 *
 * Chemin relatif : le navigateur le résout en /frameworks/nyx-js/src/index.js (servi par
 * nginx, sans bundler), et Node le trouve dans le dépôt pour les tests.
 */
export * from '../../../../frameworks/nyx-js/src/index.js';
