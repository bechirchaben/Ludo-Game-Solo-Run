-- Ludo : chat des parties et signalements (S2-01).
-- Le corps des messages est stocké brut et échappé à l'affichage (risque R09).

CREATE TABLE messages (
    id            BIGINT       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    game_id       BIGINT       NOT NULL REFERENCES games (id) ON DELETE CASCADE,
    user_id       BIGINT       NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    body          VARCHAR(280) NOT NULL,
    ai_verdict    VARCHAR(10),
    ai_checked_at TIMESTAMPTZ,
    hidden_at     TIMESTAMPTZ,
    hidden_by     VARCHAR(9),
    created_at    TIMESTAMPTZ  NOT NULL DEFAULT now(),
    CONSTRAINT messages_body_chk CHECK (char_length(btrim(body)) BETWEEN 1 AND 280),
    CONSTRAINT messages_ai_verdict_chk CHECK (ai_verdict IN ('acceptable', 'doubtful', 'toxic', 'to_review')),
    CONSTRAINT messages_hidden_chk CHECK ((hidden_at IS NULL) = (hidden_by IS NULL)),
    CONSTRAINT messages_hidden_by_chk CHECK (hidden_by IN ('auto', 'moderator'))
);

-- Chat d'une partie, dans l'ordre.
CREATE INDEX messages_game_created_idx ON messages (game_id, created_at);

-- Un seul signalement par joueur et par message (clé primaire).
CREATE TABLE message_reports (
    message_id  BIGINT      NOT NULL REFERENCES messages (id) ON DELETE CASCADE,
    reporter_id BIGINT      NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    reason      VARCHAR(12) NOT NULL,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT message_reports_pkey PRIMARY KEY (message_id, reporter_id),
    CONSTRAINT message_reports_reason_chk CHECK (reason IN ('insult', 'harassment', 'spam', 'other'))
);
