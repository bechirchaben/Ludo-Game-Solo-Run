#!/usr/bin/env node
// Initialise le pilotage GitHub du projet à partir de scripts/backlog.json :
// labels, jalons (un par sprint), projet GitHub (Kanban / Sprints / Roadmap), tickets.
// Prérequis : gh authentifié avec les scopes repo + project.
// Usage : node scripts/setup-github.mjs [--dry-run]

import { execFileSync } from 'node:child_process';
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const OWNER = 'bechirchaben';
const REPO = 'Ludo-Game-Solo-Run';
const PROJECT_TITLE = 'Ludo Solo Run — Pilotage';
const DRY = process.argv.includes('--dry-run');

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const backlog = JSON.parse(readFileSync(join(root, 'scripts', 'backlog.json'), 'utf8'));

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

function gh(args, input) {
  if (DRY) { console.log('[dry-run] gh', args.join(' ')); return '{}'; }
  return execFileSync('gh', args, { input, encoding: 'utf8', stdio: ['pipe', 'pipe', 'pipe'] });
}

function rest(method, path, body) {
  const out = gh(['api', '-X', method, path, '--input', '-'], JSON.stringify(body ?? {}));
  return out ? JSON.parse(out) : {};
}

function gql(query, variables = {}) {
  const out = JSON.parse(gh(['api', 'graphql', '--input', '-'], JSON.stringify({ query, variables })));
  if (out.errors) throw new Error(JSON.stringify(out.errors));
  return out.data;
}

function tryStep(label, fn) {
  try { return fn(); } catch (e) {
    console.warn(`⚠ ${label} : ${String(e.stderr || e.message).slice(0, 300)}`);
    return null;
  }
}

// ---------------------------------------------------------------- Labels
const LABELS = [
  ['zone: conception', '5319e7', 'Spécifications, règles, architecture'],
  ['zone: php', '4f5d95', 'Framework nyx-php'],
  ['zone: js', 'f1e05a', 'Framework nyx-js'],
  ['zone: sass', 'c6538c', 'Framework nyx-sass'],
  ['zone: api', '0e8a16', 'API du jeu (apps/ludo/api)'],
  ['zone: web', '1d76db', 'Interface du jeu (apps/ludo/web)'],
  ['zone: db', '006b75', 'Modèle de données, SQL'],
  ['zone: nocode', 'fbca04', 'n8n, automatisations, outil interne'],
  ['zone: ia', 'b60205', "Brique d'IA, usage de l'IA"],
  ['zone: a11y', '0052cc', 'Accessibilité RGAA'],
  ['zone: qualite', 'd93f0b', 'Tests, recette, sécurité'],
  ['zone: docs', 'c5def5', 'Documentation, rendus'],
  ['zone: pilotage', 'bfdadc', 'Sprints, revues, livraison'],
  ['zone: docker', '0db7ed', 'Environnement Docker'],
  ['type: feature', 'a2eeef', 'Fonctionnalité'],
  ['type: docs', '0075ca', 'Documentation'],
  ['type: test', 'e4e669', 'Tests'],
  ['type: chore', 'ededed', 'Outillage, configuration'],
  ['type: bug', 'd73a4a', 'Anomalie'],
  ['priorité: must', 'b60205', 'MoSCoW — indispensable'],
  ['priorité: should', 'fbca04', 'MoSCoW — important'],
  ['priorité: could', '0e8a16', 'MoSCoW — si le temps le permet'],
  ['récurrent', 'cccccc', 'Ticket ouvert pendant tout le projet'],
];

console.log('▶ Labels');
const existing = JSON.parse(gh(['api', `repos/${OWNER}/${REPO}/labels?per_page=100`]) || '[]');
const wanted = new Set(LABELS.map(([n]) => n));
for (const l of existing) {
  if (!wanted.has(l.name)) tryStep(`suppression label ${l.name}`, () => gh(['api', '-X', 'DELETE', `repos/${OWNER}/${REPO}/labels/${encodeURIComponent(l.name)}`]));
}
const existingNames = new Set(existing.map((l) => l.name));
for (const [name, color, description] of LABELS) {
  if (existingNames.has(name)) continue;
  tryStep(`label ${name}`, () => rest('POST', `repos/${OWNER}/${REPO}/labels`, { name, color, description }));
}

// ---------------------------------------------------------------- Jalons (sprints)
console.log('▶ Jalons');
const milestones = {};
const existingMs = JSON.parse(gh(['api', `repos/${OWNER}/${REPO}/milestones?state=all&per_page=100`]) || '[]');
for (const s of backlog.sprints) {
  const found = existingMs.find((m) => m.title === s.title);
  const ms = found ?? rest('POST', `repos/${OWNER}/${REPO}/milestones`, {
    title: s.title,
    description: `${s.start} → ${s.end} — ${s.goal}`,
    due_on: `${s.end}T23:00:00Z`,
  });
  milestones[s.n] = ms.number;
}

