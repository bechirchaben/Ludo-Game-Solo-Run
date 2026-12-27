/**
 * Plus longue sous-suite strictement croissante, en O(n log n).
 *
 * Utilisée par diff() : parmi les anciens index des enfants appariés, ceux qui forment
 * la plus longue sous-suite croissante sont déjà dans le bon ordre et ne bougent pas ;
 * seuls les autres sont déplacés (ADR 001, nyx-js.md § 5.3).
 *
 * @param {number[]} sequence valeurs distinctes
 * @returns {Set<number>} les valeurs de la sous-suite, dans l'ordre
 */
export function longestIncreasingSubsequence(sequence) {
  const tails = [];                                   // tails[k] : index de la plus petite fin d'une sous-suite de longueur k + 1
  const previous = new Array(sequence.length).fill(-1);

  for (let index = 0; index < sequence.length; index += 1) {
    const value = sequence[index];
    let low = 0;
    let high = tails.length;
    while (low < high) {                              // recherche dichotomique de la première fin ≥ value
      const middle = (low + high) >> 1;
      if (sequence[tails[middle]] < value) low = middle + 1;
      else high = middle;
    }
    if (low > 0) previous[index] = tails[low - 1];
    tails[low] = index;
  }

  const result = new Array(tails.length);
  let current = tails.length > 0 ? tails[tails.length - 1] : -1;
  for (let position = tails.length - 1; position >= 0; position -= 1) {
    result[position] = sequence[current];
    current = previous[current];
  }
  return new Set(result);
}
