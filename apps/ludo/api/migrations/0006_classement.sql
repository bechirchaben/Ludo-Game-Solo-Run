-- Ludo : classement général (S3-06, US-23). Spécification : docs/donnees/modele-de-donnees.md § 3.

-- Une ligne par joueur qui a terminé au moins une partie. Une partie quittée compte comme jouée
-- et perdue (le joueur y a un rang, règles § 9.3). Un compte supprimé n'est pas classé.
CREATE VIEW v_leaderboard AS
WITH totals AS (
    SELECT gp.user_id,
           COUNT(*) AS games_played,
           COUNT(*) FILTER (WHERE gp.final_rank = 1) AS wins
      FROM game_players gp
      JOIN games g ON g.id = gp.game_id
      JOIN users u ON u.id = gp.user_id
     WHERE g.status = 'finished' AND u.deleted_at IS NULL
     GROUP BY gp.user_id
)
SELECT user_id,
       games_played,
       wins,
       ROUND(wins::numeric / games_played, 4) AS win_rate,
       -- Victoires, puis taux de victoire non arrondi. À égalité, même rang : 1, 2, 2, 4.
       RANK() OVER (ORDER BY wins DESC, wins::numeric / games_played DESC) AS rank
  FROM totals;
