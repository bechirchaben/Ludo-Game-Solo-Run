#!/usr/bin/env node
// Génère les maquettes basse fidélité (ticket S0-19) en SVG dans docs/maquettes/basse-fidelite/.
// Usage : node scripts/maquettes-basse-fidelite.mjs
// Les maquettes sont en niveaux de gris : la couleur arrive avec la haute fidélité (S1-15).
// Annotations : pastille numérotée = ordre de tabulation ; code bleu (G1, L7…) = composant de
// docs/maquettes/composants.md ; pointillés = état conditionnel ou contenu masqué.
import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const outDir = join(root, 'docs', 'maquettes', 'basse-fidelite');

const C = {
  ink: '#1F2328', line: '#6B7280', fill: '#F3F4F6', fill2: '#E5E7EB', white: '#FFFFFF',
  primary: '#374151', note: '#4B5563', danger: '#9F1239', annot: '#B3125E', tag: '#1D4ED8',
};
const FONT = "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif";
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

function wrap(str, width, size) {
  const max = Math.max(4, Math.floor(width / (size * 0.54)));
  const lines = [];
  let line = '';
  for (const word of String(str).split(' ')) {
    const next = line ? `${line} ${word}` : word;
    if (next.length > max && line) { lines.push(line); line = word; } else { line = next; }
  }
  if (line) lines.push(line);
  return lines;
}

// Numérotation des cases du circuit sur la grille 15 × 15 (règles § 2.1).
const TRACK = [];
for (let c = 1; c <= 5; c++) TRACK.push([6, c]);
for (let r = 5; r >= 0; r--) TRACK.push([r, 6]);
TRACK.push([0, 7], [0, 8]);
for (let r = 1; r <= 5; r++) TRACK.push([r, 8]);
for (let c = 9; c <= 14; c++) TRACK.push([6, c]);
TRACK.push([7, 14]);
for (let c = 14; c >= 9; c--) TRACK.push([8, c]);
for (let r = 9; r <= 14; r++) TRACK.push([r, 8]);
TRACK.push([14, 7]);
for (let r = 14; r >= 9; r--) TRACK.push([r, 6]);
for (let c = 5; c >= 0; c--) TRACK.push([8, c]);
TRACK.push([7, 0], [6, 0]);
if (TRACK.length !== 52) throw new Error(`Circuit : ${TRACK.length} cases au lieu de 52`);
const SAFE = new Set([0, 8, 13, 21, 26, 34, 39, 47]);

class Sheet {
  constructor(w, h) { this.w = w; this.h = h; this.parts = []; this.over = []; }
  add(s) { this.parts.push(s); }

  rect(x, y, w, h, o = {}) {
    const { fill = C.white, stroke = C.line, sw = 1.5, r = 6, dash = false } = o;
    this.add(`<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="${r}" fill="${fill}" stroke="${stroke}" stroke-width="${sw}"${dash ? ' stroke-dasharray="6 4"' : ''}/>`);
  }
  line(x1, y1, x2, y2, o = {}) {
    const { stroke = C.ink, sw = 1.5, dash = false, arrow = false } = o;
    this.add(`<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="${stroke}" stroke-width="${sw}"${dash ? ' stroke-dasharray="4 3"' : ''}${arrow ? ' marker-end="url(#fleche)"' : ''}/>`);
  }
  text(x, y, str, o = {}) {
    const { size = 13, weight = 400, anchor = 'start', fill = C.ink, italic = false, underline = false } = o;
    this.add(`<text x="${x}" y="${y}" font-size="${size}" font-weight="${weight}" text-anchor="${anchor}" fill="${fill}"${italic ? ' font-style="italic"' : ''}${underline ? ' text-decoration="underline"' : ''}>${esc(str)}</text>`);
  }
  para(x, y, w, str, o = {}) {
    const size = o.size ?? 13;
    const lh = o.lh ?? Math.round(size * 1.45);
    const lines = wrap(str, w, size);
    lines.forEach((l, i) => this.text(x, y + i * lh, l, o));
    return y + lines.length * lh;
  }
  note(x, y, w, str) { return this.para(x, y, w, str, { size: 12, fill: C.note, italic: true }); }
  h1(x, y, str, size = 26) { this.text(x, y, str, { size, weight: 700 }); }
  h2(x, y, str) { this.text(x, y, str, { size: 18, weight: 700 }); }

  // Annotations dessinées au-dessus de tout le reste.
  tab(x, y, n) {
    const r = n >= 10 ? 11 : 10;
    this.over.push(`<circle cx="${x}" cy="${y}" r="${r}" fill="${C.annot}"/><text x="${x}" y="${y + 4}" font-size="11" font-weight="700" text-anchor="middle" fill="${C.white}">${esc(n)}</text>`);
  }
  tag(x, y, code) {
    const w = code.length * 7 + 8;
    this.over.push(`<rect x="${x - w}" y="${y - 11}" width="${w}" height="15" rx="3" fill="${C.white}" stroke="${C.tag}" stroke-width="1"/><text x="${x - 4}" y="${y}" font-size="11" font-weight="700" text-anchor="end" fill="${C.tag}">${esc(code)}</text>`);
  }

