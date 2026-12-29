// Contrôles statiques (famille STAT-, docs/qualite/strategie-tests.md § 2), lancés par la CI
// à chaque PR (S1-16, #37) et sur le poste : node scripts/controles-statiques.mjs
//
// Chaque contrôle lit les fichiers suivis par Git (git ls-files) : un fichier ignoré ou
// généré n'est jamais examiné. Sortie 1 si un contrôle échoue, avec chaque fichier en cause.
import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const files = execFileSync('git', ['ls-files', '-z'], { cwd: root, encoding: 'utf8' }).split('\0').filter(Boolean);
const read = (file) => fs.readFileSync(path.join(root, file), 'utf8');
const under = (...dirs) => (file) => dirs.some((dir) => file.startsWith(dir));
const ext = (...exts) => (file) => exts.includes(path.extname(file));
const isTest = (file) => /(^|\/)tests\//.test(file);

/** Lignes d'un fichier qui vérifient le motif : [« fichier:ligne : extrait »]. */
const grep = (list, pattern) => list.flatMap((file) => read(file).split('\n')
  .map((line, i) => (pattern.test(line) ? `${file}:${i + 1} : ${line.trim().slice(0, 120)}` : null))
  .filter(Boolean));

// Préfixes admis : colonne « Préfixe » du tableau § 2 de la stratégie de tests.
const strategy = read('docs/qualite/strategie-tests.md');
const table = strategy.slice(strategy.indexOf('## 2. Les types de tests'), strategy.indexOf('**Pourquoi cette répartition.**'));
const prefixes = [...table.matchAll(/^\| \*\*[^|]+\*\* \| `([A-Z0-9]+(?:-[A-Z0-9]+)*)-` \|/gm)].map((m) => m[1]);

const checks = [
  {
    id: 'STAT-01', label: 'règle d\'or : aucun mot du jeu dans frameworks/',
    run: () => grep(files.filter(under('frameworks/')), /pawn|board|card|player|game|dice|ludo/i)
      // Le motif du lanceur de tests SASS s'écrit avec des classes de caractères, pour ne pas se trouver lui-même.
      .filter((hit) => !hit.includes('p[a]wn')),
  },
  {
    id: 'STAT-02', label: 'JavaScript : const et let uniquement (aucune déclaration var)',
    run: () => grep(files.filter(ext('.js', '.mjs')), /(^|[;{(\s])var\s+[A-Za-z_$]/),
  },
  {
    id: 'STAT-03', label: 'aucune écriture de innerHTML, outerHTML ou insertAdjacentHTML hors des tests',
    run: () => grep(files.filter((f) => ext('.js', '.mjs')(f) && !isTest(f)), /\.(innerHTML|outerHTML)\s*\+?=[^=]|insertAdjacentHTML\s*\(/),
  },
  {
    id: 'STAT-04', label: 'aucune longueur en px dans les sources SASS (rem uniquement)',
    // Seul le cas de test qui prouve que rem() refuse les px en contient, exprès.
    run: () => grep(files.filter((f) => ext('.scss')(f) && !f.startsWith('frameworks/nyx-sass/tests/cases/')), /\d+(\.\d+)?px\b/),
  },
  {
    id: 'STAT-05', label: 'aucun secret versionné (.env, clé privée, clé d\'API)',
    run: () => [
      ...files.filter((f) => /(^|\/)\.env(\.|$)/.test(f) && !f.endsWith('.env.example')).map((f) => `${f} : fichier d'environnement versionné`),
      ...files.filter(ext('.pem', '.key')).map((f) => `${f} : clé versionnée`),
      ...grep(files.filter((f) => !ext('.png', '.svg', '.lock')(f)), /sk-ant-[A-Za-z0-9_-]{16,}|-----BEGIN [A-Z ]*PRIVATE KEY-----/),
    ],
  },
  {
    id: 'STAT-06', label: `identifiants de cas : préfixe de la stratégie § 2 (${prefixes.join(', ')})`,
    run: () => {
      if (prefixes.length < 10) return [`stratégie § 2 illisible : ${prefixes.length} préfixe(s) trouvé(s)`];
      const known = (id) => prefixes.some((p) => id.startsWith(`${p}-`));
      // « Cas XXX-… » du backlog (action A3 de la rétrospective du Sprint 0).
      const backlog = [...read('scripts/backlog.json').matchAll(/Cas ([A-Z0-9]+(?:-[A-Z0-9]+)*-\d+)/g)].map((m) => m[1])
        .filter((id) => !known(id)).map((id) => `scripts/backlog.json : Cas ${id}`);
      // Identifiants FAMILLE-SUJET-NN cités dans les tests.
      const tests = files.filter((f) => isTest(f) && ext('.php', '.js', '.mjs', '.html', '.sh')(f))
        .flatMap((f) => [...read(f).matchAll(/\b([A-Z][A-Z0-9]*(?:-[A-Z][A-Z0-9]*)+)-\d{2}\b/g)].map((m) => [f, m[0]]))
        .filter(([, id]) => !known(id)).map(([f, id]) => `${f} : ${id}`);
      return [...new Set([...backlog, ...tests])];
    },
  },
  {
    id: 'STAT-07', label: 'mini-application : moins de 300 lignes, tests non compris, et aucun lien avec le jeu',
    run: () => {
      const own = files.filter((f) => under('apps/todo-demo/')(f) && ext('.html', '.js', '.scss')(f));
      const lines = own.filter((f) => !isTest(f)).reduce((sum, f) => sum + read(f).split('\n').length - 1, 0);
      return [
        ...(lines > 0 && lines < 300 ? [] : [`apps/todo-demo : ${lines} lignes`]),
        ...grep(own, /ludo|apps\/(?!todo-demo)/i),
      ];
    },
  },
];

let failed = 0;
for (const check of checks) {
  const problems = check.run();
  if (problems.length) failed++;
  console.log(`${problems.length ? 'ÉCHEC' : 'OK   '} ${check.id} ${check.label}`);
  for (const problem of problems.slice(0, 20)) console.log(`      ${problem}`);
  if (problems.length > 20) console.log(`      … et ${problems.length - 20} autre(s)`);
}
console.log(`\n${checks.length - failed}/${checks.length} contrôles réussis.`);
process.exit(failed ? 1 : 0);
