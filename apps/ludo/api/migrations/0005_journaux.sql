-- Ludo : journaux techniques (S2-01). Envois de webhooks vers n8n et requêtes refusées.
-- Jamais d'e-mail, de mot de passe, de jeton ni de corps de message dans ces journaux.

CREATE TABLE webhook_logs (
    id          BIGINT      GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    event       VARCHAR(30) NOT NULL,
    payload     JSONB       NOT NULL,
    http_status SMALLINT,
    attempt     SMALLINT    NOT NULL DEFAULT 1,
    duration_ms INTEGER,
    error       TEXT,
    sent_at     TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT webhook_logs_event_chk CHECK (event IN ('game.finished', 'message.reported', 'user.registered')),
    CONSTRAINT webhook_logs_attempt_chk CHECK (attempt BETWEEN 1 AND 5),
    CONSTRAINT webhook_logs_duration_chk CHECK (duration_ms >= 0)
);

CREATE TABLE action_logs (
    id          BIGINT       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id     BIGINT       REFERENCES users (id) ON DELETE RESTRICT,
    game_id     BIGINT       REFERENCES games (id) ON DELETE SET NULL,
    method      VARCHAR(7)   NOT NULL,
    path        VARCHAR(255) NOT NULL,
    http_status SMALLINT     NOT NULL,
    error_code  VARCHAR(40)  NOT NULL,
    details     JSONB,
    created_at  TIMESTAMPTZ  NOT NULL DEFAULT now(),
    CONSTRAINT action_logs_http_status_chk CHECK (http_status BETWEEN 400 AND 599)
);
