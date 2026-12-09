<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$method  = $_SERVER['REQUEST_METHOD'];
$action  = $_GET['action'] ?? '';
$body    = $method === 'POST' ? (json_decode(file_get_contents('php://input'), true) ?? []) : [];
$courtId = (int)($_GET['court'] ?? $body['court_id'] ?? 0);
$token   = trim((string)($_GET['token'] ?? $body['token'] ?? ''));

// Allow logged-in organizer/referee opening referee.php directly to list courts
if ($method === 'GET' && $action === 'list_courts') {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Please sign in as a Referee or scan a court QR code.']);
        exit;
    }
    $role = $_SESSION['role'] ?? 'organizer';
    if ($role === 'referee') {
        $orgId = !empty($_SESSION['organizer_id']) ? (int)$_SESSION['organizer_id'] : null;
        if ($orgId) {
            $cStmt = $pdo->prepare("
                SELECT c.id, c.name, c.status, c.is_open_play, c.referee_token, b.name AS bracket_name
                FROM courts c
                LEFT JOIN brackets b ON c.bracket_id = b.id
                WHERE c.user_id = ?
                ORDER BY FIELD(c.status, 'in_use', 'available', 'maintenance'), c.name ASC, c.id ASC
            ");
            $cStmt->execute([$orgId]);
        } else {
            $cStmt = $pdo->query("
                SELECT c.id, c.name, c.status, c.is_open_play, c.referee_token, b.name AS bracket_name
                FROM courts c
                LEFT JOIN brackets b ON c.bracket_id = b.id
                ORDER BY FIELD(c.status, 'in_use', 'available', 'maintenance'), c.name ASC, c.id ASC
            ");
        }
        echo json_encode(['courts' => $cStmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    $uid = (int)$_SESSION['user_id'];
    $cStmt = $pdo->prepare("
        SELECT c.id, c.name, c.status, c.is_open_play, c.referee_token, b.name AS bracket_name
        FROM courts c
        LEFT JOIN brackets b ON c.bracket_id = b.id
        WHERE c.user_id = ?
        ORDER BY FIELD(c.status, 'in_use', 'available', 'maintenance'), c.name ASC, c.id ASC
    ");
    $cStmt->execute([$uid]);
    echo json_encode(['courts' => $cStmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

if (!$courtId || $token === '') {
    http_response_code(401);
    echo json_encode(['error' => 'Missing court ID or referee token.']);
    exit;
}

function loadVerifiedCourt(PDO $pdo, int $courtId, string $token): ?array {
    $stmt = $pdo->prepare("
        SELECT c.*, b.name AS bracket_name
        FROM courts c
        LEFT JOIN brackets b ON c.bracket_id = b.id
        WHERE c.id = ? AND c.referee_token = ?
        LIMIT 1
    ");
    $stmt->execute([$courtId, $token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Find the next available pending round-robin match for this court (longest waiting teams first).
 * When $ignoreThisCourt is true (for Up-Next preview while a game is still running on this court),
 * teams currently playing on THIS court are treated as available once this game ends.
 */
function findNextRoundRobinMatch(PDO $pdo, array $court, bool $ignoreThisCourt = false, ?string $preferCategory = null): ?array {
    $userId = (int)$court['user_id'];
    $courtId = (int)$court['id'];
    $bracketId = !empty($court['bracket_id']) ? (int)$court['bracket_id'] : null;

    // Busy team IDs currently playing on OTHER courts (or all courts when assigning)
    $busyIds = [];
    if ($ignoreThisCourt) {
        $b1 = $pdo->prepare("SELECT team1_id, team2_id FROM matches WHERE user_id = ? AND status = 'in_progress' AND (court_id IS NULL OR court_id != ?)");
        $b1->execute([$userId, $courtId]);
        $b2 = $pdo->prepare("SELECT team1_id, team2_id FROM playoffs WHERE user_id = ? AND status = 'in_progress' AND (court_id IS NULL OR court_id != ?)");
        $b2->execute([$userId, $courtId]);
    } else {
        $b1 = $pdo->prepare("SELECT team1_id, team2_id FROM matches WHERE user_id = ? AND status = 'in_progress'");
        $b1->execute([$userId]);
        $b2 = $pdo->prepare("SELECT team1_id, team2_id FROM playoffs WHERE user_id = ? AND status = 'in_progress'");
        $b2->execute([$userId]);
    }
    foreach ($b1->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $busyIds[(int)$r['team1_id']] = true;
        $busyIds[(int)$r['team2_id']] = true;
    }
    foreach ($b2->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if ($r['team1_id']) $busyIds[(int)$r['team1_id']] = true;
        if ($r['team2_id']) $busyIds[(int)$r['team2_id']] = true;
    }

    // Team wait times (minutes since last completed match or registration)
    $tStmt = $pdo->prepare("
        SELECT t.id,
            TIMESTAMPDIFF(MINUTE,
                COALESCE(
                    (SELECT MAX(m2.played_at) FROM matches m2 WHERE m2.user_id = t.user_id AND (m2.team1_id = t.id OR m2.team2_id = t.id) AND m2.status = 'completed'),
                    t.created_at
                ),
                NOW()
            ) AS wait_minutes
        FROM teams t
        WHERE t.user_id = ? AND t.is_checked_in = 1 AND t.is_checked_out = 0
    ");
    $tStmt->execute([$userId]);
    $waitMap = [];
    foreach ($tStmt->fetchAll(PDO::FETCH_ASSOC) as $tr) {
        $waitMap[(int)$tr['id']] = max(0, (int)$tr['wait_minutes']);
    }

    $sql = "
        SELECT m.id, m.bracket_id, m.category, m.team1_id, m.team2_id,
            b.name AS bracket_name,
            CONCAT(t1.player1, ' / ', t1.player2) AS team1_name,
            CONCAT(t2.player1, ' / ', t2.player2) AS team2_name
        FROM matches m
        JOIN teams t1 ON m.team1_id = t1.id
        JOIN teams t2 ON m.team2_id = t2.id
        JOIN brackets b ON m.bracket_id = b.id
        WHERE m.user_id = ? AND m.status = 'pending'
          AND t1.is_checked_in = 1 AND t2.is_checked_in = 1
          AND t1.is_checked_out = 0 AND t2.is_checked_out = 0
    ";
    $params = [$userId];
    if ($bracketId) {
        $sql .= " AND m.bracket_id = ?";
        $params[] = $bracketId;
    }

    $mStmt = $pdo->prepare($sql);
    $mStmt->execute($params);
    $candidates = [];
    foreach ($mStmt->fetchAll(PDO::FETCH_ASSOC) as $pm) {
        $t1 = (int)$pm['team1_id'];
        $t2 = (int)$pm['team2_id'];
        if (isset($busyIds[$t1]) || isset($busyIds[$t2])) continue;
        $w1 = $waitMap[$t1] ?? 0;
        $w2 = $waitMap[$t2] ?? 0;
        $pm['max_wait'] = max($w1, $w2);
        $pm['total_wait'] = $w1 + $w2;
        $candidates[] = $pm;
    }

    if (empty($candidates)) return null;
    usort($candidates, function($a, $b) use ($preferCategory) {
        if ($preferCategory) {
            $aSame = ($a['category'] === $preferCategory) ? 1 : 0;
            $bSame = ($b['category'] === $preferCategory) ? 1 : 0;
            if ($aSame !== $bSame) return $bSame <=> $aSame;
        }
        if ($a['max_wait'] !== $b['max_wait']) return $b['max_wait'] <=> $a['max_wait'];
        if ($a['total_wait'] !== $b['total_wait']) return $b['total_wait'] <=> $a['total_wait'];
        return $a['id'] <=> $b['id'];
    });
    return $candidates[0];
}

/**
 * Find next 4 waiting Open Play players for an Open Play court.
 */
function findNextOpenPlayGroup(PDO $pdo, int $userId): ?array {
    $stmt = $pdo->prepare("
        SELECT id, name, skill_level, games_played
        FROM open_play_players
        WHERE user_id = ? AND status = 'waiting'
        ORDER BY queued_at ASC, games_played ASC, id ASC
        LIMIT 4
    ");
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) < 4) return null;
    return [
        'type'       => 'open_play',
        'players'    => $rows,
        'team1_name' => $rows[0]['name'] . ' / ' . $rows[1]['name'],
        'team2_name' => $rows[2]['name'] . ' / ' . $rows[3]['name']
    ];
}

/**
 * Auto-assign the Up-Next match/players onto this court.
 */
function autoAssignNextOnCourt(PDO $pdo, array $court): ?string {
    $userId  = (int)$court['user_id'];
    $courtId = (int)$court['id'];

    if (!empty($court['is_open_play'])) {
        $next = findNextOpenPlayGroup($pdo, $userId);
        if (!$next) return null;
        $ids = array_map(fn($p) => (int)$p['id'], $next['players']);
        $courtName = 'Court ' . $court['name'];

        $ins = $pdo->prepare("
            INSERT INTO open_play_games (user_id, court_id, court_name, team1_p1_id, team1_p2_id, team2_p1_id, team2_p2_id, status, started_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'in_progress', NOW())
        ");
        $ins->execute([$userId, $courtId, $courtName, $ids[0], $ids[1], $ids[2], $ids[3]]);
        $gameId = (int)$pdo->lastInsertId();

        $pdo->prepare("UPDATE courts SET current_open_play_id = ?, current_match_id = NULL, current_playoff_id = NULL, status = 'in_use' WHERE id = ? AND user_id = ?")
            ->execute([$gameId, $courtId, $userId]);
        $pdo->prepare("UPDATE open_play_players SET status = 'playing' WHERE user_id = ? AND id IN (?,?,?,?)")
            ->execute([$userId, $ids[0], $ids[1], $ids[2], $ids[3]]);

        return $next['team1_name'] . ' vs ' . $next['team2_name'];
    }

    $nextMatch = findNextRoundRobinMatch($pdo, $court);
    if (!$nextMatch) return null;

    $pdo->prepare("UPDATE matches SET status = 'in_progress', court_id = ? WHERE id = ? AND user_id = ?")
        ->execute([$courtId, (int)$nextMatch['id'], $userId]);
    $pdo->prepare("UPDATE courts SET current_match_id = ?, current_playoff_id = NULL, current_open_play_id = NULL, status = 'in_use' WHERE id = ? AND user_id = ?")
        ->execute([(int)$nextMatch['id'], $courtId, $userId]);

    return $nextMatch['team1_name'] . ' vs ' . $nextMatch['team2_name'];
}

/**
 * Build full state payload for referee.php
 */
function buildRefereeState(PDO $pdo, array $court): array {
    $userId = (int)$court['user_id'];
    $isCourtPlaying = (($court['status'] ?? '') === 'in_use');
    $active = null;

    if ($isCourtPlaying && !empty($court['current_open_play_id'])) {
        $stmt = $pdo->prepare("
            SELECT g.*,
                p1.name AS t1_p1, p2.name AS t1_p2,
                p3.name AS t2_p1, p4.name AS t2_p2
            FROM open_play_games g
            LEFT JOIN open_play_players p1 ON g.team1_p1_id = p1.id
            LEFT JOIN open_play_players p2 ON g.team1_p2_id = p2.id
            LEFT JOIN open_play_players p3 ON g.team2_p1_id = p3.id
            LEFT JOIN open_play_players p4 ON g.team2_p2_id = p4.id
            WHERE g.id = ? AND g.status = 'in_progress'
            LIMIT 1
        ");
        $stmt->execute([(int)$court['current_open_play_id']]);
        if ($g = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $active = [
                'type'        => 'open_play',
                'id'          => (int)$g['id'],
                'label'       => 'OPEN PLAY',
                'team1_name'  => $g['t1_p2'] ? ($g['t1_p1'] . ' / ' . $g['t1_p2']) : ($g['t1_p1'] ?: 'Team 1'),
                'team2_name'  => $g['t2_p2'] ? ($g['t2_p1'] . ' / ' . $g['t2_p2']) : ($g['t2_p1'] ?: 'Team 2'),
                'team1_score' => $g['team1_score'] !== null ? (int)$g['team1_score'] : 0,
                'team2_score' => $g['team2_score'] !== null ? (int)$g['team2_score'] : 0,
            ];
        }
    } elseif ($isCourtPlaying && !empty($court['current_playoff_id'])) {
        $stmt = $pdo->prepare("
            SELECT p.*,
                CONCAT(t1.player1, ' / ', t1.player2) AS team1_name,
                CONCAT(t2.player1, ' / ', t2.player2) AS team2_name
            FROM playoffs p
            LEFT JOIN teams t1 ON p.team1_id = t1.id
            LEFT JOIN teams t2 ON p.team2_id = t2.id
            WHERE p.id = ? AND p.status = 'in_progress'
            LIMIT 1
        ");
        $stmt->execute([(int)$court['current_playoff_id']]);
        if ($p = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $active = [
                'type'        => 'playoff',
                'id'          => (int)$p['id'],
                'label'       => strtoupper(str_replace('_', ' ', $p['round'])) . ' #' . $p['match_number'],
                'team1_name'  => $p['team1_name'] ?: 'Team 1',
                'team2_name'  => $p['team2_name'] ?: 'Team 2',
                'team1_score' => $p['team1_score'] !== null ? (int)$p['team1_score'] : 0,
                'team2_score' => $p['team2_score'] !== null ? (int)$p['team2_score'] : 0,
            ];
        }
    } elseif ($isCourtPlaying && !empty($court['current_match_id'])) {
        $stmt = $pdo->prepare("
            SELECT m.*, b.name AS bracket_name,
                CONCAT(t1.player1, ' / ', t1.player2) AS team1_name,
                CONCAT(t2.player1, ' / ', t2.player2) AS team2_name
            FROM matches m
            JOIN teams t1 ON m.team1_id = t1.id
            JOIN teams t2 ON m.team2_id = t2.id
            JOIN brackets b ON m.bracket_id = b.id
            WHERE m.id = ? AND m.status = 'in_progress'
            LIMIT 1
        ");
        $stmt->execute([(int)$court['current_match_id']]);
        if ($m = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $active = [
                'type'        => 'round_robin',
                'id'          => (int)$m['id'],
                'label'       => 'BRACKET ' . $m['bracket_name'],
                'team1_name'  => $m['team1_name'],
                'team2_name'  => $m['team2_name'],
                'team1_score' => $m['team1_score'] !== null ? (int)$m['team1_score'] : 0,
                'team2_score' => $m['team2_score'] !== null ? (int)$m['team2_score'] : 0,
            ];
        }
    }

    // Preview Up Next (ignore teams currently on THIS court so we preview who plays right after this match)
    $upNext = null;
    if (!empty($court['is_open_play'])) {
        $g = findNextOpenPlayGroup($pdo, $userId);
        if ($g) {
            $upNext = ['label' => 'Open Play Queue', 'team1_name' => $g['team1_name'], 'team2_name' => $g['team2_name']];
        }
    } else {
        $m = findNextRoundRobinMatch($pdo, $court, $active !== null);
        if ($m) {
            $upNext = ['label' => 'Bracket ' . $m['bracket_name'], 'team1_name' => $m['team1_name'], 'team2_name' => $m['team2_name']];
        }
    }

    // List all courts for this organizer so referee can switch courts from the dropdown
    $allCStmt = $pdo->prepare("
        SELECT c.id, c.name, c.status, c.is_open_play, c.referee_token, b.name AS bracket_name
        FROM courts c
        LEFT JOIN brackets b ON c.bracket_id = b.id
        WHERE c.user_id = ?
        ORDER BY c.name ASC, c.id ASC
    ");
    $allCStmt->execute([$userId]);
    $availableCourts = $allCStmt->fetchAll(PDO::FETCH_ASSOC);

    return [
        'court' => [
            'id'           => (int)$court['id'],
            'name'         => $court['name'],
            'bracket_name' => $court['bracket_name'],
            'is_open_play' => !empty($court['is_open_play']),
            'status'       => $court['status'],
        ],
        'available_courts' => $availableCourts,
        'scoring_locked'   => ($active === null),
        'active_match'     => $active,
        'up_next'          => $upNext,
    ];
}

$court = loadVerifiedCourt($pdo, $courtId, $token);
if (!$court) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid court link or expired referee token.']);
    exit;
}

if ($method === 'GET') {
    echo json_encode(buildRefereeState($pdo, $court));
    exit;
}

if ($method === 'POST') {
    $userId = (int)$court['user_id'];

    // Live score update while playing (only allowed when court is actively playing)
    if ($action === 'live_score') {
        if (($court['status'] ?? '') !== 'in_use') {
            http_response_code(400);
            echo json_encode(['error' => 'Scoring is locked. Court is not currently playing.']);
            exit;
        }
        $type = $body['type'] ?? '';
        $id   = (int)($body['match_id'] ?? 0);
        $s1   = max(0, (int)($body['team1_score'] ?? 0));
        $s2   = max(0, (int)($body['team2_score'] ?? 0));

        if ($type === 'round_robin' && (int)$court['current_match_id'] === $id) {
            $pdo->prepare("UPDATE matches SET team1_score = ?, team2_score = ? WHERE id = ? AND user_id = ? AND status = 'in_progress'")
                ->execute([$s1, $s2, $id, $userId]);
        } elseif ($type === 'playoff' && (int)$court['current_playoff_id'] === $id) {
            $pdo->prepare("UPDATE playoffs SET team1_score = ?, team2_score = ? WHERE id = ? AND user_id = ? AND status = 'in_progress'")
                ->execute([$s1, $s2, $id, $userId]);
        } elseif ($type === 'open_play' && (int)$court['current_open_play_id'] === $id) {
            $pdo->prepare("UPDATE open_play_games SET team1_score = ?, team2_score = ? WHERE id = ? AND user_id = ? AND status = 'in_progress'")
                ->execute([$s1, $s2, $id, $userId]);
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    // Submit final score and free the court (organizer starts the next match from dashboard)
    if ($action === 'submit_score') {
        if (($court['status'] ?? '') !== 'in_use') {
            http_response_code(400);
            echo json_encode(['error' => 'Cannot submit score. This court is not currently playing.']);
            exit;
        }
        $type = $body['type'] ?? '';
        $id   = (int)($body['match_id'] ?? 0);
        $s1   = max(0, (int)($body['team1_score'] ?? 0));
        $s2   = max(0, (int)($body['team2_score'] ?? 0));

        if ($type === 'round_robin') {
            if ((int)$court['current_match_id'] !== $id) {
                http_response_code(400);
                echo json_encode(['error' => 'This match is no longer active on this court.']);
                exit;
            }
            $pdo->prepare("UPDATE matches SET team1_score = ?, team2_score = ?, court_id = ?, status = 'completed', played_at = NOW() WHERE id = ? AND user_id = ?")
                ->execute([$s1, $s2, $courtId, $id, $userId]);
            $pdo->prepare("UPDATE courts SET current_match_id = NULL, status = 'available' WHERE id = ? AND user_id = ?")
                ->execute([$courtId, $userId]);

        } elseif ($type === 'playoff') {
            if ((int)$court['current_playoff_id'] !== $id) {
                http_response_code(400);
                echo json_encode(['error' => 'This playoff match is no longer active on this court.']);
                exit;
            }
            if ($s1 === $s2) {
                http_response_code(400);
                echo json_encode(['error' => 'Playoff matches cannot end in a draw.']);
                exit;
            }
            $pStmt = $pdo->prepare("SELECT * FROM playoffs WHERE id = ? AND user_id = ? LIMIT 1");
            $pStmt->execute([$id, $userId]);
            $pm = $pStmt->fetch(PDO::FETCH_ASSOC);
            if (!$pm) { http_response_code(404); echo json_encode(['error' => 'Playoff match not found']); exit; }

            $winnerId = $s1 > $s2 ? (int)$pm['team1_id'] : (int)$pm['team2_id'];
            $loserId  = $s1 > $s2 ? (int)$pm['team2_id'] : (int)$pm['team1_id'];

            $pdo->prepare("UPDATE playoffs SET team1_score = ?, team2_score = ?, winner_team_id = ?, court_id = ?, status = 'completed', played_at = NOW() WHERE id = ? AND user_id = ?")
                ->execute([$s1, $s2, $winnerId, $courtId, $id, $userId]);

            // Advance winner / loser to next playoff round
            $cat = $pm['category'];
            $mNum = (int)$pm['match_number'];
            if ($pm['round'] === 'round_of_16') {
                $targetQf = (int)ceil($mNum / 2);
                $col = ($mNum % 2 === 1) ? 'team1_id' : 'team2_id';
                $pdo->prepare("UPDATE playoffs SET $col = ? WHERE user_id = ? AND category = ? AND round = 'quarterfinals' AND match_number = ?")
                    ->execute([$winnerId, $userId, $cat, $targetQf]);
            } elseif ($pm['round'] === 'quarterfinals') {
                $targetSf = ($mNum <= 2) ? 1 : 2;
                $col = ($mNum % 2 === 1) ? 'team1_id' : 'team2_id';
                $pdo->prepare("UPDATE playoffs SET $col = ? WHERE user_id = ? AND category = ? AND round = 'semifinals' AND match_number = ?")
                    ->execute([$winnerId, $userId, $cat, $targetSf]);
            } elseif ($pm['round'] === 'semifinals') {
                $col = ($mNum === 1) ? 'team1_id' : 'team2_id';
                $pdo->prepare("UPDATE playoffs SET $col = ? WHERE user_id = ? AND category = ? AND round = 'finals' AND match_number = 1")
                    ->execute([$winnerId, $userId, $cat]);
                $pdo->prepare("UPDATE playoffs SET $col = ? WHERE user_id = ? AND category = ? AND round = 'third_place' AND match_number = 1")
                    ->execute([$loserId, $userId, $cat]);
            }

            $pdo->prepare("UPDATE courts SET current_playoff_id = NULL, status = 'available' WHERE id = ? AND user_id = ?")
                ->execute([$courtId, $userId]);

        } elseif ($type === 'open_play') {
            if ((int)$court['current_open_play_id'] !== $id) {
                http_response_code(400);
                echo json_encode(['error' => 'This Open Play game is no longer active on this court.']);
                exit;
            }
            $gStmt = $pdo->prepare("SELECT * FROM open_play_games WHERE id = ? AND user_id = ? LIMIT 1");
            $gStmt->execute([$id, $userId]);
            $game = $gStmt->fetch(PDO::FETCH_ASSOC);
            if (!$game) { http_response_code(404); echo json_encode(['error' => 'Open Play game not found']); exit; }

            $pdo->prepare("UPDATE open_play_games SET team1_score = ?, team2_score = ?, status = 'completed', ended_at = NOW() WHERE id = ? AND user_id = ?")
                ->execute([$s1, $s2, $id, $userId]);
            $pdo->prepare("UPDATE courts SET current_open_play_id = NULL, status = 'available' WHERE id = ? AND user_id = ?")
                ->execute([$courtId, $userId]);

            $t1Ids = array_values(array_filter([(int)$game['team1_p1_id'], (int)($game['team1_p2_id'] ?? 0)]));
            $t2Ids = array_values(array_filter([(int)$game['team2_p1_id'], (int)($game['team2_p2_id'] ?? 0)]));
            $allIds = array_merge($t1Ids, $t2Ids);
            if (!empty($allIds)) {
                $ph = implode(',', array_fill(0, count($allIds), '?'));
                $pdo->prepare("UPDATE open_play_players SET status = 'waiting', games_played = games_played + 1, queued_at = NOW() WHERE user_id = ? AND id IN ($ph)")
                    ->execute(array_merge([$userId], $allIds));
            }
            if ($s1 !== $s2) {
                $winIds = $s1 > $s2 ? $t1Ids : $t2Ids;
                if (!empty($winIds)) {
                    $ph = implode(',', array_fill(0, count($winIds), '?'));
                    $pdo->prepare("UPDATE open_play_players SET wins = wins + 1 WHERE user_id = ? AND id IN ($ph)")
                        ->execute(array_merge([$userId], $winIds));
                }
            }
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid match type.']);
            exit;
        }

        $finalCourt = loadVerifiedCourt($pdo, $courtId, $token);

        echo json_encode([
            'message'      => 'Score submitted! Court is now available for the next match.',
            'next_started' => false,
            'next_label'   => null,
            'state'        => buildRefereeState($pdo, $finalCourt)
        ]);
        exit;
    }
}

http_response_code(400);
echo json_encode(['error' => 'Invalid request']);
?>
