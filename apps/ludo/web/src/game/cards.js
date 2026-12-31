/**
 * Cartes (règles § 6.2 et 6.3) : nom, paquet, catégorie (paquet Jour seulement) et effet affichés dans la main du joueur.
 * Ce qu'on peut en faire est dans card-plays.js (règles) et card-options.js (textes).
 */
const CARDS = {
  LOADED_DIE: ['Dé Pipé', 'day', 'Commandement', 'Vous choisissez la valeur de votre prochain lancer.'],
  DOUBLE_SPRINT: ['Sprint Double', 'day', 'Commandement', 'À la fin de ce tour, vous rejouez un tour complet, sans pioche.'],
  REINFORCEMENT: ['Renfort', 'day', 'Commandement', 'Un de vos personnages sort de la base sans faire 6.'],
  CURSED_ROLL: ['Lancer Maudit', 'day', 'Sabotage', 'Le prochain lancer d\'un adversaire est divisé par 2.'],
  FORCE_PUSH: ['Poussée de Force', 'day', 'Sabotage', 'Un personnage adverse recule de 2 cases.'],
  STRIKE: ['Frappe', 'day', 'Combat', 'Capture un personnage adverse, 3 cases au plus devant un des vôtres.'],
  PIT_TRAP: ['Fosse Piégée', 'day', 'Piège', 'Le propriétaire du personnage piégé passe son prochain tour.'],
  SPIKE_TRAP: ['Case à Pics', 'day', 'Piège', 'Le personnage piégé recule de 5 cases.'],
  ECLIPSE: ['Éclipse', 'day', 'Spéciale', 'La nuit tombe au prochain tour de table.'],
  SHADOW_STRIKE: ['Frappe de l\'Ombre', 'dark', '', 'Capture un personnage adverse à 4 cases au plus, même sur une case sécurisée.'],
  MASS_TELEPORT: ['Téléportation de Masse', 'dark', '', 'Vos personnages sur le circuit avancent de 3 cases.'],
  SOUL_PACT: ['Pacte d\'Âme', 'dark', '', 'Un de vos personnages et un adverse à 6 cases au plus retournent à leur base.'],
};

/** @returns {{ name: string, deck: 'day' | 'dark', category: string, effect: string }} */
export function cardInfo(code) {
  const [name, deck, category, effect] = CARDS[code] ?? [code, 'day', '', ''];
  return { name, deck, category, effect };
}
export const CARD_CODES = Object.keys(CARDS);
