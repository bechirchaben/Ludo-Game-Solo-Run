-- Ludo : comptes (S2-01). Tables avatars, users, auth_tokens.
-- Spécification : docs/donnees/dictionnaire.md ; index : docs/donnees/modele-de-donnees.md § 7.
-- Les contraintes portent un nom explicite : une violation se lit dans le journal et un test
-- peut viser la contrainte attendue. Elles sont le dernier filet, après la validation de l'API.
-- SQL propre à PostgreSQL 16 (identités, index sur expression, expressions régulières).

-- Avatars proposés (référence) : l'identifiant 1 est l'avatar par défaut des comptes.
CREATE TABLE avatars (
    id    SMALLINT    GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    code  VARCHAR(30) NOT NULL,
    label VARCHAR(60) NOT NULL,
    CONSTRAINT avatars_code_key UNIQUE (code),
    CONSTRAINT avatars_code_chk CHECK (code ~ '^[a-z0-9-]+$')
);

-- Les six animaux des maquettes ; le libellé sert de texte alternatif à l'image.
INSERT INTO avatars (code, label) VALUES
    ('renard', 'Renard'),
    ('hibou', 'Hibou'),
    ('loup', 'Loup'),
    ('chat', 'Chat'),
    ('corbeau', 'Corbeau'),
    ('cerf', 'Cerf');

-- Comptes. Jamais supprimés physiquement : anonymisés (e-mail et hash à NULL, deleted_at renseigné).
CREATE TABLE users (
    id            BIGINT       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email         VARCHAR(254),
    nickname      VARCHAR(20)  NOT NULL,
    password_hash VARCHAR(255),
    avatar_id     SMALLINT     NOT NULL DEFAULT 1 REFERENCES avatars (id) ON DELETE RESTRICT,
    role          VARCHAR(10)  NOT NULL DEFAULT 'player',
    created_at    TIMESTAMPTZ  NOT NULL DEFAULT now(),
    last_seen_at  TIMESTAMPTZ,
    deleted_at    TIMESTAMPTZ,
    CONSTRAINT users_nickname_key UNIQUE (nickname),
    -- Même règle que l'API (US-01) ; « supprime-<id> », le pseudonyme d'un compte anonymisé, la respecte.
    CONSTRAINT users_nickname_chk CHECK (nickname ~ '^[A-Za-z0-9_-]{3,20}$'),
    CONSTRAINT users_email_lowercase_chk CHECK (email = lower(email)),
    CONSTRAINT users_role_chk CHECK (role IN ('player', 'moderator', 'admin')),
    -- Un compte actif a un e-mail et un mot de passe ; un compte supprimé n'a plus ni l'un ni l'autre.
    CONSTRAINT users_deleted_chk CHECK ((deleted_at IS NULL) = (email IS NOT NULL AND password_hash IS NOT NULL))
);

-- Connexion et unicité de l'e-mail sans tenir compte de la casse.
CREATE UNIQUE INDEX users_email_lower_key ON users (lower(email));

-- Sessions : seule l'empreinte SHA-256 du jeton est stockée, jamais le jeton clair (ADR 003).
CREATE TABLE auth_tokens (
    id         BIGINT      GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id    BIGINT      NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    token_hash CHAR(64)    NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    -- AUTH_TOKEN_TTL par défaut ; l'API écrit elle-même l'échéance, glissante.
    expires_at TIMESTAMPTZ NOT NULL DEFAULT now() + INTERVAL '2 hours',
    revoked_at TIMESTAMPTZ,
    CONSTRAINT auth_tokens_token_hash_key UNIQUE (token_hash),
    CONSTRAINT auth_tokens_expiry_chk CHECK (expires_at > created_at)
);
