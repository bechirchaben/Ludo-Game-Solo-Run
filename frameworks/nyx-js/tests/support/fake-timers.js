/**
 * Faux minuteurs pour les tests : remplacent setTimeout, setInterval et leurs fonctions
 * d'annulation, avancent le temps à la demande et comptent les minuteurs encore actifs.
 * Le critère « aucun minuteur actif après démontage » se vérifie avec active().
 */
export function installFakeTimers() {
  const saved = {
    setTimeout: globalThis.setTimeout,
    clearTimeout: globalThis.clearTimeout,
    setInterval: globalThis.setInterval,
    clearInterval: globalThis.clearInterval,
  };
  const timers = new Map();
  let now = 0;
  let nextId = 1;

  const add = (callback, delay, repeat) => {
    const id = nextId;
    nextId += 1;
    timers.set(id, { callback, delay: Math.max(0, Number(delay) || 0), at: now + Math.max(0, Number(delay) || 0), repeat });
    return id;
  };
  const clear = (id) => {
    timers.delete(id);
  };

  globalThis.setTimeout = (callback, delay) => add(callback, delay, false);
  globalThis.setInterval = (callback, delay) => add(callback, delay, true);
  globalThis.clearTimeout = clear;
  globalThis.clearInterval = clear;

  return {
    /** Avance le temps et déclenche les minuteurs échus, dans l'ordre. */
    tick(ms) {
      const end = now + ms;
      for (;;) {
        let next = null;
        for (const [id, timer] of timers) {
          if (timer.at <= end && (next === null || timer.at < next[1].at)) next = [id, timer];
        }
        if (next === null) break;
        const [id, timer] = next;
        now = timer.at;
        if (timer.repeat) timer.at += Math.max(1, timer.delay);
        else timers.delete(id);
        timer.callback();
      }
      now = end;
    },
    active() {
      return timers.size;
    },
    uninstall() {
      Object.assign(globalThis, saved);
    },
  };
}
