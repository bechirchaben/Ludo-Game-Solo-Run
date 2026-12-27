/**
 * Faut-il intercepter ce clic ? Renvoie l'adresse interne à afficher, ou null pour laisser
 * le navigateur faire (nyx-js.md § 9). Restent au navigateur :
 * - une touche de modification (Ctrl, Cmd, Maj, Alt) ou un autre bouton que le principal ;
 * - target autre que _self, download, rel="external", une autre origine (mailto: compris) ;
 * - une ancre de la page courante (#contenu) : les liens d'évitement doivent fonctionner.
 */
export function linkTarget(event, location) {
  if (event.defaultPrevented || event.button !== 0) return null;
  if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return null;

  let anchor = event.target;
  while (anchor && !(anchor.nodeType === 1 && anchor.localName === 'a')) anchor = anchor.parentNode;
  if (!anchor || !anchor.hasAttribute('href')) return null;

  const target = anchor.getAttribute('target');
  if (target !== null && target !== '' && target !== '_self') return null;
  if (anchor.hasAttribute('download')) return null;
  if ((anchor.getAttribute('rel') ?? '').split(/\s+/).includes('external')) return null;

  let url;
  try {
    url = new URL(anchor.getAttribute('href'), location.href);
  } catch {
    return null;
  }
  if (url.origin !== location.origin) return null;
  if (url.hash !== '' && url.pathname === location.pathname && url.search === location.search) return null;
  return url.pathname + url.search + url.hash;
}
