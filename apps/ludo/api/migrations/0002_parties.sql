-- Ludo : parties (S2-01). Tables games, game_players, game_states, moves, invitations.
-- Spécification : docs/donnees/dictionnaire.md ; machines à états : docs/conception/machines-a-etats.md.

CREATE TABLE games (
    id            BIGINT      GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    code          CHAR(6),
    visibility    VARCHAR(7)  NOT NULL DEFAULT 'public',
    status        VARCHAR(11) NOT NULL DEFAULT 'waiting',
    host_user_id  BIGINT      NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    version       INTEGER     NOT NULL DEFAULT 0,
    turn_deadline TIMESTAMPTZ,
    created_at    TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at    TIMESTAMPTZ NOT NULL DEFAULT now(),
    started_at    TIMESTAMPTZ,
    finished_at   TIMESTAMPTZ,
    rematch_of    BIGINT      REFERENCES games (id) ON DELETE RESTRICT,
    CONSTRAINT games_code_key UNIQUE (code),
    -- Une seule revanche par partie (409 REMATCH_ALREADY_PROPOSED).
    CONSTRAINT games_rematch_of_key UNIQUE (rematch_of),
    CONSTRAINT games_visibility_chk CHECK (visibility IN ('public', 'private')),
    -- Seule une partie privée a un code ; il est tiré parmi A-Z et 2-9, sans 0, O, 1 ni I.
    CONSTRAINT games_code_chk CHECK ((visibility = 'private') = (code IS NOT NULL)),
    CONSTRAINT games_code_format_chk CHECK (code ~ '^[A-HJ-NP-Z2-9]{6}$'),
    CONSTRAINT games_status_chk CHECK (status IN ('waiting', 'ready', 'in_progress', 'finished', 'cancelled')),
    CONSTRAINT games_version_chk CHECK (version >= 0),
    CONSTRAINT games_turn_deadline_chk CHECK (turn_deadline IS NULL OR status = 'in_progress'),
    CONSTRAINT games_started_at_chk CHECK (started_at IS NULL OR started_at >= created_at),
    CONSTRAINT games_finished_at_chk CHECK (finished_at IS NULL OR finished_at >= started_at),
    CONSTRAINT games_rematch_of_chk CHECK (rematch_of <> id)
);

-- Liste du salon : parties publiques en attente, les plus récentes d'abord.
CREATE INDEX games_lobby_idx ON games (status, visibility, created_at);
-- Commande planifiée : parties en cours dont le minuteur a expiré.
CREATE INDEX games_turn_deadline_idx ON games (turn_deadline) WHERE status = 'in_progress';

CREATE TABLE game_players (
    game_id        BIGINT      NOT NULL REFERENCES games (id) ON DELETE CASCADE,
    user_id        BIGINT      NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    color          VARCHAR(6)  NOT NULL,
    seat           SMALLINT    NOT NULL,
    is_ready       BOOLEAN     NOT NULL DEFAULT false,
    status         VARCHAR(9)  NOT NULL DEFAULT 'active',
    joined_at      TIMESTAMPTZ NOT NULL DEFAULT now(),
    left_at        TIMESTAMPTZ,
    final_rank     SMALLINT,
    pieces_arrived SMALLINT,
    final_progress SMALLINT,
    CONSTRAINT game_players_pkey PRIMARY KEY (game_id, user_id),
    CONSTRAINT game_players_color_key UNIQUE (game_id, color),
    CONSTRAINT game_players_seat_key UNIQUE (game_id, seat),
    -- Le classement départage toujours (règles § 9.3) : deux joueurs n'ont jamais le même rang.
    CONSTRAINT game_players_final_rank_key UNIQUE (game_id, final_rank),
    CONSTRAINT game_players_color_chk CHECK (color IN ('red', 'green', 'yellow', 'blue')),
    CONSTRAINT game_players_seat_chk CHECK (seat BETWEEN 1 AND 4),
    -- La place suit la couleur : Rouge 1, Vert 2, Jaune 3, Bleu 4 (ordre de jeu).
    CONSTRAINT game_players_seat_color_chk CHECK ((seat, color) IN ((1, 'red'), (2, 'green'), (3, 'yellow'), (4, 'blue'))),
    CONSTRAINT game_players_status_chk CHECK (status IN ('active', 'excluded', 'abandoned')),
    -- Un joueur exclu ou qui abandonne a une date de départ, un joueur actif n'en a pas.
    CONSTRAINT game_players_left_at_chk CHECK ((status = 'active') = (left_at IS NULL)),
    CONSTRAINT game_players_final_rank_chk CHECK (final_rank BETWEEN 1 AND 4),
    CONSTRAINT game_players_pieces_arrived_chk CHECK (pieces_arrived BETWEEN 0 AND 4),
    CONSTRAINT game_players_final_progress_chk CHECK (final_progress BETWEEN 0 AND 224)
);