// ---------------------------------------------------------------- Projet
console.log('▶ Projet GitHub');
const ids = gql(`query($o:String!,$r:String!){ user(login:$o){ id } repository(owner:$o,name:$r){ id } }`, { o: OWNER, r: REPO });
const project = gql(`mutation($owner:ID!,$title:String!,$repo:ID!){
  createProjectV2(input:{ownerId:$owner,title:$title,repositoryId:$repo}){ projectV2{ id number url } } }`,
  { owner: ids.user.id, title: PROJECT_TITLE, repo: ids.repository.id }).createProjectV2.projectV2;
console.log(`  projet n°${project.number} : ${project.url}`);

tryStep('description du projet', () => gql(`mutation($p:ID!,$d:String!,$r:String!){
  updateProjectV2(input:{projectId:$p,shortDescription:$d,readme:$r}){ projectV2{ id } } }`, {
  p: project.id,
  d: 'Ludo: Realm of Shadows — projet semestriel S1 3A en solo. Rendus le 19/01/2027.',
  r: `# Pilotage\n\nVues : **Kanban** (par statut), **Sprints** (par itération), **Roadmap** (calendrier).\n\nDépôt : https://github.com/${OWNER}/${REPO}\n\n${backlog.sprints.map((s) => `- **${s.title}** (${s.start} → ${s.end}) : ${s.goal}`).join('\n')}`,
}));

function fieldsOf() {
  return gql(`query($p:ID!){ node(id:$p){ ... on ProjectV2 { fields(first:50){ nodes{
    ... on ProjectV2FieldCommon { id name dataType }
    ... on ProjectV2SingleSelectField { options { id name } }
    ... on ProjectV2IterationField { configuration { iterations { id title startDate } } } } } } } }`, { p: project.id }).node.fields.nodes;
}

// Statut : colonnes du Kanban
const STATUS = [
  ['Backlog', 'GRAY', 'Pas encore planifié dans le sprint courant'],
  ['À faire', 'BLUE', 'Prévu dans le sprint courant'],
  ['En cours', 'YELLOW', 'Branche ouverte'],
  ['En revue', 'PURPLE', 'PR ouverte, auto-relecture'],
  ['Terminé', 'GREEN', 'Fusionné, critères vérifiés'],
];
let fields = fieldsOf();
const statusField = fields.find((f) => f.name === 'Status');
tryStep('colonnes du Kanban', () => gql(`mutation($f:ID!,$o:[ProjectV2SingleSelectFieldOptionInput!]!){
  updateProjectV2Field(input:{fieldId:$f,singleSelectOptions:$o}){ projectV2Field{ ... on ProjectV2SingleSelectField { id } } } }`, {
  f: statusField.id, o: STATUS.map(([name, color, description]) => ({ name, color, description })),
}));

function createSelect(name, options) {
  return tryStep(`champ ${name}`, () => gql(`mutation($p:ID!,$n:String!,$o:[ProjectV2SingleSelectFieldOptionInput!]!){
    createProjectV2Field(input:{projectId:$p,dataType:SINGLE_SELECT,name:$n,singleSelectOptions:$o}){ projectV2Field{ ... on ProjectV2SingleSelectField { id } } } }`, {
    p: project.id, n: name, o: options.map(([n, color]) => ({ name: n, color, description: '' })),
  }));
}
createSelect('Priorité', [['Must', 'RED'], ['Should', 'ORANGE'], ['Could', 'GREEN']]);
createSelect('Taille', [['XS', 'GRAY'], ['S', 'BLUE'], ['M', 'YELLOW'], ['L', 'ORANGE']]);
const parts = [...new Set(backlog.tasks.map((t) => t.part))].sort();
createSelect('Partie', parts.map((p) => [p, p.startsWith('A') ? 'PURPLE' : p.startsWith('B') ? 'BLUE' : p.startsWith('Q') || p === 'C' ? 'GREEN' : 'GRAY']));

tryStep('champ Sprint (itérations)', () => gql(`mutation($p:ID!,$c:ProjectV2IterationFieldConfigurationInput!){
  createProjectV2Field(input:{projectId:$p,dataType:ITERATION,name:"Sprint",iterationConfiguration:$c}){ projectV2Field{ ... on ProjectV2IterationField { id } } } }`, {
  p: project.id,
  c: {
    startDate: backlog.sprints[0].start,
    duration: 7,
    iterations: backlog.sprints.map((s) => ({ title: s.title, startDate: s.start, duration: s.days })),
  },
}));

fields = fieldsOf();
const F = Object.fromEntries(fields.map((f) => [f.name, f]));
const opt = (field, name) => F[field]?.options?.find((o) => o.name === name)?.id;
const iterationFor = (n) => {
  const s = backlog.sprints.find((x) => x.n === n);
  return F.Sprint?.configuration?.iterations?.find((i) => i.startDate === s?.start)?.id;
};

function setField(itemId, fieldName, value) {
  const field = F[fieldName];
  if (!field || !value) return;
  tryStep(`champ ${fieldName}`, () => gql(`mutation($p:ID!,$i:ID!,$f:ID!,$v:ProjectV2FieldValue!){
    updateProjectV2ItemFieldValue(input:{projectId:$p,itemId:$i,fieldId:$f,value:$v}){ projectV2Item{ id } } }`,
  { p: project.id, i: itemId, f: field.id, v: value }));
}