  block(x, y, w, h, title, o = {}) {
    this.rect(x, y, w, h, { fill: o.fill ?? C.white, dash: o.dash, stroke: o.stroke ?? C.line });
    if (title) this.text(x + 16, y + 28, title, { size: o.titleSize ?? 16, weight: 700 });
    if (o.tag) this.tag(x + w - 6, y + 18, o.tag);
  }
  btn(x, y, w, h, label, o = {}) {
    const { kind = 'secondary', tab, tag, dash = false, current = false, disabled = false, size = 14 } = o;
    let fill = C.white; let stroke = C.ink; let color = C.ink;
    if (kind === 'primary') { fill = C.primary; stroke = C.primary; color = C.white; }
    if (kind === 'ghost') { fill = C.white; stroke = C.fill2; }
    if (kind === 'danger') { stroke = C.danger; color = C.danger; }
    if (disabled) { fill = C.fill2; stroke = C.line; color = C.note; }
    if (kind === 'link') {
      this.text(x + 4, y + h / 2 + 5, label, { size, underline: true });
    } else {
      this.rect(x, y, w, h, { fill, stroke, dash, sw: 1.5 });
      this.text(x + w / 2, y + h / 2 + 5, label, { size, anchor: 'middle', fill: color, weight: kind === 'primary' ? 600 : 500 });
    }
    if (current) this.line(x + 14, y + h - 5, x + w - 14, y + h - 5, { sw: 3 });
    if (tab != null) this.tab(x, y, tab);
    if (tag) this.tag(x + w, y - 3, tag);
  }
  field(x, y, w, label, o = {}) {
    const { tab, tag, value = '', dash = false, inputW = w, counter = null, select = false, placeholder = false } = o;
    this.text(x, y + 14, label, { size: 13, weight: 600 });
    this.rect(x, y + 22, inputW, 44, { dash });
    if (value) this.text(x + 12, y + 49, value, { fill: placeholder ? C.note : C.ink });
    if (select) this.text(x + inputW - 14, y + 49, '▾', { anchor: 'end' });
    if (counter) this.text(x + inputW, y + 14, counter, { anchor: 'end', size: 12, fill: C.note });
    if (tab != null) this.tab(x, y + 22, tab);
    if (tag) this.tag(x + inputW - 4, y + 60, tag);
  }
  banner(x, y, w, h, str, o = {}) {
    this.rect(x, y, w, h, { fill: C.fill, dash: o.dash ?? true });
    this.add(`<rect x="${x}" y="${y}" width="6" height="${h}" fill="${C.ink}"/>`);
    this.para(x + 20, y + h / 2 + 5 - (wrap(str, w - 36, 13).length - 1) * 9, w - 36, str, { size: 13, weight: 600 });
    this.tag(x + w - 4, y + 14, o.tag ?? 'G7');
  }
  toast(x, y, w, h, str, o = {}) {
    this.rect(x, y, w, h, { dash: true, stroke: C.ink });
    this.para(x + 16, y + h / 2 + 5, w - 70, str, { size: 13 });
    this.text(x + w - 18, y + h / 2 + 5, '✕', { anchor: 'middle' });
    this.tag(x + w - 4, y - 2, o.tag ?? 'G6');
  }
  badge(x, y, str, o = {}) {
    const w = Math.round(str.length * 6.6 + 16);
    this.rect(x, y, w, 22, { fill: o.fill ?? C.fill2, stroke: C.line, r: 11, sw: 1, dash: o.dash });
    this.text(x + w / 2, y + 15, str, { size: 12, anchor: 'middle', weight: 600 });
    return w;
  }
  badges(x, y, list) {
    let cx = x;
    for (const b of list) cx += this.badge(cx, y, b) + 6;
    return cx;
  }
  avatar(cx, cy, r, initial = '') {
    this.add(`<circle cx="${cx}" cy="${cy}" r="${r}" fill="${C.fill2}" stroke="${C.line}" stroke-width="1.5"/>`);
    if (initial) this.text(cx, cy + r * 0.35, initial, { size: Math.round(r * 0.95), anchor: 'middle', weight: 700, fill: C.note });
  }
  // Marqueur de siège : forme + lettre (charte § 3.4). R cercle, V triangle, J carré, B losange.
  seat(cx, cy, k, size = 20) {
    const h = size / 2;
    let shape;
    if (k === 'R') shape = `<circle cx="${cx}" cy="${cy}" r="${h}"/>`;
    if (k === 'V') shape = `<polygon points="${cx},${cy - h} ${cx + h},${cy + h * 0.8} ${cx - h},${cy + h * 0.8}"/>`;
    if (k === 'J') shape = `<rect x="${cx - h * 0.9}" y="${cy - h * 0.9}" width="${h * 1.8}" height="${h * 1.8}"/>`;
    if (k === 'B') shape = `<polygon points="${cx},${cy - h} ${cx + h},${cy} ${cx},${cy + h} ${cx - h},${cy}"/>`;
    this.add(`<g fill="${C.white}" stroke="${C.ink}" stroke-width="1.5">${shape}</g>`);
    const dy = k === 'V' ? size * 0.3 : size * 0.2;
    this.text(cx, cy + dy, k, { size: Math.max(8, Math.round(size * 0.48)), anchor: 'middle', weight: 700 });
  }
  image(x, y, w, h, caption) {
    this.rect(x, y, w, h, { fill: C.fill, r: 4 });
    this.line(x, y, x + w, y + h, { stroke: C.fill2 });
    this.line(x + w, y, x, y + h, { stroke: C.fill2 });
    this.text(x + w / 2, y + h / 2 + 5, caption, { anchor: 'middle', italic: true, fill: C.note, size: 12 });
  }
  countdown(cx, cy, r, label, frac = 0.77) {
    const circ = (2 * Math.PI * r).toFixed(1);
    this.add(`<circle cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="${C.fill2}" stroke-width="6"/>`);
    this.add(`<circle cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="${C.ink}" stroke-width="6" stroke-dasharray="${(frac * circ).toFixed(1)} ${circ}" transform="rotate(-90 ${cx} ${cy})"/>`);
    this.text(cx, cy + 5, label, { anchor: 'middle', weight: 700, size: 14 });
    this.tag(cx + r + 10, cy + r + 16, 'G12');
  }
  die(x, y, s, label, o = {}) {
    this.rect(x, y, s, s, { r: 8, stroke: C.ink, dash: o.dash });
    this.text(x + s / 2, y + s / 2 + 7, label, { anchor: 'middle', weight: 700, size: 20 });
  }
  segmented(x, y, w, h, options, selected, o = {}) {
    const ow = w / options.length;
    options.forEach((opt, i) => {
      const on = i === selected;
      this.rect(x + i * ow, y, ow, h, { fill: on ? C.fill2 : C.white, stroke: C.ink, r: 0 });
      this.text(x + i * ow + ow / 2, y + h / 2 + 5, `${on ? '✓ ' : ''}${opt}`, { anchor: 'middle', weight: on ? 700 : 500 });
    });
    if (o.tab != null) this.tab(x, y, o.tab);
    if (o.tag) this.tag(x + w, y - 3, o.tag);
  }
  // Carte de la main (L7) : tuile interactive (G4).
  card(x, y, w, h, c) {
    this.rect(x, y, w, h, { fill: c.disabled ? C.fill : C.white, stroke: c.disabled ? C.line : C.ink, dash: c.disabled });
    this.text(x + 12, y + 22, c.name, { weight: 700, size: 14, fill: c.disabled ? C.note : C.ink });
    this.text(x + 12, y + 40, c.meta, { size: 12, fill: C.note });
    this.para(x + 12, y + 58, w - 24, c.effect, { size: 12, italic: c.disabled, fill: c.disabled ? C.note : C.ink, lh: 16 });
    if (c.badge) this.badge(x + w - c.badge.length * 6.6 - 24, y + 8, c.badge);
    if (c.tab != null) this.tab(x, y, c.tab);
    if (c.tag) this.tag(x + w - 4, y + h - 6, c.tag);
  }
  slider(x, y, w, frac, o = {}) {
    this.text(x, y, o.label ?? 'Position', { weight: 600 });
    this.line(x, y + 22, x + w, y + 22, { stroke: C.line, sw: 4 });
    this.line(x, y + 22, x + w * frac, y + 22, { stroke: C.ink, sw: 4 });
    this.add(`<circle cx="${x + w * frac}" cy="${y + 22}" r="9" fill="${C.white}" stroke="${C.ink}" stroke-width="2"/>`);
    if (o.tab != null) this.tab(x, y + 22, o.tab);
  }
  // Tableau (G13) : colonnes [largeur], cellules texte ; « {R} Nom » dessine un marqueur de siège,
  // « @Nom » un avatar. sort = { indexColonne: numéroTab } pour les en-têtes triables.
  table(x, y, cols, header, rows, o = {}) {
    const w = cols.reduce((a, b) => a + b, 0);
    if (o.caption) this.text(x, y - 8, o.caption, { weight: 700 });
    this.rect(x, y, w, 44, { fill: C.fill2, r: 0 });
    let cx = x;
    header.forEach((hd, i) => {
      if (o.sort && o.sort[i] != null) {
        this.rect(cx + 6, y + 6, cols[i] - 12, 32, { fill: C.white, stroke: C.ink, sw: 1 });
        this.tab(cx + 6, y + 6, o.sort[i]);
      }
      this.text(cx + 14, y + 27, hd, { weight: 700, size: 13 });
      cx += cols[i];
    });
    rows.forEach((row, ri) => {
      const ry = y + 44 + ri * 44;
      const mine = o.current === ri;
      this.rect(x, ry, w, 44, { fill: mine ? C.fill : C.white, r: 0, stroke: C.line, sw: mine ? 2.5 : 1 });
      let rx = x;
      row.forEach((cell, ci) => {
        let tx = rx + 14;
        let str = cell;
        const m = /^\{([RVJB])\} ?(.*)$/.exec(str);
        if (m) { this.seat(tx + 9, ry + 22, m[1], 18); tx += 26; str = m[2]; }
        if (str.startsWith('@')) { str = str.slice(1); this.avatar(tx + 11, ry + 22, 11, str[0]); tx += 30; }
        if (str.startsWith('#')) { this.badge(tx, ry + 11, str.slice(1)); } else {
          this.text(tx, ry + 27, str, { weight: ci === 0 || mine ? 700 : 400 });
        }
        rx += cols[ci];
      });
    });
    return y + 44 * (rows.length + 1);
  }
  // Plateau (L1) : grille 15 × 15, bases, circuit, chemins de finition, zone de victoire.
  board(x, y, cs, o = {}) {
    const { numbers = false, pieces = [], focus = null, legal = [], traps = [], arrow = null, last = null } = o;
    const P = (r, c) => [x + c * cs, y + r * cs];
    const cellOf = (i) => (Array.isArray(i) ? i : TRACK[i]);
    this.rect(x, y, 15 * cs, 15 * cs, { fill: C.white, r: 0, stroke: C.ink, sw: 2 });
    for (const [k, r, c, pawns] of [['R', 0, 0, 3], ['V', 0, 9, 2], ['B', 9, 0, 2], ['J', 9, 9, 3]]) {
      const [bx, by] = P(r, c);
      this.rect(bx, by, 6 * cs, 6 * cs, { fill: C.fill, r: 0 });
      [[1.5, 1.5], [1.5, 4.5], [4.5, 1.5], [4.5, 4.5]].forEach(([sr, sc], i) => {
        this.add(`<circle cx="${bx + sc * cs}" cy="${by + sr * cs}" r="${cs * 0.62}" fill="${C.white}" stroke="${C.line}" stroke-width="1"/>`);
        if (i < pawns) this.seat(bx + sc * cs, by + sr * cs, k, cs * 0.72);
      });
      this.text(bx + 3 * cs, by + 3 * cs + 5, `Base ${k}`, { anchor: 'middle', size: Math.max(9, cs * 0.4), fill: C.note, weight: 700 });
    }
    const [gx, gy] = P(6, 6);
    this.rect(gx, gy, 3 * cs, 3 * cs, { fill: C.fill2, r: 0 });
    this.text(gx + 1.5 * cs, gy + 1.5 * cs + 5, 'FIN', { anchor: 'middle', weight: 700, size: Math.max(10, cs * 0.45) });
    for (let i = 1; i <= 5; i++) {
      for (const [r, c] of [[7, i], [i, 7], [7, 14 - i], [14 - i, 7]]) {
        const [hx, hy] = P(r, c);
        this.rect(hx, hy, cs, cs, { fill: C.fill2, r: 0, sw: 1 });
      }
    }
    TRACK.forEach(([r, c], i) => {
      const [tx, ty] = P(r, c);
      this.rect(tx, ty, cs, cs, { fill: SAFE.has(i) ? C.fill2 : C.white, r: 0, sw: 1 });
      if (SAFE.has(i)) this.text(tx + cs / 2, ty + cs * 0.68, '★', { anchor: 'middle', size: cs * 0.5, fill: C.note });
      else if (numbers) this.text(tx + 2, ty + 9, String(i).padStart(2, '0'), { size: 8, fill: C.note });
    });
    for (const t of traps) {
      const [tx, ty] = P(...cellOf(t));
      this.text(tx + cs / 2, ty + cs * 0.72, '⚠', { anchor: 'middle', size: cs * 0.55 });
    }
    for (const l of legal) {
      const [lx, ly] = P(...cellOf(l));
      this.rect(lx + 2, ly + 2, cs - 4, cs - 4, { fill: 'none', stroke: C.ink, sw: 3, r: 2 });
    }
    if (last != null) {
      const [lx, ly] = P(...cellOf(last));
      this.rect(lx + 1, ly + 1, cs - 2, cs - 2, { fill: 'none', stroke: C.ink, sw: 2, r: 2, dash: true });
    }
    for (const p of pieces) {
      const [px, py] = P(...cellOf(p.cell));
      this.seat(px + cs / 2, py + cs / 2, p.k, cs * 0.72);
    }
    if (arrow) {
      const [ax, ay] = P(...cellOf(arrow[0]));
      const [bx2, by2] = P(...cellOf(arrow[1]));
      this.line(ax + cs / 2, ay + cs / 2 - cs * 0.55, bx2 + cs / 2, by2 + cs / 2 - cs * 0.55, { sw: 2, arrow: true });
    }
    if (focus != null) {
      const [fx, fy] = P(...cellOf(focus));
      this.over.push(`<rect x="${fx - 3}" y="${fy - 3}" width="${cs + 6}" height="${cs + 6}" rx="4" fill="none" stroke="${C.annot}" stroke-width="2.5" stroke-dasharray="4 2"/>`);
    }
    if (o.tab != null) this.tab(x, y, o.tab);
    if (o.tag) this.tag(x + 15 * cs, y - 3, o.tag);
  }