-- Historique des parties d'un joueur, classement.
CREATE INDEX game_players_user_idx ON game_players (user_id);

-- Instantané de l'état courant : supprimé à la fin de la partie, seul moves reste.
CREATE TABLE game_states (
    game_id    BIGINT      PRIMARY KEY REFERENCES games (id) ON DELETE CASCADE,
    state      JSONB       NOT NULL,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT game_states_state_chk CHECK (jsonb_typeof(state) = 'object')
);

-- Historique des événements, source du rejeu : chaque aléa tiré par le serveur est dans randomness.
CREATE TABLE moves (
    id              BIGINT      GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    game_id         BIGINT      NOT NULL REFERENCES games (id) ON DELETE CASCADE,
    seq             INTEGER     NOT NULL,
    round           SMALLINT    NOT NULL,
    user_id         BIGINT      REFERENCES users (id) ON DELETE RESTRICT,
    type            VARCHAR(20) NOT NULL,
    params          JSONB       NOT NULL DEFAULT '{}',
    randomness      JSONB,
    is_automatic    BOOLEAN     NOT NULL DEFAULT false,
    idempotency_key UUID,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT now(),
    -- Historique ordonné et rejeu ; deux écritures concurrentes du même numéro : une seule passe.
    CONSTRAINT moves_game_seq_key UNIQUE (game_id, seq),
    CONSTRAINT moves_seq_chk CHECK (seq >= 1),
    CONSTRAINT moves_round_chk CHECK (round BETWEEN 0 AND 40),
    CONSTRAINT moves_type_chk CHECK (type IN (
        'game_started', 'card_drawn', 'card_played', 'ability_used', 'dice_rolled', 'piece_moved',
        'turn_skipped', 'turn_ended', 'night_started', 'night_ended', 'player_excluded',
        'player_abandoned', 'game_finished'
    )),
    CONSTRAINT moves_params_chk CHECK (jsonb_typeof(params) = 'object'),
    CONSTRAINT moves_randomness_chk CHECK (randomness IS NULL OR jsonb_typeof(randomness) = 'object')
);

-- Requête rejouée reconnue par sa clé d'idempotence (risque R04).
CREATE UNIQUE INDEX moves_idempotency_key ON moves (game_id, idempotency_key) WHERE idempotency_key IS NOT NULL;

-- Invitations à une salle (revanche).
CREATE TABLE invitations (
    id           BIGINT      GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    game_id      BIGINT      NOT NULL REFERENCES games (id) ON DELETE CASCADE,
    user_id      BIGINT      NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    invited_by   BIGINT      NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    status       VARCHAR(8)  NOT NULL DEFAULT 'pending',
    created_at   TIMESTAMPTZ NOT NULL DEFAULT now(),
    responded_at TIMESTAMPTZ,
    CONSTRAINT invitations_game_user_key UNIQUE (game_id, user_id),
    CONSTRAINT invitations_self_chk CHECK (invited_by <> user_id),
    CONSTRAINT invitations_status_chk CHECK (status IN ('pending', 'accepted', 'declined', 'expired'))
);
