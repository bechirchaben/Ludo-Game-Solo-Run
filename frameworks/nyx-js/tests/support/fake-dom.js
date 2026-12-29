/**
 * Faux DOM minimal pour les tests Node (node --test n'a pas de navigateur).
 *
 * Il ne sert qu'aux tests : il reproduit les opérations dont le DOM virtuel a besoin
 * et consigne chaque mutation, comme le ferait un MutationObserver. Les écritures
 * interdites au framework (innerHTML, outerHTML, insertAdjacentHTML, style.cssText,
 * attribut style) lèvent une erreur : un test qui les déclencherait échouerait.
 */

export const SVG_NS = 'http://www.w3.org/2000/svg';
const HTML_NS = 'http://www.w3.org/1999/xhtml';

class FakeNode {
  constructor(ownerDocument) {
    this.ownerDocument = ownerDocument;
    this.parentNode = null;
    this.childNodes = [];
  }

  get firstChild() {
    return this.childNodes[0] ?? null;
  }

  get nextSibling() {
    if (this.parentNode === null) return null;
    const siblings = this.parentNode.childNodes;
    return siblings[siblings.indexOf(this) + 1] ?? null;
  }

  appendChild(child) {
    return this.insertBefore(child, null);
  }

  insertBefore(child, reference) {
    if (reference !== null && reference.parentNode !== this) {
      throw new Error('insertBefore : le nœud de référence n\'est pas un enfant');
    }
    if (child.parentNode !== null) child.parentNode.detach(child);
    const index = reference === null ? this.childNodes.length : this.childNodes.indexOf(reference);
    this.childNodes.splice(index, 0, child);
    child.parentNode = this;
    this.ownerDocument.record({ type: 'childList', target: this, added: [child], removed: [] });
    return child;
  }

  removeChild(child) {
    if (child.parentNode !== this) throw new Error('removeChild : ce n\'est pas un enfant');
    this.detach(child);
    return child;
  }

  replaceChild(newChild, oldChild) {
    if (oldChild.parentNode !== this) throw new Error('replaceChild : ce n\'est pas un enfant');
    if (newChild.parentNode !== null) newChild.parentNode.detach(newChild);
    const index = this.childNodes.indexOf(oldChild);
    this.childNodes[index] = newChild;
    newChild.parentNode = this;
    oldChild.parentNode = null;
    this.ownerDocument.record({ type: 'childList', target: this, added: [newChild], removed: [oldChild] });
    return oldChild;
  }

  detach(child) {
    this.childNodes.splice(this.childNodes.indexOf(child), 1);
    child.parentNode = null;
    this.ownerDocument.record({ type: 'childList', target: this, added: [], removed: [child] });
  }
}

class FakeText extends FakeNode {
  constructor(ownerDocument, data) {
    super(ownerDocument);
    this.nodeType = 3;
    this.nodeName = '#text';
    this.currentData = String(data);
  }

  get data() {
    return this.currentData;
  }

  set data(value) {
    this.currentData = String(value);
    this.ownerDocument.record({ type: 'characterData', target: this });
  }

  get nodeValue() {
    return this.data;
  }

  set nodeValue(value) {
    this.data = value;
  }

  get textContent() {
    return this.data;
  }

  set textContent(value) {
    this.data = value;
  }
}

class FakeStyle {
  constructor(element) {
    this.element = element;
    this.values = new Map();
  }

  setProperty(name, value) {
    this.values.set(name, String(value));
    this.element.ownerDocument.record({ type: 'attributes', target: this.element, name: 'style' });
  }

  removeProperty(name) {
    const previous = this.values.get(name) ?? '';
    if (this.values.delete(name)) {
      this.element.ownerDocument.record({ type: 'attributes', target: this.element, name: 'style' });
    }
    return previous;
  }

  getPropertyValue(name) {
    return this.values.get(name) ?? '';
  }

  set cssText(_value) {
    throw new Error('style.cssText est interdit : la CSP bloque les styles en ligne écrits en texte');
  }
}

class FakeElement extends FakeNode {
  constructor(ownerDocument, namespaceURI, tagName) {
    super(ownerDocument);
    this.nodeType = 1;
    this.namespaceURI = namespaceURI;
    this.localName = tagName;
    this.tagName = namespaceURI === HTML_NS ? tagName.toUpperCase() : tagName;
    this.nodeName = this.tagName;
    this.attributes = new Map();
    this.style = new FakeStyle(this);
    this.listeners = new Map();
    this.value = '';
    this.checked = false;
    this.selected = false;
    this.disabled = false;
    this.open = false;
  }

  setAttribute(name, value) {
    if (name === 'style') throw new Error('attribut style interdit : bloqué par la CSP (style-src \'self\')');
    this.attributes.set(name, String(value));
    this.ownerDocument.record({ type: 'attributes', target: this, name });
  }