  svg(title, desc) {
    const W = this.w + 40;
    const H = this.h + 48 + 64;
    const ly = 48 + this.h + 30;
    const legend = [
      `<circle cx="30" cy="${ly - 4}" r="9" fill="${C.annot}"/><text x="30" y="${ly}" font-size="11" font-weight="700" text-anchor="middle" fill="${C.white}">1</text>`,
      `<text x="46" y="${ly}" font-size="12" fill="${C.note}">ordre de tabulation</text>`,
      `<rect x="190" y="${ly - 14}" width="30" height="15" rx="3" fill="${C.white}" stroke="${C.tag}"/><text x="216" y="${ly - 3}" font-size="11" font-weight="700" text-anchor="end" fill="${C.tag}">G1</text>`,
      `<text x="228" y="${ly}" font-size="12" fill="${C.note}">composant (composants.md)</text>`,
      `<rect x="20" y="${ly + 12}" width="30" height="14" fill="none" stroke="${C.line}" stroke-dasharray="6 4"/>`,
      `<text x="58" y="${ly + 24}" font-size="12" fill="${C.note}">état conditionnel ou masqué</text>`,
    ].join('');
    return [
      `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" role="img" aria-labelledby="titre desc" font-family="${FONT}">`,
      `<title id="titre">${esc(title)}</title>`,
      `<desc id="desc">${esc(desc)}</desc>`,
      `<defs><marker id="fleche" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" fill="${C.ink}"/></marker></defs>`,
      `<rect width="${W}" height="${H}" fill="${C.white}"/>`,
      `<text x="20" y="30" font-size="16" font-weight="700" fill="${C.ink}">${esc(title)}</text>`,
      `<g transform="translate(20 48)">`,
      `<rect x="0" y="0" width="${this.w}" height="${this.h}" fill="${C.white}" stroke="${C.ink}" stroke-width="2"/>`,
      ...this.parts,
      ...this.over,
      `</g>`,
      legend,
      `</svg>`,
      '',
    ].join('\n');
  }
}

// ---------------------------------------------------------------- Gabarits communs

function shellDesktop(s, { current = null, nav = true } = {}) {
  s.rect(0, 0, s.w, 64, { fill: C.fill, r: 0 });
  s.btn(16, 12, 170, 40, 'Aller au contenu', { dash: true, tab: 1, tag: 'G1' });
  s.text(204, 39, '◆ Ludo: Realm of Shadows', { size: 18, weight: 700 });
  if (!nav) return 2;
  let t = 2;
  ['Salon', 'Profil', 'Classement'].forEach((label, i) => {
    s.btn(560 + i * 110, 12, 100, 40, label, { kind: 'ghost', tab: t++, current: label === current });
  });
  s.avatar(1060, 32, 16, 'S');
  s.text(1082, 37, 'Sami', { weight: 600 });
  s.btn(1124, 12, 140, 40, 'Se déconnecter', { tab: t++ });
  return t;
}

function shellMobile(s, { current = null, nav = true } = {}) {
  s.rect(0, 0, s.w, nav ? 104 : 56, { fill: C.fill, r: 0 });
  s.btn(16, 8, 150, 40, 'Aller au contenu', { dash: true, tab: 1, tag: 'G1' });
  s.text(180, 35, '◆ Ludo', { size: 18, weight: 700 });
  if (!nav) return 2;
  let t = 2;
  s.btn(304, 6, 44, 44, '↪', { tab: t++, size: 18 });
  ['Salon', 'Profil', 'Classement'].forEach((label, i) => {
    s.btn(8 + i * 116, 56, 112, 44, label, { kind: 'ghost', tab: t++, current: label === current });
  });
  return t;
}

// Ligne de la liste des joueurs (L5) : marqueur, avatar, nom, pastilles.
function seatRow(s, x, y, w, h, p, o = {}) {
  s.rect(x, y, w, h, { fill: p.turn ? C.fill2 : C.white, stroke: p.turn ? C.ink : C.line, sw: p.turn ? 2 : 1, dash: p.empty });
  if (p.turn) s.add(`<rect x="${x}" y="${y}" width="6" height="${h}" fill="${C.ink}"/>`);
  if (p.empty) { s.text(x + 16, y + h / 2 + 5, p.name, { italic: true, fill: C.note }); return; }
  const cy = o.compact ? y + h / 2 : y + 20;
  s.seat(x + 22, cy, p.k, 20);
  s.avatar(x + 50, cy, 11, p.name[0]);
  s.text(x + 68, cy + 5, p.name, { weight: 700 });
  if (o.compact) s.badges(x + w - (o.badgeW ?? 170), y + (h - 22) / 2, p.badges);
  else s.badges(x + 16, y + 34, p.badges);
  if (o.tags) { s.tag(x + 34, y + 4, 'L4'); s.tag(x + 64, y + h - 2, 'G9'); s.tag(x + w - 4, y + 12, 'G8'); }
}

const GAME_SEATS = [
  { k: 'R', name: 'Yanis', badges: ['4 cartes'] },
  { k: 'V', name: 'Sami (vous)', badges: ['4 cartes', 'À son tour'], turn: true },
  { k: 'J', name: 'Lina', badges: ['2 cartes', 'Maudit'] },
  { k: 'B', name: 'Nora', badges: ['3 cartes', 'Absent (1)'] },
];
const GAME_PIECES = [
  { cell: 18, k: 'V' }, { cell: 40, k: 'V' }, { cell: 23, k: 'R' }, { cell: 30, k: 'J' },
  { cell: 34, k: 'J' }, { cell: 44, k: 'B' }, { cell: 2, k: 'B' },
];
const HAND = [
  { name: 'Poussée de Force', meta: '☀ Jour · Sabotage', effect: 'Un personnage adverse recule de 2 cases.' },
  { name: 'Dé Pipé', meta: '☀ Jour · Commandement', effect: 'Vous choisissez la valeur du lancer.', badge: 'Nouvelle' },
  { name: 'Fosse Piégée', meta: '☀ Jour · Piège', effect: 'Le personnage piégé passe son tour.' },
  { name: 'Frappe', meta: '☀ Jour · Combat', effect: 'Non jouable : aucune cible possible.', disabled: true },
];
const LOG = [
  'Tour de table 7 : à Yanis (R) de jouer.',
  'Yanis (R) joue Lancer Maudit sur Lina (J).',
  'Yanis (R) lance 4.',
  'Le Cheval rouge (R) va de la case 19 à la case 23.',
  'À Sami (V) de jouer.',
  'Sami (V) pioche une carte.',
];

// ---------------------------------------------------------------- Écrans

const screens = [];
const screen = (id, slug, name, device, h, draw, desc) => screens.push({ id, slug, name, device, h, draw, desc });

