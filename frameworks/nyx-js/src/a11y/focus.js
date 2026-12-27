/**
 * Focus après un changement de page (nyx-js.md § 8.2) : sur le premier h1 du conteneur,
 * sinon sur le conteneur. L'élément reçoit tabindex="-1" : focalisable par script, sans
 * entrer dans l'ordre de tabulation. Avec le nouveau titre du document, c'est ce qui
 * signale à un lecteur d'écran que la page a changé.
 */
function firstHeading(node) {
  for (const child of node.childNodes) {
    if (child.nodeType !== 1) continue;
    if (child.localName === 'h1') return child;
    const found = firstHeading(child);
    if (found !== null) return found;
  }
  return null;
}

export function focusHeading(container) {
  const target = firstHeading(container) ?? container;
  if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
  target.focus();
  return target;
}
