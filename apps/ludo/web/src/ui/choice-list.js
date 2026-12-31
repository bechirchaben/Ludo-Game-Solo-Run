import { h } from '../nyx.js';
import { icon } from './icon.js';

/**
 * Groupe de boutons radio natifs (G3, en liste ou `segmented`) : un seul arrêt de tabulation, les flèches
 * changent le choix. Partagé par le choix d'une capacité et celui d'une carte.
 *
 * @param {{ key?: string, variant?: 'list' | 'segmented', name: string, legend: string, items: { value: string, label: string, help?: string }[], value: string | null, onChange: (value: string) => void, setFirst?: (element: Element | null) => void }} group
 *   setFirst : reçoit le bouton choisi, sinon le premier (celui qui prend le focus à l'ouverture)
 */
export function choiceList({ key, variant = 'list', name, legend, items, value, onChange, setFirst = null }) {
  const first = items.some((item) => item.value === value) ? value : items[0].value;
  return h('fieldset', { key, class: `nyx-choice nyx-choice--${variant}` },
    h('legend', { class: 'nyx-choice__legend' }, legend),
    h('div', { class: 'nyx-choice__options' }, items.map((item) => h('label', { key: item.value, class: 'nyx-choice__option' },
      h('input', { class: 'nyx-choice__input', type: 'radio', name, value: item.value, checked: item.value === value, onChange: () => onChange(item.value), ref: item.value === first ? setFirst : null }),
      icon('check', 'nyx-choice__check'),
      h('span', { class: 'nyx-choice__label' }, item.label, item.help ? h('span', { class: 'nyx-choice__help' }, item.help) : null)))));
}