// E1 — Connexion
screen('E1', 'connexion', 'Connexion', 'ordinateur', 720, (s) => {
  shellDesktop(s, { nav: false });
  s.block(160, 120, 460, 500, null, { fill: C.fill });
  s.text(184, 164, 'Ludo: Realm of Shadows', { size: 24, weight: 700 });
  s.para(184, 196, 410, 'Un Ludo tactique pour 3 ou 4 joueurs : quatre personnages à capacités, des cartes, et une nuit qui change tout.', { size: 15 });
  s.image(184, 270, 412, 320, 'Illustration décorative (alt vide)');
  s.block(680, 120, 440, 500, null);
  s.h1(708, 168, 'Connexion');
  s.banner(708, 188, 384, 48, 'Identifiants incorrects.');
  s.field(708, 252, 384, 'Adresse e-mail', { tab: 2, tag: 'G2', value: 'sami@exemple.test' });
  s.field(708, 336, 384, 'Mot de passe', { tab: 3, value: '••••••••••••' });
  s.btn(708, 424, 384, 48, 'Se connecter', { kind: 'primary', tab: 4, tag: 'G1' });
  s.text(708, 508, 'Pas encore de compte ?');
  s.btn(708, 518, 200, 40, 'Créer un compte', { kind: 'link', tab: 5 });
  s.note(160, 652, 640, '/inscription : même gabarit. Champs Pseudonyme (3 à 20 caractères), Adresse e-mail, Mot de passe (12 caractères au moins) ; bouton « Créer mon compte » ; lien « J\'ai déjà un compte ».');
  s.toast(880, 640, 384, 56, 'Session expirée : reconnectez-vous.');
}, 'Formulaire de connexion à droite, présentation du jeu à gauche. Ordre : lien d\'évitement, e-mail, mot de passe, Se connecter, Créer un compte.');

screen('E1', 'connexion', 'Connexion', 'mobile', 800, (s) => {
  shellMobile(s, { nav: false });
  s.h1(16, 100, 'Connexion', 24);
  s.banner(16, 116, 328, 48, 'Identifiants incorrects.');
  s.field(16, 180, 328, 'Adresse e-mail', { tab: 2, tag: 'G2', value: 'sami@exemple.test' });
  s.field(16, 264, 328, 'Mot de passe', { tab: 3, value: '••••••••••••' });
  s.btn(16, 348, 328, 48, 'Se connecter', { kind: 'primary', tab: 4, tag: 'G1' });
  s.text(16, 428, 'Pas encore de compte ?');
  s.btn(16, 438, 180, 44, 'Créer un compte', { kind: 'link', tab: 5 });
  s.block(16, 508, 328, 196, null, { fill: C.fill });
  s.text(32, 540, 'Ludo: Realm of Shadows', { size: 18, weight: 700 });
  s.para(32, 568, 296, 'Un Ludo tactique pour 3 ou 4 joueurs : quatre personnages à capacités, des cartes, et une nuit qui change tout.', { size: 14 });
  s.note(32, 668, 296, 'L\'illustration est masquée sur mobile.');
  s.toast(16, 728, 328, 52, 'Session expirée : reconnectez-vous.');
}, 'Formulaire en premier, présentation du jeu en dessous.');

// E2 — Salon
function gameTile(s, x, y, w, h, g, o = {}) {
  s.rect(x, y, w, h, { stroke: C.ink });
  s.avatar(x + 32, y + 34, 16, g.host[0]);
  s.text(x + 58, y + 30, `Partie de ${g.host}`, { weight: 700, size: 15 });
  s.text(x + 58, y + 50, g.sub, { size: 12, fill: C.note });
  s.badge(x + 16, y + h - 46, g.count);
  s.btn(x + w - 140, y + h - 56, 124, 40, 'Rejoindre', { tab: g.tab });
  if (o.tags) { s.tag(x + w - 4, y + 14, 'G4'); s.tag(x + 52, y + 12, 'G9'); s.tag(x + 140, y + h - 46, 'G8'); }
}
const GAMES = [
  { host: 'Lina', sub: 'Créée il y a 2 min', count: '2 sur 4 joueurs' },
  { host: 'Yanis', sub: 'Créée il y a 5 min', count: '3 sur 4 joueurs' },
  { host: 'Nora', sub: 'Créée il y a 6 min', count: '1 sur 4 joueurs' },
  { host: 'Malo', sub: 'Créée il y a 9 min', count: '2 sur 4 joueurs' },
];
const ONLINE = [['Lina', 'Dans le salon'], ['Yanis', 'En attente'], ['Nora', 'En partie'], ['Malo', 'Dans le salon'], ['Inès', 'En partie']];

// Invitation à une revanche (G11, contrat : GET /api/me/invitations, PATCH /api/invitations/{id}).
function invitation(s, x, y, w, tab, compact = false) {
  s.block(x, y, w, compact ? 132 : 84, null, { dash: true, tag: 'G11' });
  s.text(x + 16, y + 24, 'Invitations (1)', { weight: 700 });
  s.avatar(x + 30, y + (compact ? 54 : 56), 13, 'Y');
  s.text(x + 52, y + (compact ? 59 : 61), 'Yanis vous invite à une revanche.', { size: 13 });
  const by = compact ? y + 78 : y + 36;
  const bx = compact ? x + 16 : x + w - 236;
  s.btn(bx, by, 110, 40, 'Accepter', { tab, size: 13 });
  s.btn(bx + 120, by, 100, 40, 'Refuser', { tab: tab + 1, size: 13 });
}

screen('E2', 'salon', 'Salon', 'ordinateur', 960, (s) => {
  shellDesktop(s, { current: 'Salon' });
  s.h1(80, 112, 'Salon');
  s.banner(80, 124, 1120, 40, 'Connexion perdue, nouvelle tentative…');
  s.block(80, 180, 360, 200, 'Créer une partie');
  s.text(96, 236, 'Visibilité', { weight: 600 });
  s.segmented(96, 246, 328, 44, ['Publique', 'Privée'], 0, { tab: 6, tag: 'G3' });
  s.btn(96, 310, 328, 48, 'Créer la partie', { kind: 'primary', tab: 7, tag: 'G1' });
  s.block(80, 396, 360, 154, 'Rejoindre par code');
  s.field(96, 432, 328, 'Code de la partie (6 caractères)', { inputW: 216, tab: 8, tag: 'G2', value: 'K7M2QX' });
  s.btn(320, 454, 104, 44, 'Rejoindre', { tab: 9 });
  s.note(96, 524, 328, 'Si erreur : « Aucune partie ne correspond à ce code. »');
  invitation(s, 470, 180, 730, 10);
  s.h2(470, 306, 'Parties ouvertes');
  s.badge(632, 290, '4');
  s.field(990, 270, 210, 'Trier par', { tab: 12, value: 'Places libres', select: true });
  GAMES.forEach((g, i) => gameTile(s, 470 + (i % 2) * 375, 352 + Math.floor(i / 2) * 156, 355, 140, { ...g, tab: 13 + i }, { tags: i === 0 }));
  s.block(470, 664, 730, 48, null, { dash: true });
  s.note(486, 692, 700, 'État vide : « Aucune partie ouverte. » + bouton « Créer une partie » (G11).');
  s.block(80, 736, 1120, 120, 'Joueurs en ligne', { tag: 'G11' });
  s.badge(240, 749, '5');
  ONLINE.forEach(([n, st], i) => {
    const x = 96 + i * 220;
    s.avatar(x + 16, 812, 14, n[0]);
    s.text(x + 38, 817, n, { weight: 600 });
    s.badge(x + 84, 801, st);
  });
  s.toast(816, 880, 384, 52, 'Partie privée créée : code K7M2QX copié.');
}, 'Colonne gauche : créer une partie, rejoindre par code. Colonne droite : invitations à une revanche, tri et tuiles des parties ouvertes. En bas : joueurs en ligne.');

screen('E2', 'salon', 'Salon', 'mobile', 1530, (s) => {
  shellMobile(s, { current: 'Salon' });
  s.h1(16, 144, 'Salon', 24);
  s.banner(16, 160, 328, 44, 'Connexion perdue, nouvelle tentative…');
  s.block(16, 220, 328, 190, 'Créer une partie');
  s.text(32, 270, 'Visibilité', { weight: 600 });
  s.segmented(32, 280, 296, 44, ['Publique', 'Privée'], 0, { tab: 6, tag: 'G3' });
  s.btn(32, 340, 296, 48, 'Créer la partie', { kind: 'primary', tab: 7, tag: 'G1' });
  s.block(16, 426, 328, 150, 'Rejoindre par code');
  s.field(32, 460, 296, 'Code (6 caractères)', { inputW: 184, tab: 8, tag: 'G2', value: 'K7M2QX' });
  s.btn(224, 482, 104, 44, 'Rejoindre', { tab: 9 });
  invitation(s, 16, 592, 328, 10, true);
  s.h2(16, 760, 'Parties ouvertes');
  s.badge(170, 744, '4');
  s.field(16, 774, 328, 'Trier par', { tab: 12, value: 'Places libres', select: true });
  GAMES.slice(0, 3).forEach((g, i) => gameTile(s, 16, 856 + i * 152, 328, 140, { ...g, tab: 13 + i }, { tags: i === 0 }));
  s.note(16, 1324, 328, '… les autres parties suivent (la page défile).');
  s.block(16, 1344, 328, 168, 'Joueurs en ligne', { tag: 'G11' });
  ONLINE.slice(0, 3).forEach(([n, st], i) => {
    const y = 1380 + i * 42;
    s.avatar(44, y + 18, 14, n[0]);
    s.text(68, y + 23, n, { weight: 600 });
    s.badge(196, y + 7, st);
  });
}, 'Même ordre qu\'à l\'ordinateur : créer, rejoindre, invitations, parties ouvertes, joueurs en ligne.');