// ---------------------------------------------------------------- Tickets
console.log('▶ Tickets');
const sprintName = (n) => backlog.sprints.find((s) => s.n === n)?.title ?? 'Récurrent';
function bodyOf(t, numbers) {
  const deps = t.deps.map((d) => (numbers[d] ? `#${numbers[d]}` : d)).join(', ') || 'Aucune';
  return [
    `**${t.id}** · Partie du sujet : **${t.part}** · Taille : **${t.size}** · Priorité : **${t.priority}**`,
    `**Sprint :** ${sprintName(t.sprint)}`,
    '', '### Description', t.desc,
    '', "### Critères d'acceptation", ...t.ac.map((a) => `- [ ] ${a}`),
    '', '### Vérification', ...t.verif.map((v) => `- [ ] ${v}`),
    '', `### Dépendances\n${deps}`,
    t.skills.length ? `\n### Skills d'assistant utiles\n${t.skills.map((s) => `\`${s}\``).join(', ')}` : '',
    '', `_Branche suggérée : \`${t.type === 'feature' ? 'feat' : t.type}/<n°>-…\` — workflow : [CONTRIBUTING.md](../blob/main/CONTRIBUTING.md)_`,
  ].join('\n');
}

const numbers = {};
const created = [];
for (const t of backlog.tasks) {
  const labels = [`zone: ${t.area}`, `type: ${t.type}`, `priorité: ${t.priority.toLowerCase()}`];
  if (t.sprint === null) labels.push('récurrent');
  const issue = rest('POST', `repos/${OWNER}/${REPO}/issues`, {
    title: `[${t.part}] ${t.title}`,
    body: bodyOf(t, numbers),
    labels,
    assignees: [OWNER],
    ...(t.sprint !== null ? { milestone: milestones[t.sprint] } : {}),
  });
  numbers[t.id] = issue.number;
  const item = gql(`mutation($p:ID!,$c:ID!){ addProjectV2ItemById(input:{projectId:$p,contentId:$c}){ item{ id } } }`,
    { p: project.id, c: issue.node_id }).addProjectV2ItemById.item;
  const status = t.sprint === 0 || t.sprint === null ? 'À faire' : 'Backlog';
  setField(item.id, 'Status', { singleSelectOptionId: opt('Status', status) });
  setField(item.id, 'Priorité', { singleSelectOptionId: opt('Priorité', t.priority) });
  setField(item.id, 'Taille', { singleSelectOptionId: opt('Taille', t.size) });
  setField(item.id, 'Partie', { singleSelectOptionId: opt('Partie', t.part) });
  if (t.sprint !== null) setField(item.id, 'Sprint', { iterationId: iterationFor(t.sprint) });
  created.push({ ...t, number: issue.number, node_id: issue.node_id, id_rest: issue.id });
  console.log(`  #${issue.number} ${t.id} ${t.title}`);
  await sleep(700); // limite secondaire de création de contenu
}

// Seconde passe : dépendances (corps + relation « bloqué par » native si disponible)
console.log('▶ Dépendances');
for (const t of created.filter((x) => x.deps.length)) {
  tryStep(`corps #${t.number}`, () => rest('PATCH', `repos/${OWNER}/${REPO}/issues/${t.number}`, { body: bodyOf(t, numbers) }));
  for (const d of t.deps) {
    const dep = created.find((x) => x.id === d);
    if (dep) tryStep(`#${t.number} bloqué par #${dep.number}`, () => rest('POST', `repos/${OWNER}/${REPO}/issues/${t.number}/dependencies/blocked_by`, { issue_id: dep.id_rest }));
  }
}

// ---------------------------------------------------------------- Index du backlog
const lines = ['# Backlog — index des tickets', '', `> Généré par \`scripts/setup-github.mjs\` le ${new Date().toISOString().slice(0, 10)}. Source : \`scripts/backlog.json\`. Tableau : ${project.url}`, ''];
for (const s of [...backlog.sprints, { n: null, title: 'Tickets récurrents', start: '', end: '' }]) {
  const list = created.filter((t) => t.sprint === s.n);
  lines.push(`## ${s.title}${s.start ? ` (${s.start} → ${s.end})` : ''}`, '', '| Ticket | ID | Partie | Priorité | Taille | Titre |', '|---|---|---|---|---|---|');
  for (const t of list) lines.push(`| #${t.number} | ${t.id} | ${t.part} | ${t.priority} | ${t.size} | ${t.title} |`);
  lines.push('');
}
writeFileSync(join(root, 'docs', 'pilotage', 'BACKLOG.md'), lines.join('\n'));
writeFileSync(join(root, 'scripts', 'github-ids.json'), JSON.stringify({ project: { number: project.number, id: project.id, url: project.url }, milestones, issues: numbers }, null, 2));
console.log(`✔ Terminé : ${created.length} tickets, projet n°${project.number}`);