  removeAttribute(name) {
    if (this.attributes.delete(name)) this.ownerDocument.record({ type: 'attributes', target: this, name });
  }

  getAttribute(name) {
    return this.attributes.has(name) ? this.attributes.get(name) : null;
  }

  hasAttribute(name) {
    return this.attributes.has(name);
  }

  addEventListener(type, listener) {
    if (!this.listeners.has(type)) this.listeners.set(type, new Set());
    const set = this.listeners.get(type);
    if (!set.has(listener)) this.ownerDocument.listenerCalls.push({ call: 'add', target: this, type });
    set.add(listener);
  }

  removeEventListener(type, listener) {
    if (this.listeners.get(type)?.delete(listener)) {
      this.ownerDocument.listenerCalls.push({ call: 'remove', target: this, type });
    }
  }

  /** Aide de test : déclenche un événement sur cet élément, avec ses détails (touche, etc.). */
  fire(type, details = {}) {
    const event = {
      type, target: this, currentTarget: this, defaultPrevented: false, ...details,
      preventDefault() {
        this.defaultPrevented = true;
      },
    };
    for (const listener of this.listeners.get(type) ?? []) listener.call(this, event);
    return event;
  }

  get textContent() {
    return this.childNodes.map((child) => child.textContent).join('');
  }

  set innerHTML(_value) {
    throw new Error('innerHTML est interdit au framework');
  }

  set outerHTML(_value) {
    throw new Error('outerHTML est interdit au framework');
  }

  insertAdjacentHTML() {
    throw new Error('insertAdjacentHTML est interdit au framework');
  }

  focus() {
    this.ownerDocument.activeElement = this;
  }

  /** <dialog> : comme le navigateur, ouvrir deux fois est une erreur, et fermer émet « close ». */
  showModal() {
    if (this.open) throw new Error('showModal : la fenêtre est déjà ouverte');
    this.open = true;
  }

  close() {
    if (!this.open) return;
    this.open = false;
    this.fire('close');
  }
}

export class FakeDocument {
  constructor() {
    this.mutations = [];
    this.listenerCalls = [];
    this.observed = null;
    this.activeElement = null;
    this.title = '';
    this.documentListeners = new Map();
  }

  addEventListener(type, listener) {
    if (!this.documentListeners.has(type)) this.documentListeners.set(type, new Set());
    this.documentListeners.get(type).add(listener);
  }

  removeEventListener(type, listener) {
    this.documentListeners.get(type)?.delete(listener);
  }

  /** Aide de test : déclenche un événement du document (visibilitychange). */
  fire(type) {
    for (const listener of [...(this.documentListeners.get(type) ?? [])]) listener({ type, target: this });
  }

  /** Aide de test : un clic sur `target`, remonté jusqu'au document. */
  click(target, modifiers = {}) {
    const event = {
      type: 'click', target, button: 0, ctrlKey: false, metaKey: false, shiftKey: false, altKey: false,
      defaultPrevented: false,
      ...modifiers,
      preventDefault() {
        this.defaultPrevented = true;
      },
    };
    for (const listener of this.documentListeners.get('click') ?? []) listener(event);
    return event;
  }

  /** Comme un MutationObserver (subtree) : seules les mutations sous ce nœud sont consignées. */
  observe(node) {
    this.observed = node;
  }

  createElement(tagName) {
    return new FakeElement(this, HTML_NS, tagName.toLowerCase());
  }

  createElementNS(namespaceURI, tagName) {
    return new FakeElement(this, namespaceURI, tagName);
  }

  createTextNode(data) {
    return new FakeText(this, data);
  }

  record(mutation) {
    if (this.observed !== null && !this.contains(this.observed, mutation.target)) return;
    this.mutations.push(mutation);
  }

  contains(ancestor, node) {
    for (let current = node; current !== null; current = current.parentNode) {
      if (current === ancestor) return true;
    }
    return false;
  }

  /** Vide les journaux : seules les mutations suivantes seront observées. */
  takeRecords() {
    const records = this.mutations;
    this.mutations = [];
    this.listenerCalls = [];
    return records;
  }
}

/** Décrit un sous-arbre réel en texte court, pour comparer facilement : <ul class="x">[<li>a</li>]</ul>. */
export function serialize(node) {
  if (node.nodeType === 3) return node.data;
  const attributes = [...node.attributes].map(([name, value]) => ` ${name}="${value}"`).join('');
  const styles = [...node.style.values].map(([name, value]) => `${name}:${value}`).join(';');
  const style = styles === '' ? '' : ` {${styles}}`;
  return `<${node.localName}${attributes}${style}>${node.childNodes.map(serialize).join('')}</${node.localName}>`;
}