// E3 — Salle d'attente
const ROOM = [
  { k: 'R', name: 'Lina', badges: ['Hôte', '✓ Prêt'] },
  { k: 'V', name: 'Sami (vous)', badges: ['Pas prêt'] },
  { k: 'J', name: 'Yanis', badges: ['✓ Prêt'] },
  { empty: true, name: 'Place libre : en attente d\'un joueur' },
];
function chatMessages(s, x, y, w, step, startTab) {
  const msgs = [
    { k: 'R', name: 'Lina', time: '14:02', text: 'Salut ! On attend Nora ?' },
    { k: 'J', name: 'Yanis', time: '14:03', text: 'Je suis prêt.' },
    { k: 'V', name: 'Sami (vous)', time: '14:03', text: 'J\'arrive dans une minute.', mine: true },
  ];
  let t = startTab;
  msgs.forEach((m, i) => {
    const my = y + i * step;
    s.seat(x + 12, my + 12, m.k, 18);
    s.text(x + 30, my + 17, m.name, { weight: 700 });
    s.text(x + 30 + m.name.length * 7.8 + 8, my + 17, m.time, { size: 12, fill: C.note });
    s.para(x + 30, my + 38, w - 90, m.text, { size: 13 });
    if (!m.mine) s.btn(x + w - 48, my, 44, 44, '⚑', { tab: t++, size: 16 });
  });
  return t;
}

screen('E3', 'salle-attente', 'Salle d\'attente', 'ordinateur', 820, (s) => {
  shellDesktop(s);
  s.h1(80, 112, 'Partie privée de Lina');
  s.text(80, 150, 'Code :', { size: 15 });
  s.text(132, 150, 'K7M2QX', { size: 18, weight: 700 });
  s.btn(230, 124, 160, 40, 'Copier le code', { tab: 6, tag: 'G1' });
  s.banner(420, 124, 780, 40, 'Connexion perdue, nouvelle tentative…');
  s.block(80, 180, 620, 320, 'Joueurs (3 sur 4)', { tag: 'L5' });
  ROOM.forEach((p, i) => seatRow(s, 96, 224 + i * 66, 588, 58, p, { compact: true, badgeW: 200, tags: i === 0 }));
  s.btn(80, 520, 200, 48, 'Je suis prêt', { tab: 7 });
  s.btn(296, 520, 220, 48, 'Lancer la partie', { kind: 'primary', disabled: true, tab: 8 });
  s.btn(532, 520, 168, 48, 'Quitter la salle', { tab: 9 });
  s.note(296, 590, 404, 'Réservé à l\'hôte. Il faut au moins 3 joueurs prêts (2 pour l\'instant).');
  s.block(80, 630, 460, 160, null, { dash: true, tag: 'G5' });
  s.text(104, 664, 'Quitter la salle ?', { size: 17, weight: 700 });
  s.para(104, 690, 400, 'Votre place sera libérée pour un autre joueur.', { size: 13 });
  s.btn(104, 724, 140, 44, 'Rester', {});
  s.btn(256, 724, 140, 44, 'Quitter', { kind: 'danger' });
  s.note(410, 740, 120, 'Focus initial : « Rester ».');
  s.block(740, 180, 460, 610, 'Discussion', { tag: 'L13' });
  const t = chatMessages(s, 756, 222, 428, 84, 10);
  s.rect(756, 474, 428, 44, { fill: C.fill, dash: true });
  s.text(772, 501, 'Message masqué par la modération', { italic: true, fill: C.note });
  s.field(756, 680, 428, 'Votre message', { inputW: 336, tab: t, counter: '0 / 280', tag: 'G2' });
  s.btn(1100, 702, 84, 44, 'Envoyer', { tab: t + 1 });
  s.toast(740, 600, 460, 52, 'Message signalé. Merci.');
}, 'Liste des joueurs et boutons Prêt / Lancer / Quitter à gauche, discussion à droite.');

screen('E3', 'salle-attente', 'Salle d\'attente', 'mobile', 1260, (s) => {
  shellMobile(s);
  s.h1(16, 144, 'Partie privée de Lina', 22);
  s.text(16, 182, 'Code :', { size: 15 });
  s.text(66, 182, 'K7M2QX', { size: 18, weight: 700 });
  s.btn(200, 156, 144, 44, 'Copier le code', { tab: 6, tag: 'G1' });
  s.banner(16, 212, 328, 44, 'Connexion perdue, nouvelle tentative…');
  s.block(16, 268, 328, 296, 'Joueurs (3 sur 4)', { tag: 'L5' });
  ROOM.forEach((p, i) => seatRow(s, 28, 306 + i * 62, 304, 54, p, { compact: true, badgeW: 124, tags: i === 0 }));
  s.btn(16, 580, 328, 48, 'Je suis prêt', { tab: 7 });
  s.btn(16, 640, 328, 48, 'Lancer la partie', { kind: 'primary', disabled: true, tab: 8 });
  s.note(16, 708, 328, 'Réservé à l\'hôte. Il faut au moins 3 joueurs prêts (2 pour l\'instant).');
  s.btn(16, 748, 328, 44, 'Quitter la salle', { tab: 9 });
  s.block(16, 808, 328, 420, 'Discussion', { tag: 'L13' });
  const t = chatMessages(s, 28, 850, 304, 84, 10);
  s.field(28, 1110, 304, 'Votre message', { inputW: 212, tab: t, counter: '0 / 280' });
  s.btn(248, 1132, 84, 44, 'Envoyer', { tab: t + 1 });
}, 'Même ordre qu\'à l\'ordinateur : code, joueurs, boutons, discussion.');

// E4 — Partie
screen('E4', 'partie', 'Partie (phase Action)', 'ordinateur', 960, (s) => {
  s.rect(0, 0, s.w, 64, { fill: C.fill, r: 0 });
  s.btn(16, 12, 230, 40, 'Aller aux actions du tour', { dash: true, tab: 1, tag: 'G1' });
  s.text(264, 39, '◆ Ludo', { size: 18, weight: 700 });
  s.text(348, 38, 'Partie de Lina', { size: 15, fill: C.note });
  s.btn(1000, 12, 110, 40, 'Règles', { tab: 2 });
  s.btn(1124, 12, 140, 40, 'Abandonner', { kind: 'danger', tab: 3 });
  // Colonne gauche : joueurs et journal
  s.block(24, 88, 280, 340, 'Joueurs', { tag: 'L5' });
  GAME_SEATS.forEach((p, i) => seatRow(s, 32, 128 + i * 72, 264, 64, p, { tags: i === 0 }));
  s.block(24, 444, 280, 496, null, { tag: 'G14 · L11' });
  s.btn(32, 456, 200, 40, 'Journal ▾', { kind: 'ghost', tab: 4 });
  let ly = 520;
  LOG.forEach((l) => { ly = s.para(44, ly, 240, l, { size: 13 }) + 10; });
  // Centre : bandeau, plateau
  s.block(328, 88, 520, 44, null, { tag: 'L12' });
  s.text(344, 116, '☀ Jour — tour de table 7 sur 40', { weight: 700 });
  s.banner(328, 140, 520, 40, 'Connexion perdue, nouvelle tentative…');
  s.board(348, 196, 32, { numbers: true, pieces: GAME_PIECES, focus: 18, traps: [20], tab: 5, tag: 'L1 · L2 · L3' });
  s.note(328, 700, 520, 'Plateau : un seul arrêt de tabulation. Flèches : case jouable suivante ; Entrée : choisir le personnage puis la case ; Échap : annuler. Anneau pointillé = focus clavier (case 18, Chevalier vert).');
  s.note(328, 756, 520, '★ case sécurisée · ⚠ piège posé (Case à Pics de Nora, B) · R V J B = forme et lettre du siège.');
  // Colonne droite : actions, dé, main, coups, discussion
  s.block(872, 88, 384, 232, null, { tag: 'L8' });
  s.para(888, 118, 270, 'À vous, Sami (V). Phase Action : jouez au plus une carte et une capacité, puis lancez le dé.', { size: 14, weight: 600 });
  s.countdown(1212, 146, 28, '23 s');
  s.btn(888, 206, 170, 44, 'Jouer une carte', { tab: 6 });
  s.btn(1070, 206, 170, 44, 'Capacité…', { tab: 7 });
  s.btn(888, 262, 352, 44, 'Lancer le dé', { kind: 'primary', tab: 8, tag: 'G1' });
  s.block(872, 336, 384, 70, null, { tag: 'L6' });
  s.die(888, 347, 48, '?', { dash: true });
  s.text(952, 377, 'Dé : pas encore lancé');
  s.block(872, 422, 384, 300, 'Votre main (4 cartes)', { tag: 'L7' });
  HAND.forEach((c, i) => s.card(888 + (i % 2) * 182, 462 + Math.floor(i / 2) * 126, 170, 114, { ...c, tab: 9 + i, tag: i === 0 ? 'G4' : null }));
  s.block(872, 738, 384, 130, null, { dash: true, tag: 'L10' });
  s.text(888, 764, 'Phase Déplacement, après un 5 :', { weight: 700 });
  s.btn(888, 774, 352, 38, 'Chevalier : case 18 → 23, capture du Cheval rouge (R)', { size: 12, tab: 13 });
  s.btn(888, 818, 352, 38, 'Mage : case 40 → 45', { size: 12 });
  s.btn(872, 884, 384, 48, 'Discussion ▸', { kind: 'ghost', tab: 14, tag: 'G14 · L13' });
  s.badge(1150, 897, '2 non lus');
}, 'Trois colonnes : joueurs et journal ; bandeau jour/nuit et plateau ; actions, dé, main, coups possibles et discussion repliée. Ordre de tabulation numéroté de 1 à 14.');

