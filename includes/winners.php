<?php
// /includes/winners.php
// Utilities to ensure winners schema + save top winners when a session ends.

if (!function_exists('winners_ensure_schema')) {
  function winners_ensure_schema(mysqli $conn): void {
    // 1) Create table if missing
    $conn->query("
      CREATE TABLE IF NOT EXISTS `session_winners` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `session_id` INT UNSIGNED NOT NULL,
        `rank` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `player_name` VARCHAR(100) NOT NULL,
        `score` INT NOT NULL DEFAULT 0,
        `total_ms` INT UNSIGNED NOT NULL DEFAULT 0,
        `saved_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_session` (`session_id`)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 2) Add missing columns (if table existed but without them)
    $dbRes = $conn->query("SELECT DATABASE() AS db");
    $dbRow = $dbRes ? $dbRes->fetch_assoc() : null;
    $db    = $dbRow ? $dbRow['db'] : null;

    if ($db) {
      // helper checker
      $hasCol = function(string $col) use ($conn, $db): bool {
        $col = $conn->real_escape_string($col);
        $sql = "
          SELECT 1
          FROM INFORMATION_SCHEMA.COLUMNS
          WHERE TABLE_SCHEMA = '{$db}'
            AND TABLE_NAME   = 'session_winners'
            AND COLUMN_NAME  = '{$col}'
          LIMIT 1
        ";
        $r = $conn->query($sql);
        return $r && $r->num_rows > 0;
      };

      if (!$hasCol('rank')) {
        $conn->query("ALTER TABLE `session_winners` ADD COLUMN `rank` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `session_id`");
      }
      if (!$hasCol('saved_at')) {
        $conn->query("ALTER TABLE `session_winners` ADD COLUMN `saved_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
      }
      if (!$hasCol('total_ms')) {
        $conn->query("ALTER TABLE `session_winners` ADD COLUMN `total_ms` INT UNSIGNED NOT NULL DEFAULT 0");
      }
      if (!$hasCol('score')) {
        $conn->query("ALTER TABLE `session_winners` ADD COLUMN `score` INT NOT NULL DEFAULT 0");
      }
      if (!$hasCol('player_name')) {
        $conn->query("ALTER TABLE `session_winners` ADD COLUMN `player_name` VARCHAR(100) NOT NULL DEFAULT ''");
      }
    }
  }
}

if (!function_exists('save_session_winners')) {
  /**
   * Save top N winners (default 3) for a session into session_winners.
   * Order: score DESC, total_ms ASC, earliest_correct_ms ASC, first_answered_at ASC
   */
  function save_session_winners(mysqli $conn, int $session_id, int $topN = 3): void {
    winners_ensure_schema($conn);

    // Pull top players with extra tie-breakers computed from answers
    $st = $conn->prepare("
      SELECT
        p.name AS player_name,
        COALESCE(p.score, 0)    AS score,
        COALESCE(p.total_ms, 0) AS total_ms,
        MIN(CASE WHEN a.is_correct = 1 THEN a.ms_from_start END) AS earliest_correct_ms,
        MIN(a.answered_at) AS first_answered_at
      FROM players p
      LEFT JOIN answers a
        ON a.session_id = p.session_id
       AND a.player_id  = p.id
      WHERE p.session_id = ?
      GROUP BY p.id, p.name, p.score, p.total_ms
      ORDER BY
        score DESC,              -- more correct first
        total_ms ASC,            -- faster overall among those tied on score
        earliest_correct_ms ASC, -- if still tied, whoever had the fastest single correct
        first_answered_at ASC    -- final fallback (earliest activity)
      LIMIT ?
    ");
    $st->bind_param('ii', $session_id, $topN);
    $st->execute();
    $rs = $st->get_result();
    $rows = [];
    while ($r = $rs->fetch_assoc()) $rows[] = $r;
    $st->close();

    // Replace winners for this session
    $del = $conn->prepare("DELETE FROM session_winners WHERE session_id = ?");
    $del->bind_param('i', $session_id);
    $del->execute();
    $del->close();

    if (!$rows) return;

    $ins = $conn->prepare("
      INSERT INTO session_winners (session_id, `rank`, player_name, score, total_ms, saved_at)
      VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $rank = 0;
    foreach ($rows as $r) {
      $rank++;
      $name  = mb_substr((string)$r['player_name'], 0, 100);
      $score = (int)$r['score'];
      $ms    = (int)$r['total_ms'];
      $ins->bind_param('iisii', $session_id, $rank, $name, $score, $ms);
      $ins->execute();
    }
    $ins->close();
  }
}

