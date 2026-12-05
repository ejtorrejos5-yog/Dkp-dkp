<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$userId = requireAuthUserId();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        // All open play players for this user
        $pStmt = $pdo->prepare("
            SELECT p.*,
                TIMESTAMPDIFF(MINUTE, p.queued_at, NOW()) AS wait_minutes
            FROM open_play_players p
            WHERE p.user_id = ?
            ORDER BY FIELD(p.status, 'waiting', 'playing', 'resting', 'checked_out'),
                     p.queued_at ASC, p.games_played ASC, p.id ASC
        ");
        $pStmt->execute([$userId]);
        $players = $pStmt->fetchAll(PDO::FETCH_ASSOC);

        // Active games
        $agStmt = $pdo->prepare("
            SELECT g.*,
                p1.name AS team1_p1_name,
                p2.name AS team1_p2_name,
                p3.name AS team2_p1_name,
                p4.name AS team2_p2_name,
                TIMESTAMPDIFF(MINUTE, g.started_at, NOW()) AS elapsed_minutes
            FROM open_play_games g
            LEFT JOIN open_play_players p1 ON g.team1_p1_id = p1.id
            LEFT JOIN open_play_players p2 ON g.team1_p2_id = p2.id
            LEFT JOIN open_play_players p3 ON g.team2_p1_id = p3.id
            LEFT JOIN open_play_players p4 ON g.team2_p2_id = p4.id
            WHERE g.user_id = ? AND g.status = 'in_progress'
            ORDER BY g.started_at ASC, g.id ASC
        ");
        $agStmt->execute([$userId]);
        $activeGames = $agStmt->fetchAll(PDO::FETCH_ASSOC);

        // Recent completed games (last 30)
        $rgStmt = $pdo->prepare("
            SELECT g.*,
                p1.name AS team1_p1_name,
                p2.name AS team1_p2_name,
                p3.name AS team2_p1_name,
                p4.name AS team2_p2_name
            FROM open_play_games g
            LEFT JOIN open_play_players p1 ON g.team1_p1_id = p1.id
            LEFT JOIN open_play_players p2 ON g.team1_p2_id = p2.id
            LEFT JOIN open_play_players p3 ON g.team2_p1_id = p3.id
            LEFT JOIN open_play_players p4 ON g.team2_p2_id = p4.id
            WHERE g.user_id = ? AND g.status = 'completed'
            ORDER BY g.ended_at DESC, g.id DESC
            LIMIT 30
        ");
        $rgStmt->execute([$userId]);
        $recentGames = $rgStmt->fetchAll(PDO::FETCH_ASSOC);

        // User's courts (with Open Play priority & active game status)
        $cStmt = $pdo->prepare("
            SELECT c.*, b.name AS bracket_name,
                opg.id AS active_op_id,
                opg.team1_p1_id, opg.team1_p2_id, opg.team2_p1_id, opg.team2_p2_id,
                p1.name AS op_t1_p1, p2.name AS op_t1_p2,
                p3.name AS op_t2_p1, p4.name AS op_t2_p2,
                TIMESTAMPDIFF(MINUTE, opg.started_at, NOW()) AS op_elapsed_minutes
            FROM courts c
            LEFT JOIN brackets b ON c.bracket_id = b.id
            LEFT JOIN open_play_games opg ON c.current_open_play_id = opg.id AND opg.status = 'in_progress'
            LEFT JOIN open_play_players p1 ON opg.team1_p1_id = p1.id
            LEFT JOIN open_play_players p2 ON opg.team1_p2_id = p2.id
            LEFT JOIN open_play_players p3 ON opg.team2_p1_id = p3.id
            LEFT JOIN open_play_players p4 ON opg.team2_p2_id = p4.id
            WHERE c.user_id = ?
            ORDER BY c.is_open_play DESC, c.name ASC, c.id ASC
        ");
        $cStmt->execute([$userId]);
        $courts = $cStmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'players'      => $players,
            'active_games' => $activeGames,
            'recent_games' => $recentGames,
            'courts'       => $courts
        ]);
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        if ($action === 'add_player') {
            $rawName = trim((string)($data['name'] ?? ''));
            $skill   = in_array($data['skill_level'] ?? 'open', ['open', 'beginner', 'intermediate', 'advanced'], true)
                ? $data['skill_level']
                : 'open';

            if ($rawName === '') {
                http_response_code(400);
                echo json_encode(['error' => 'Player name is required']);
                break;
            }

            // Support bulk adding multiple names separated by newlines or commas
            $names = preg_split('/[\r\n,]+/', $rawName);
            $added = 0;
            $ins = $pdo->prepare("INSERT INTO open_play_players (user_id, name, skill_level, status, queued_at) VALUES (?, ?, ?, 'waiting', NOW())");
            foreach ($names as $n) {
                $n = trim($n);
                if ($n === '') continue;
                $ins->execute([$userId, mb_substr($n, 0, 100), $skill]);
                $added++;
            }

            if ($added === 0) {
                http_response_code(400);
                echo json_encode(['error' => 'Please enter at least one valid player name']);
                break;
            }

            echo json_encode([
                'added'   => $added,
                'message' => $added === 1 ? 'Player added to Open Play queue!' : "$added players added to Open Play queue!"
            ]);
            break;
        }

        if ($action === 'auto_match') {
            $courtId   = !empty($data['court_id']) ? (int)$data['court_id'] : null;
            $courtName = trim((string)($data['court_name'] ?? ''));

            if ($courtId) {
                $cChk = $pdo->prepare("SELECT * FROM courts WHERE id = ? AND user_id = ? LIMIT 1");
                $cChk->execute([$courtId, $userId]);
                $cRow = $cChk->fetch(PDO::FETCH_ASSOC);
                if (!$cRow) { http_response_code(404); echo json_encode(['error' => 'Court not found']); break; }
                if (!empty($cRow['current_match_id']) || !empty($cRow['current_playoff_id']) || !empty($cRow['current_open_play_id'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'This court is currently in use.']);
                    break;
                }
                $courtName = 'Court ' . $cRow['name'];
            }
            if ($courtName === '') $courtName = 'Court 1';
            $skillFilter = $data['skill_level'] ?? '';

            $sql = "SELECT id, name FROM open_play_players WHERE user_id = ? AND status = 'waiting'";
            $params = [$userId];
            if ($skillFilter && in_array($skillFilter, ['beginner', 'intermediate', 'advanced', 'open'], true)) {
                $sql .= " AND skill_level = ?";
                $params[] = $skillFilter;
            }
            $sql .= " ORDER BY queued_at ASC, games_played ASC, id ASC LIMIT 4";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $picked = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($picked) < 4) {
                http_response_code(400);
                echo json_encode(['error' => 'Need at least 4 waiting players in queue to start a doubles game.']);
                break;
            }

            $ids = array_map(fn($r) => (int)$r['id'], $picked);
            $ins = $pdo->prepare("
                INSERT INTO open_play_games (user_id, court_id, court_name, team1_p1_id, team1_p2_id, team2_p1_id, team2_p2_id, status, started_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'in_progress', NOW())
            ");
            $ins->execute([$userId, $courtId, $courtName, $ids[0], $ids[1], $ids[2], $ids[3]]);
            $gameId = (int)$pdo->lastInsertId();

            if ($courtId) {
                $pdo->prepare("UPDATE courts SET current_open_play_id = ?, status = 'in_use' WHERE id = ? AND user_id = ?")
                    ->execute([$gameId, $courtId, $userId]);
            }

            $upd = $pdo->prepare("UPDATE open_play_players SET status = 'playing' WHERE user_id = ? AND id IN (?,?,?,?)");
            $upd->execute([$userId, $ids[0], $ids[1], $ids[2], $ids[3]]);

            echo json_encode([
                'id'      => $gameId,
                'message' => "Open Play game started on $courtName!"
            ]);
            break;
        }

        if ($action === 'start_game') {
            $courtId   = !empty($data['court_id']) ? (int)$data['court_id'] : null;
            $courtName = trim((string)($data['court_name'] ?? ''));

            if ($courtId) {
                $cChk = $pdo->prepare("SELECT * FROM courts WHERE id = ? AND user_id = ? LIMIT 1");
                $cChk->execute([$courtId, $userId]);
                $cRow = $cChk->fetch(PDO::FETCH_ASSOC);
                if (!$cRow) { http_response_code(404); echo json_encode(['error' => 'Court not found']); break; }
                if (!empty($cRow['current_match_id']) || !empty($cRow['current_playoff_id']) || !empty($cRow['current_open_play_id'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'This court is currently in use.']);
                    break;
                }
                $courtName = 'Court ' . $cRow['name'];
            }
            if ($courtName === '') $courtName = 'Court 1';
            $p1 = (int)($data['team1_p1_id'] ?? 0);
            $p2 = !empty($data['team1_p2_id']) ? (int)$data['team1_p2_id'] : null;
            $p3 = (int)($data['team2_p1_id'] ?? 0);
            $p4 = !empty($data['team2_p2_id']) ? (int)$data['team2_p2_id'] : null;

            $selectedIds = array_values(array_filter([$p1, $p2, $p3, $p4]));
            if (!$p1 || !$p3) {
                http_response_code(400);
                echo json_encode(['error' => 'Please select players for both Team 1 and Team 2.']);
                break;
            }
            if (count($selectedIds) !== count(array_unique($selectedIds))) {
                http_response_code(400);
                echo json_encode(['error' => 'Each player can only be selected once per game.']);
                break;
            }

            $ins = $pdo->prepare("
                INSERT INTO open_play_games (user_id, court_id, court_name, team1_p1_id, team1_p2_id, team2_p1_id, team2_p2_id, status, started_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'in_progress', NOW())
            ");
            $ins->execute([$userId, $courtId, $courtName, $p1, $p2, $p3, $p4]);
            $gameId = (int)$pdo->lastInsertId();

            if ($courtId) {
                $pdo->prepare("UPDATE courts SET current_open_play_id = ?, status = 'in_use' WHERE id = ? AND user_id = ?")
                    ->execute([$gameId, $courtId, $userId]);
            }

            $placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
            $upd = $pdo->prepare("UPDATE open_play_players SET status = 'playing' WHERE user_id = ? AND id IN ($placeholders)");
            $upd->execute(array_merge([$userId], $selectedIds));

            echo json_encode([
                'id'      => $gameId,
                'message' => "Open Play game started on $courtName!"
            ]);
            break;
        }

        if ($action === 'finish_game') {
            $gameId = (int)($data['game_id'] ?? 0);
            if (!$gameId) {
                http_response_code(400);
                echo json_encode(['error' => 'Game ID is required']);
                break;
            }
            $gStmt = $pdo->prepare("SELECT * FROM open_play_games WHERE id = ? AND user_id = ? LIMIT 1");
            $gStmt->execute([$gameId, $userId]);
            $game = $gStmt->fetch(PDO::FETCH_ASSOC);
            if (!$game) {
                http_response_code(404);
                echo json_encode(['error' => 'Game not found']);
                break;
            }

            $s1 = ($data['team1_score'] !== null && $data['team1_score'] !== '') ? (int)$data['team1_score'] : null;
            $s2 = ($data['team2_score'] !== null && $data['team2_score'] !== '') ? (int)$data['team2_score'] : null;

            $pdo->prepare("UPDATE open_play_games SET team1_score = ?, team2_score = ?, status = 'completed', ended_at = NOW() WHERE id = ? AND user_id = ?")
                ->execute([$s1, $s2, $gameId, $userId]);

            // Free the court if linked
            $pdo->prepare("UPDATE courts SET current_open_play_id = NULL, status = 'available' WHERE current_open_play_id = ? AND user_id = ?")
                ->execute([$gameId, $userId]);

            $t1Ids = array_values(array_filter([(int)$game['team1_p1_id'], (int)($game['team1_p2_id'] ?? 0)]));
            $t2Ids = array_values(array_filter([(int)$game['team2_p1_id'], (int)($game['team2_p2_id'] ?? 0)]));
            $allIds = array_merge($t1Ids, $t2Ids);

            if (!empty($allIds)) {
                $ph = implode(',', array_fill(0, count($allIds), '?'));
                $pdo->prepare("UPDATE open_play_players SET status = 'waiting', games_played = games_played + 1, queued_at = NOW() WHERE user_id = ? AND id IN ($ph)")
                    ->execute(array_merge([$userId], $allIds));
            }

            if ($s1 !== null && $s2 !== null && $s1 !== $s2) {
                $winIds = $s1 > $s2 ? $t1Ids : $t2Ids;
                if (!empty($winIds)) {
                    $ph = implode(',', array_fill(0, count($winIds), '?'));
                    $pdo->prepare("UPDATE open_play_players SET wins = wins + 1 WHERE user_id = ? AND id IN ($ph)")
                        ->execute(array_merge([$userId], $winIds));
                }
            }

            echo json_encode(['message' => 'Game finished! Players rotated back to the queue.']);
            break;
        }

        if ($action === 'cancel_game') {
            $gameId = (int)($data['game_id'] ?? 0);
            if (!$gameId) {
                http_response_code(400);
                echo json_encode(['error' => 'Game ID is required']);
                break;
            }
            $gStmt = $pdo->prepare("SELECT * FROM open_play_games WHERE id = ? AND user_id = ? AND status = 'in_progress' LIMIT 1");
            $gStmt->execute([$gameId, $userId]);
            $game = $gStmt->fetch(PDO::FETCH_ASSOC);
            if (!$game) {
                http_response_code(404);
                echo json_encode(['error' => 'Active game not found']);
                break;
            }

            $allIds = array_values(array_filter([
                (int)$game['team1_p1_id'],
                (int)($game['team1_p2_id'] ?? 0),
                (int)$game['team2_p1_id'],
                (int)($game['team2_p2_id'] ?? 0)
            ]));
            if (!empty($allIds)) {
                $ph = implode(',', array_fill(0, count($allIds), '?'));
                $pdo->prepare("UPDATE open_play_players SET status = 'waiting' WHERE user_id = ? AND id IN ($ph)")
                    ->execute(array_merge([$userId], $allIds));
            }
            $pdo->prepare("UPDATE courts SET current_open_play_id = NULL, status = 'available' WHERE current_open_play_id = ? AND user_id = ?")->execute([$gameId, $userId]);
            $pdo->prepare("DELETE FROM open_play_games WHERE id = ? AND user_id = ?")->execute([$gameId, $userId]);

            echo json_encode(['message' => 'Game cancelled. Players returned to queue.']);
            break;
        }

        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $id = (int)($data['id'] ?? 0);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'Player ID is required']);
            break;
        }

        if ($action === 'toggle_rest') {
            $cur = $pdo->prepare("SELECT status FROM open_play_players WHERE id = ? AND user_id = ? LIMIT 1");
            $cur->execute([$id, $userId]);
            $st = $cur->fetchColumn();
            if ($st === 'playing') {
                http_response_code(400);
                echo json_encode(['error' => 'Finish or cancel the active game first.']);
                break;
            }
            $next = ($st === 'resting') ? 'waiting' : 'resting';
            $pdo->prepare("UPDATE open_play_players SET status = ?, queued_at = CASE WHEN ? = 'waiting' THEN NOW() ELSE queued_at END WHERE id = ? AND user_id = ?")
                ->execute([$next, $next, $id, $userId]);
            echo json_encode(['message' => $next === 'resting' ? 'Player set to Resting.' : 'Player rejoined the queue!']);
            break;
        }

        if ($action === 'checkout') {
            $pdo->prepare("UPDATE open_play_players SET status = 'checked_out' WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
            echo json_encode(['message' => 'Player checked out from Open Play.']);
            break;
        }

        if ($action === 'rejoin') {
            $pdo->prepare("UPDATE open_play_players SET status = 'waiting', queued_at = NOW() WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
            echo json_encode(['message' => 'Player returned to Open Play queue!']);
            break;
        }

        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        if ($action === 'clear_session') {
            $pdo->prepare("UPDATE courts SET current_open_play_id = NULL, status = 'available' WHERE current_open_play_id IS NOT NULL AND user_id = ?")->execute([$userId]);
            $pdo->prepare("DELETE FROM open_play_games WHERE user_id = ?")->execute([$userId]);
            $pdo->prepare("DELETE FROM open_play_players WHERE user_id = ?")->execute([$userId]);
            echo json_encode(['message' => 'Open Play session cleared!']);
            break;
        }

        $id = (int)($data['id'] ?? 0);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'Player ID is required']);
            break;
        }
        $pdo->prepare("DELETE FROM open_play_players WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
        echo json_encode(['message' => 'Player removed from Open Play.']);
        break;
}
?>