screen('E4', 'partie', 'Partie (phase Action)', 'mobile', 1530, (s) => {
  s.rect(0, 0, s.w, 56, { fill: C.fill, r: 0 });
  s.btn(16, 8, 150, 40, 'Aller aux actions', { dash: true, tab: 1, tag: 'G1' });
  s.text(180, 35, '◆ Ludo', { size: 18, weight: 700 });
  s.btn(256, 6, 44, 44, '?', { tab: 2, size: 18 });
  s.btn(308, 6, 44, 44, '⚑', { kind: 'danger', tab: 3, size: 16 });
  s.rect(0, 56, 360, 48, { fill: C.white, r: 0 });
  ['Partie', 'Discussion', 'Journal'].forEach((l, i) => {
    s.text(60 + i * 120, 86, l, { anchor: 'middle', weight: i === 0 ? 700 : 500 });
    if (i === 0) s.line(12, 100, 108, 100, { sw: 4 });
  });
  s.badge(222, 70, '2');
  s.tab(4, 60, 4);
  s.tag(356, 70, 'G10');
  s.block(16, 116, 328, 40, null, { tag: 'L12' });
  s.text(30, 141, '☀ Jour — tour de table 7 sur 40', { weight: 700 });
  s.block(16, 164, 328, 140, null, { tag: 'L5' });
  GAME_SEATS.forEach((p, i) => {
    const y = 170 + i * 32;
    if (p.turn) s.rect(20, y, 320, 30, { fill: C.fill2, r: 3, stroke: C.ink });
    s.seat(36, y + 15, p.k, 18);
    s.text(54, y + 20, p.name, { weight: 700, size: 13 });
    s.badges(180, y + 4, p.badges.slice(-1));
  });
  s.board(0, 316, 24, { pieces: GAME_PIECES, focus: 18, traps: [20], tab: 5, tag: 'L1' });
  s.block(16, 692, 328, 184, null, { tag: 'L8' });
  s.para(32, 718, 230, 'À vous. Phase Action : au plus une carte et une capacité, puis lancez le dé.', { size: 13, weight: 600 });
  s.countdown(302, 734, 24, '23 s');
  s.btn(32, 774, 140, 44, 'Jouer une carte', { tab: 6, size: 13 });
  s.btn(188, 774, 140, 44, 'Capacité…', { tab: 7 });
  s.btn(32, 826, 296, 44, 'Lancer le dé', { kind: 'primary', tab: 8 });
  s.block(16, 892, 328, 64, null, { tag: 'L6' });
  s.die(32, 900, 48, '?', { dash: true });
  s.text(96, 930, 'Dé : pas encore lancé');
  s.block(16, 972, 328, 400, 'Votre main (4 cartes)', { tag: 'L7' });
  HAND.forEach((c, i) => s.card(32, 1016 + i * 88, 296, 80, { ...c, tab: 9 + i, tag: i === 0 ? 'G4' : null }));
  s.block(16, 1388, 328, 124, null, { dash: true, tag: 'L10' });
  s.text(32, 1414, 'Coups possibles (phase Déplacement)', { weight: 700, size: 13 });
  s.btn(32, 1424, 296, 36, 'Chevalier : case 18 → 23, capture', { size: 12, tab: 13 });
  s.btn(32, 1466, 296, 36, 'Mage : case 40 → 45', { size: 12 });
}, 'Onglets Partie / Discussion / Journal. Onglet Partie : bandeau, joueurs, plateau (cases de 1.5rem), actions, dé, main, coups possibles.');

// E5 — Fin de partie
const FINAL = [
  ['1', '{J} @Lina', '4 sur 4', '#♛ Vainqueur'],
  ['2', '{V} @Sami (vous)', '2 sur 4', '180'],
  ['3', '{R} @Yanis', '1 sur 4', '131'],
  ['4', '{B} @Nora', '0 sur 4', '#A abandonné'],
];
screen('E5', 'fin-de-partie', 'Fin de partie', 'ordinateur', 700, (s) => {
  shellDesktop(s);
  s.h1(80, 112, 'Partie terminée');
  s.banner(80, 130, 1120, 52, '♛ Lina (J) gagne la partie : ses 4 personnages sont arrivés.', { dash: false });
  s.table(80, 232, [90, 290, 200, 180], ['Rang', 'Joueur', 'Personnages arrivés', 'Progression'], FINAL, { caption: 'Classement final', current: 1 });
  s.tag(840, 222, 'L15 · G13');
  s.tag(370, 318, 'L4 · G9');
  s.tag(840, 300, 'G8');
  s.block(870, 206, 330, 250, 'Et maintenant ?');
  s.btn(886, 250, 298, 48, 'Revanche', { kind: 'primary', tab: 6, tag: 'G1' });
  s.btn(886, 310, 298, 48, 'Revoir la partie', { tab: 7 });
  s.btn(886, 370, 298, 48, 'Retour au salon', { tab: 8 });
  s.note(80, 490, 760, 'Le classement suit les règles § 9.3 : pas d\'égalité. Un joueur parti est classé dernier avec « A abandonné » ou « Exclu ». La ligne « (vous) » est en gras et encadrée (aria-current).');
  s.block(870, 470, 330, 120, null, { dash: true });
  s.para(886, 496, 298, 'Si un autre joueur a déjà proposé la revanche, « Revanche » est remplacé par :', { size: 12, italic: true, fill: C.note });
  s.btn(886, 534, 180, 40, 'Accepter (Yanis)', { size: 13 });
  s.btn(1076, 534, 108, 40, 'Refuser', { size: 13 });
  s.toast(816, 620, 384, 52, 'Yanis propose une revanche.');
}, 'Bandeau du vainqueur, tableau du classement final, puis trois actions : Revanche, Revoir la partie, Retour au salon.');

screen('E5', 'fin-de-partie', 'Fin de partie', 'mobile', 950, (s) => {
  shellMobile(s);
  s.h1(16, 144, 'Partie terminée', 22);
  s.banner(16, 160, 328, 64, '♛ Lina (J) gagne la partie : ses 4 personnages sont arrivés.', { dash: false });
  s.table(16, 264, [56, 170, 102], ['Rang', 'Joueur', 'Arrivés'], FINAL.map((r) => r.slice(0, 3)), { caption: 'Classement final', current: 1 });
  s.tag(344, 254, 'L15');
  s.note(16, 504, 328, 'La colonne « Progression » est à droite : le tableau seul défile horizontalement (zone nommée, atteignable au clavier).');
  s.btn(16, 560, 328, 48, 'Revanche', { kind: 'primary', tab: 6, tag: 'G1' });
  s.btn(16, 620, 328, 48, 'Revoir la partie', { tab: 7 });
  s.btn(16, 680, 328, 48, 'Retour au salon', { tab: 8 });
  s.block(16, 744, 328, 112, null, { dash: true });
  s.para(32, 768, 296, 'Revanche déjà proposée par un autre joueur : « Revanche » est remplacé par', { size: 12, italic: true, fill: C.note });
  s.btn(32, 802, 170, 40, 'Accepter (Yanis)', { size: 13 });
  s.btn(212, 802, 116, 40, 'Refuser', { size: 13 });
  s.toast(16, 872, 328, 52, 'Yanis propose une revanche.');
}, 'Bandeau, classement (tableau défilant), puis les trois actions en pleine largeur.');

