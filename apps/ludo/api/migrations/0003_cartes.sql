-- Ludo : catalogue des cartes (S2-01), conforme aux règles v1 § 6.
-- Données de référence : Paquet Jour 30 cartes, Paquet Sombre 12 cartes.

CREATE TABLE cards (
    id       SMALLINT    GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    code     VARCHAR(20) NOT NULL,
    name     VARCHAR(40) NOT NULL,
    deck     VARCHAR(4)  NOT NULL,
    category VARCHAR(10) NOT NULL,
    quantity SMALLINT    NOT NULL,
    target   VARCHAR(11) NOT NULL,
    effect   TEXT        NOT NULL,
    CONSTRAINT cards_code_key UNIQUE (code),
    CONSTRAINT cards_deck_chk CHECK (deck IN ('day', 'dark')),
    CONSTRAINT cards_category_chk CHECK (category IN ('command', 'sabotage', 'combat', 'trap', 'special')),
    CONSTRAINT cards_quantity_chk CHECK (quantity > 0),
    CONSTRAINT cards_target_chk CHECK (target IN ('self', 'opponent', 'enemy_piece', 'own_piece', 'square', 'none'))
);

INSERT INTO cards (code, name, deck, category, quantity, target, effect) VALUES
    ('LOADED_DIE', 'Dé Pipé', 'day', 'command', 3, 'self',
     'Le joueur choisit la valeur de son prochain lancer (1 à 6). Pas de lancer supplémentaire, même sur 6.'),
    ('DOUBLE_SPRINT', 'Sprint Double', 'day', 'command', 2, 'self',
     'À la fin de ce tour, le joueur rejoue un tour complet sans pioche. Injouable pendant un tour bonus.'),
    ('REINFORCEMENT', 'Renfort', 'day', 'command', 4, 'own_piece',
     'Place un de ses personnages en base sur sa case de départ sans faire 6. Le lancer suit normalement.'),
    ('CURSED_ROLL', 'Lancer Maudit', 'day', 'sabotage', 4, 'opponent',
     'Le prochain lancer de l''adversaire est divisé par 2 (arrondi au supérieur). Une seule malédiction à la fois.'),
    ('FORCE_PUSH', 'Poussée de Force', 'day', 'sabotage', 4, 'enemy_piece',
     'Le personnage adverse recule de 2 cases (progression minimum 0), si la case d''arrivée est libre.'),
    ('STRIKE', 'Frappe', 'day', 'combat', 3, 'enemy_piece',
     'Capture un personnage adverse à 3 cases au plus devant un de ses personnages. Pas de bonus de capture.'),
    ('PIT_TRAP', 'Fosse Piégée', 'day', 'trap', 4, 'square',
     'Piège posé sur une case : le propriétaire du personnage piégé passe son prochain tour.'),
    ('SPIKE_TRAP', 'Case à Pics', 'day', 'trap', 4, 'square',
     'Piège posé sur une case : le personnage piégé recule de 5 cases, sans capture ni nouveau piège.'),
    ('ECLIPSE', 'Éclipse', 'day', 'special', 2, 'none',
     'Le Tour Nocturne commence au prochain tour de table. Injouable la nuit ou si une Éclipse est en attente.'),
    ('SHADOW_STRIKE', 'Frappe de l''Ombre', 'dark', 'combat', 6, 'enemy_piece',
     'Capture un personnage adverse à 4 cases au plus d''un de ses personnages, même sur case sécurisée.'),
    ('MASS_TELEPORT', 'Téléportation de Masse', 'dark', 'command', 3, 'self',
     'Tous ses personnages sur le circuit avancent de 3 cases, sans capture ni piège.'),
    ('SOUL_PACT', 'Pacte d''Âme', 'dark', 'combat', 3, 'enemy_piece',
     'Un de ses personnages et un personnage adverse à 6 cases au plus de lui retournent tous deux à leur base.');
