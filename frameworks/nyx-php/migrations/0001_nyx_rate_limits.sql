-- nyx-php : table technique de la limitation du débit (SlidingWindowRateLimiter).
-- Une ligne par passage admis : empreinte HMAC-SHA256 de la clé (jamais l'IP en clair) et
-- instant en millisecondes depuis 1970. Les lignes sont supprimées dès qu'elles sortent de
-- la fenêtre d'une minute (registre RGPD, traitement T8).
-- SQL portable (PostgreSQL en production, SQLite pour les tests). Pas de clé primaire : c'est
-- un journal que l'on compte et que l'on purge, jamais une ligne que l'on désigne.

CREATE TABLE nyx_rate_limits (
    key_hash  CHAR(64) NOT NULL,
    hit_at_ms BIGINT   NOT NULL
);

-- Compter les passages d'une clé dans la fenêtre.
CREATE INDEX nyx_rate_limits_key_hit_idx ON nyx_rate_limits (key_hash, hit_at_ms);

-- Purger les lignes sorties de la fenêtre, toutes clés confondues.
CREATE INDEX nyx_rate_limits_hit_idx ON nyx_rate_limits (hit_at_ms);