// E6 — Profil (avec historique, statistiques et données personnelles)
const AVATARS = ['Renard', 'Hibou', 'Loup', 'Chat', 'Corbeau', 'Cerf'];
const HISTORY = [
  ['V', 'Partie de Lina · 12/12/2026', '2e sur 4 · 23 tours de table'],
  ['R', 'Partie de Yanis · 10/12/2026', '1er sur 3 · 19 tours de table'],
  ['B', 'Partie de Sami · 08/12/2026', '3e sur 4 · 31 tours de table'],
  ['J', 'Partie de Nora · 05/12/2026', '2e sur 3 · 27 tours de table'],
  ['V', 'Partie de Malo · 01/12/2026', '4e sur 4 · 40 tours de table'],
];
function historyRow(s, x, y, w, h, row, tab, tags) {
  s.rect(x, y, w, h, { stroke: C.line, sw: 1 });
  s.seat(x + 22, y + 24, row[0], 20);
  s.text(x + 42, y + 26, row[1], { weight: 700 });
  s.text(x + 42, y + 46, row[2], { size: 12, fill: C.note });
  s.btn(x + w - 112, y + (h - 40) / 2, 100, 40, 'Revoir', { tab });
  if (tags) { s.tag(x + 30, y + 8, 'L4'); s.tag(x + w - 4, y - 2, 'G11'); }
}
function avatarChoice(s, x, y, cw, ch, gap, tab) {
  s.text(x, y, 'Avatar', { weight: 600 });
  AVATARS.forEach((a, i) => {
    const ax = x + (i % 3) * (cw + gap);
    const ay = y + 12 + Math.floor(i / 3) * (ch + 8);
    s.rect(ax, ay, cw, ch, { fill: i === 0 ? C.fill2 : C.white, stroke: i === 0 ? C.ink : C.line, sw: i === 0 ? 2 : 1 });
    s.avatar(ax + 20, ay + ch / 2, 12, a[0]);
    s.text(ax + 38, ay + ch / 2 + 5, `${i === 0 ? '✓ ' : ''}${a}`, { size: 12, weight: i === 0 ? 700 : 400 });
  });
  s.tab(x, y + 12, tab);
  s.tag(x + 3 * cw + 2 * gap, y + 8, 'G3');
}

screen('E6', 'profil', 'Profil, historique et données', 'ordinateur', 1000, (s) => {
  shellDesktop(s, { current: 'Profil' });
  s.h1(80, 112, 'Profil de Sami');
  s.block(80, 136, 360, 470, 'Identité', { tag: 'G4' });
  s.avatar(124, 208, 24, 'S');
  s.tag(164, 244, 'G9');
  s.text(166, 204, 'Sami', { size: 18, weight: 700 });
  s.text(166, 226, 'Membre depuis décembre 2026', { size: 12, fill: C.note });
  s.field(96, 250, 328, 'Pseudonyme', { value: 'Sami', tab: 6, tag: 'G2' });
  s.note(96, 334, 328, '3 à 20 caractères : lettres, chiffres, - et _');
  avatarChoice(s, 96, 368, 100, 56, 14, 7);
  s.btn(96, 540, 160, 44, 'Enregistrer', { kind: 'primary', tab: 8 });
  s.block(80, 622, 360, 130, 'Mes données');
  s.para(96, 668, 328, 'Exporter mes données ou supprimer mon compte.', { size: 13 });
  s.btn(96, 690, 328, 44, 'Gérer mes données personnelles', { tab: 9 });
  s.rect(470, 136, 730, 48, { fill: C.white, r: 0 });
  s.text(540, 166, 'Historique', { anchor: 'middle', weight: 700 });
  s.line(478, 180, 602, 180, { sw: 4 });
  s.text(680, 166, 'Statistiques', { anchor: 'middle' });
  s.tab(470, 136, 10);
  s.tag(1200, 150, 'G10');
  s.block(470, 184, 730, 400, null);
  HISTORY.forEach((r, i) => historyRow(s, 486, 200 + i * 74, 698, 64, r, 11 + i, i === 0));
  s.block(470, 604, 730, 150, 'Onglet « Statistiques » (masqué ici)', { dash: true, titleSize: 14 });
  [['Parties jouées', '23'], ['Victoires', '7'], ['Taux de victoire', '30 %']].forEach(([l, v], i) => {
    s.rect(486 + i * 236, 648, 220, 88, { fill: C.fill });
    s.text(502 + i * 236, 676, l, { size: 13, fill: C.note });
    s.text(502 + i * 236, 714, v, { size: 28, weight: 700 });
  });
  s.tag(1184, 644, 'G4');
  s.block(80, 776, 1120, 204, 'Page « Mes données personnelles » (/donnees-personnelles)', { dash: true, titleSize: 14 });
  s.para(96, 830, 520, 'Export : un fichier JSON avec toutes vos données, rien sur les autres joueurs. Suppression : définitive ; vos parties restent dans l\'historique des autres, sous un nom anonyme.', { size: 13 });
  s.btn(96, 900, 250, 44, 'Exporter mes données (JSON)', {});
  s.btn(362, 900, 230, 44, 'Supprimer mon compte', { kind: 'danger' });
  s.block(660, 800, 520, 160, null, { tag: 'G5' });
  s.text(684, 834, 'Supprimer définitivement votre compte ?', { size: 16, weight: 700 });
  s.para(684, 860, 470, 'Cette action est irréversible.', { size: 13 });
  s.btn(684, 896, 140, 44, 'Annuler', {});
  s.btn(836, 896, 140, 44, 'Supprimer', { kind: 'danger' });
  s.note(990, 912, 180, 'Focus initial : « Annuler ».');
}, 'Identité et lien vers les données personnelles à gauche, onglets Historique / Statistiques à droite. En bas, aperçu de la page des données personnelles et de sa confirmation.');

screen('E6', 'profil', 'Profil, historique et données', 'mobile', 1400, (s) => {
  shellMobile(s, { current: 'Profil' });
  s.h1(16, 144, 'Profil de Sami', 22);
  s.block(16, 164, 328, 460, 'Identité', { tag: 'G4' });
  s.avatar(60, 226, 26, 'S');
  s.text(98, 222, 'Sami', { size: 18, weight: 700 });
  s.text(98, 242, 'Membre depuis décembre 2026', { size: 12, fill: C.note });
  s.field(32, 270, 296, 'Pseudonyme', { value: 'Sami', tab: 6, tag: 'G2' });
  s.note(32, 354, 296, '3 à 20 caractères : lettres, chiffres, - et _');
  avatarChoice(s, 32, 388, 92, 56, 10, 7);
  s.btn(32, 560, 296, 44, 'Enregistrer', { kind: 'primary', tab: 8 });
  s.block(16, 640, 328, 130, 'Mes données');
  s.para(32, 684, 296, 'Exporter mes données ou supprimer mon compte.', { size: 13 });
  s.btn(32, 708, 296, 44, 'Gérer mes données personnelles', { tab: 9, size: 13 });
  s.rect(16, 790, 328, 48, { fill: C.white, r: 0 });
  s.text(98, 820, 'Historique', { anchor: 'middle', weight: 700 });
  s.line(28, 834, 168, 834, { sw: 4 });
  s.text(262, 820, 'Statistiques', { anchor: 'middle' });
  s.tab(16, 790, 10);
  s.tag(344, 804, 'G10');
  s.block(16, 838, 328, 330, null);
  HISTORY.slice(0, 3).forEach((r, i) => {
    const y = 852 + i * 102;
    s.rect(28, y, 304, 94, { stroke: C.line, sw: 1 });
    s.seat(48, y + 22, r[0], 20);
    s.text(66, y + 26, r[1].split(' · ')[0], { weight: 700 });
    s.text(66, y + 46, `${r[1].split(' · ')[1]} · ${r[2].split(' · ')[0]}`, { size: 12, fill: C.note });
    s.btn(220, y + 50, 100, 40, 'Revoir', { tab: 11 + i });
  });
  s.block(16, 1188, 328, 180, 'Onglet « Statistiques » (masqué ici)', { dash: true, titleSize: 13 });
  [['Parties', '23'], ['Victoires', '7'], ['Taux', '30 %']].forEach(([l, v], i) => {
    s.rect(32 + i * 102, 1232, 92, 96, { fill: C.fill });
    s.text(42 + i * 102, 1258, l, { size: 12, fill: C.note });
    s.text(42 + i * 102, 1300, v, { size: 24, weight: 700 });
  });
}, 'Même ordre qu\'à l\'ordinateur : identité, mes données, onglets Historique / Statistiques.');

// E6b — Classement général
const RANKING = [
  ['1', '@Inès', '41', '22', '54 %'], ['2', '@Malo', '38', '17', '45 %'], ['3', '@Lina', '29', '12', '41 %'],
  ['4', '@Yanis', '33', '11', '33 %'], ['5', '@Nora', '25', '9', '36 %'], ['6', '@Théo', '27', '8', '30 %'],
  ['7', '@Sami (vous)', '23', '7', '30 %'], ['8', '@Aya', '19', '6', '32 %'], ['9', '@Jules', '22', '5', '23 %'],
  ['10', '@Léa', '14', '4', '29 %'],
];
screen('E6b', 'classement', 'Classement général', 'ordinateur', 800, (s) => {
  shellDesktop(s, { current: 'Classement' });
  s.h1(80, 112, 'Classement général');
  s.note(80, 140, 900, 'Classé par nombre de victoires, puis par taux de victoire. 50 joueurs par page (10 dessinés ici).');
  s.table(80, 184, [100, 420, 200, 200, 200], ['Rang', 'Joueur', 'Parties ▴▾', 'Victoires ▼', 'Taux ▴▾'], RANKING, { caption: 'Classement général, page 1 sur 3', sort: { 2: 6, 3: 7, 4: 8 }, current: 6 });
  s.tag(1200, 174, 'L15 · G13');
  s.tag(260, 240, 'G9');
  s.btn(80, 700, 140, 44, 'Précédent', { disabled: true });
  s.text(640, 727, 'Page 1 sur 3', { anchor: 'middle', weight: 600 });
  s.btn(1060, 700, 140, 44, 'Suivant', { tab: 9 });
  s.note(80, 772, 1120, '« Précédent » est désactivé sur la page 1 (bouton natif disabled, donc hors tabulation). La ligne « (vous) » est en gras et encadrée (aria-current). Les en-têtes triables sont des boutons dans les <th>, avec aria-sort.');
}, 'Tableau triable du classement général, paginé, ligne du joueur mise en évidence.');

screen('E6b', 'classement', 'Classement général', 'mobile', 860, (s) => {
  shellMobile(s, { current: 'Classement' });
  s.h1(16, 144, 'Classement général', 22);
  s.note(16, 170, 328, 'Par victoires, puis par taux de victoire.');
  s.table(16, 214, [60, 156, 112], ['Rang', 'Joueur', 'Parties ▴▾'], RANKING.slice(0, 10).map((r) => r.slice(0, 3)), { caption: 'Page 1 sur 3', sort: { 2: 6 }, current: 6 });
  s.tag(344, 204, 'L15');
  s.note(16, 718, 328, 'Victoires (7) et Taux (8) sont à droite : le tableau seul défile horizontalement.');
  s.btn(16, 760, 150, 44, 'Précédent', { disabled: true });
  s.btn(194, 760, 150, 44, 'Suivant', { tab: 9 });
}, 'Le tableau défile horizontalement ; pagination en bas.');

// E7 — Rejeu
const REPLAY_PIECES = [
  { cell: 6, k: 'R' }, { cell: 18, k: 'V' }, { cell: 30, k: 'J' }, { cell: 34, k: 'J' }, { cell: 44, k: 'B' },
];
const REPLAY_LOG = [
  'Coup 10 : Lina (J) lance 3.',
  'Coup 11 : à Yanis (R) de jouer.',
  'Coup 12 : Yanis (R) lance 4 ; le Cheval rouge (R) va de la case 02 à la case 06.',
  'Coup 13 : à Sami (V) de jouer.',
];
function replayControls(s, x, y, w, tab, short = false) {
  const end = s.para(x, y, w, 'Coup 12 sur 87 : Yanis (R) lance 4 ; le Cheval rouge (R) va de la case 02 à la case 06.', { size: 14, weight: 600 });
  y = end - 4;
  s.slider(x, y + 18, w, 12 / 87, { tab, label: 'Position dans la partie' });
  const labels = short ? ['Début', 'Préc.', 'Lire', 'Suiv.', 'Fin'] : ['Début', 'Précédent', 'Lecture', 'Suivant', 'Fin'];
  const widths = short ? [56, 56, 56, 56, 56] : [60, 84, 76, 72, 44];
  let bx = x;
  labels.forEach((l, i) => { s.btn(bx, y + 64, widths[i], 44, l, { tab: tab + 1 + i, size: 13, kind: i === 2 ? 'primary' : 'secondary' }); bx += widths[i] + 4; });
}
screen('E7', 'rejeu', 'Rejeu pas à pas', 'ordinateur', 960, (s) => {
  shellDesktop(s);
  s.h1(24, 108, 'Rejeu — Partie de Lina du 12/12/2026', 22);
  s.block(24, 124, 280, 330, 'Joueurs (à ce coup)', { tag: 'L5' });
  GAME_SEATS.map((p) => ({ ...p, turn: p.k === 'R', badges: [p.k === 'R' ? 'À son tour' : `${p.badges[0]}`] }))
    .forEach((p, i) => seatRow(s, 32, 164 + i * 70, 264, 62, p));
  s.block(328, 124, 520, 44, null, { tag: 'L12' });
  s.text(344, 152, '☀ Jour — tour de table 4 sur 40', { weight: 700 });
  s.board(348, 184, 32, { numbers: true, pieces: REPLAY_PIECES, arrow: [2, 6], last: 6, tab: 6, tag: 'L1 (--replay)' });
  s.note(328, 688, 520, 'Plateau en lecture seule : on y navigue aux flèches pour lire les cases, sans rien jouer. Le dernier coup est entouré de pointillés et fléché.');
  s.block(872, 124, 384, 250, null, { tag: 'L14' });
  replayControls(s, 888, 156, 352, 7);
  s.block(872, 390, 384, 70, null, { tag: 'L6' });
  s.die(888, 401, 48, '4');
  s.text(952, 431, 'Dé : 4 (tiré par le serveur)');
  s.block(872, 476, 384, 464, null, { tag: 'G14 · L11' });
  s.btn(880, 488, 260, 40, 'Journal ▾', { kind: 'ghost', tab: 13 });
  let ly = 552;
  REPLAY_LOG.forEach((l, i) => {
    const end = s.para(900, ly, 330, l, { size: 13, weight: i === 2 ? 700 : 400 });
    if (i === 2) { s.rect(888, ly - 18, 356, end - ly + 12, { fill: 'none', stroke: C.ink, sw: 2 }); s.text(878, ly, '▶', { size: 11 }); }
    ly = end + 12;
  });
  s.note(888, 900, 352, 'Lecture : un coup par seconde ; pause dès qu\'une autre commande est utilisée.');
}, 'Joueurs à gauche, plateau en lecture seule au centre, commandes du rejeu, dé et journal à droite.');

screen('E7', 'rejeu', 'Rejeu pas à pas', 'mobile', 1460, (s) => {
  shellMobile(s);
  s.h1(16, 140, 'Rejeu — Partie de Lina', 20);
  s.text(16, 164, '12/12/2026', { size: 13, fill: C.note });
  s.block(16, 180, 328, 40, null, { tag: 'L12' });
  s.text(30, 205, '☀ Jour — tour de table 4 sur 40', { weight: 700 });
  s.block(16, 228, 328, 140, null, { tag: 'L5' });
  GAME_SEATS.forEach((p, i) => {
    const y = 234 + i * 32;
    if (p.k === 'R') s.rect(20, y, 320, 30, { fill: C.fill2, r: 3, stroke: C.ink });
    s.seat(36, y + 15, p.k, 18);
    s.text(54, y + 20, p.name, { weight: 700, size: 13 });
    if (p.k === 'R') s.badge(230, y + 4, 'À son tour');
  });
  s.board(0, 384, 24, { pieces: REPLAY_PIECES, arrow: [2, 6], last: 6, tab: 6, tag: 'L1' });
  s.block(16, 760, 328, 220, null, { tag: 'L14' });
  replayControls(s, 32, 790, 296, 7, true);
  s.block(16, 996, 328, 64, null, { tag: 'L6' });
  s.die(32, 1004, 48, '4');
  s.text(96, 1034, 'Dé : 4');
  s.block(16, 1076, 328, 360, null, { tag: 'G14 · L11' });
  s.btn(24, 1088, 220, 40, 'Journal ▾', { kind: 'ghost', tab: 13 });
  let ly = 1152;
  REPLAY_LOG.forEach((l, i) => {
    const end = s.para(40, ly, 280, l, { size: 13, weight: i === 2 ? 700 : 400 });
    if (i === 2) s.rect(30, ly - 18, 300, end - ly + 12, { fill: 'none', stroke: C.ink, sw: 2 });
    ly = end + 12;
  });
}, 'Même ordre qu\'à l\'ordinateur : bandeau, joueurs, plateau, commandes du rejeu, dé, journal.');

// ---------------------------------------------------------------- Écriture

mkdirSync(outDir, { recursive: true });
let count = 0;
for (const sc of screens) {
  const w = sc.device === 'mobile' ? 360 : 1280;
  const s = new Sheet(w, sc.h);
  sc.draw(s);
  const title = `${sc.id} · ${sc.name} — ${sc.device} (${w} de large)`;
  const file = `${sc.id}-${sc.slug}-${sc.device}.svg`;
  writeFileSync(join(outDir, file), s.svg(title, sc.desc), 'utf8');
  count++;
}
console.log(`${count} maquettes écrites dans docs/maquettes/basse-fidelite/`);
