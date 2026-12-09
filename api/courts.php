<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$userId = requireAuthUserId();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {

    case 'GET':
        if ($action === 'pending_matches') {
            $bracketId = $_GET['bracket_id'] ?? null;
            if (!$bracketId) { http_response_code(400); echo json_encode(['error' => 'bracket_id is required']); break; }
            $stmt = $pdo->prepare("
                SELECT m.id, m.bracket_id,
                    CONCAT(t1.player1, ' / ', t1.player2) AS team1_name,
                    CONCAT(t2.player1, ' / ', t2.player2) AS team2_name,
                    b.name AS bracket_name
                FROM matches m
                JOIN teams t1 ON m.team1_id = t1.id
                JOIN teams t2 ON m.team2_id = t2.id
                JOIN brackets b ON m.bracket_id = b.id
                WHERE m.user_id = ? AND m.bracket_id = ? AND m.status = 'pending'
                ORDER BY m.id
            ");
            $stmt->execute([$userId, $bracketId]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;
        }

        if ($action === 'court_history') {
            $courtId = $_GET['court_id'] ?? null;
            if (!$courtId) { http_response_code(400); echo json_encode(['error' => 'court_id is required']); break; }
            $stmt = $pdo->prepare("
                SELECT m.*,
                    CONCAT(t1.player1, ' / ', t1.player2) AS team1_name,
                    CONCAT(t2.player1, ' / ', t2.player2) AS team2_name,
                    b.name AS bracket_name
                FROM matches m
                JOIN teams t1 ON m.team1_id = t1.id
                JOIN teams t2 ON m.team2_id = t2.id
                JOIN brackets b ON m.bracket_id = b.id
                WHERE m.user_id = ? AND m.court_id = ? AND m.status = 'completed'
                ORDER BY m.played_at DESC, m.id DESC
            ");
            $stmt->execute([$userId, $courtId]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;
        }

        $stmt = $pdo->prepare("
            SELECT
                c.*,
                b.name AS bracket_name,
                m.id AS current_match_id,
                m.status AS match_status,
                m.team1_score AS active_score1,
                m.team2_score AS active_score2,
                CONCAT(t1.player1, ' / ', t1.player2) AS active_team1,
                CONCAT(t2.player1, ' / ', t2.player2) AS active_team2,
                p.id AS active_playoff_id,
                p.round AS active_playoff_round,
                p.match_number AS active_playoff_num,
                p.team1_score AS active_playoff_score1,
                p.team2_score AS active_playoff_score2,
                CONCAT(pt1.player1, ' / ', pt1.player2) AS active_playoff_team1,
                CONCAT(pt2.player1, ' / ', pt2.player2) AS active_playoff_team2,
                opg.id AS active_open_play_id,
                opg.team1_score AS active_op_score1,
                opg.team2_score AS active_op_score2,
                CASE WHEN op2.id IS NOT NULL THEN CONCAT(op1.name, ' / ', op2.name) ELSE op1.name END AS active_op_team1,
                CASE WHEN op4.id IS NOT NULL THEN CONCAT(op3.name, ' / ', op4.name) ELSE op3.name END AS active_op_team2,
                pm.id AS active_prepared_match_id,
                pm.team1_id AS prepared_team1_id,
                pm.team2_id AS prepared_team2_id,
                CONCAT(pmt1.player1, ' / ', pmt1.player2) AS prepared_team1,
                CONCAT(pmt2.player1, ' / ', pmt2.player2) AS prepared_team2,
                pmb.name AS prepared_bracket_name,
                (SELECT CONCAT(lt1.player1, ' / ', lt1.player2) FROM matches lm JOIN teams lt1 ON lm.team1_id = lt1.id WHERE lm.user_id = c.user_id AND lm.court_id = c.id AND lm.status = 'completed' ORDER BY lm.played_at DESC, lm.id DESC LIMIT 1) AS last_team1,
                (SELECT CONCAT(lt2.player1, ' / ', lt2.player2) FROM matches lm JOIN teams lt2 ON lm.team2_id = lt2.id WHERE lm.user_id = c.user_id AND lm.court_id = c.id AND lm.status = 'completed' ORDER BY lm.played_at DESC, lm.id DESC LIMIT 1) AS last_team2,
                (SELECT team1_score FROM matches lm WHERE lm.user_id = c.user_id AND lm.court_id = c.id AND lm.status = 'completed' ORDER BY lm.played_at DESC, lm.id DESC LIMIT 1) AS last_score1,
                (SELECT team2_score FROM matches lm WHERE lm.user_id = c.user_id AND lm.court_id = c.id AND lm.status = 'completed' ORDER BY lm.played_at DESC, lm.id DESC LIMIT 1) AS last_score2,
                (SELECT lb.name FROM matches lm JOIN brackets lb ON lm.bracket_id = lb.id WHERE lm.user_id = c.user_id AND lm.court_id = c.id AND lm.status = 'completed' ORDER BY lm.played_at DESC, lm.id DESC LIMIT 1) AS last_bracket_name,
                (SELECT played_at FROM matches lm WHERE lm.user_id = c.user_id AND lm.court_id = c.id AND lm.status = 'completed' ORDER BY lm.played_at DESC, lm.id DESC LIMIT 1) AS last_played_at
            FROM courts c
            LEFT JOIN brackets b ON c.bracket_id = b.id
            LEFT JOIN matches m ON c.current_match_id = m.id
            LEFT JOIN teams t1 ON m.team1_id = t1.id
            LEFT JOIN teams t2 ON m.team2_id = t2.id
            LEFT JOIN playoffs p ON c.current_playoff_id = p.id
            LEFT JOIN teams pt1 ON p.team1_id = pt1.id
            LEFT JOIN teams pt2 ON p.team2_id = pt2.id
            LEFT JOIN open_play_games opg ON c.current_open_play_id = opg.id AND opg.status = 'in_progress'
            LEFT JOIN open_play_players op1 ON opg.team1_p1_id = op1.id
            LEFT JOIN open_play_players op2 ON opg.team1_p2_id = op2.id
            LEFT JOIN open_play_players op3 ON opg.team2_p1_id = op3.id
            LEFT JOIN open_play_players op4 ON opg.team2_p2_id = op4.id
            LEFT JOIN matches pm ON c.prepared_match_id = pm.id AND pm.status = 'pending'
            LEFT JOIN teams pmt1 ON pm.team1_id = pmt1.id
            LEFT JOIN teams pmt2 ON pm.team2_id = pmt2.id
            LEFT JOIN brackets pmb ON pm.bracket_id = pmb.id
            WHERE c.user_id = ?
            ORDER BY c.name
        ");
        $stmt->execute([$userId]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);

        if ($action === 'quick_start_match') {
            $courtId  = (int)($data['court_id'] ?? 0);
            $team1Id  = (int)($data['team1_id'] ?? 0);
            $team2Id  = (int)($data['team2_id'] ?? 0);
            $category = !empty($data['category']) ? $data['category'] : 'mens_doubles';

            if (!$courtId || !$team1Id || !$team2Id) {
                http_response_code(400);
                echo json_encode(['error' => 'Court, Team 1, and Opponent (Team 2) are required.']);
                break;
            }
            if ($team1Id === $team2Id) {
                http_response_code(400);
                echo json_encode(['error' => 'A team cannot play against itself.']);
                break;
            }

            $cStmt = $pdo->prepare("SELECT * FROM courts WHERE id = ? AND user_id = ? LIMIT 1");
            $cStmt->execute([$courtId, $userId]);
            $court = $cStmt->fetch(PDO::FETCH_ASSOC);
            if (!$court) { http_response_code(404); echo json_encode(['error' => 'Court not found.']); break; }
            if (!empty($court['is_open_play'])) {
                http_response_code(400);
                echo json_encode(['error' => 'This court is reserved for Open Play.']);
                break;
            }
            if (!empty($court['current_match_id']) || !empty($court['current_playoff_id']) || !empty($court['current_open_play_id']) || $court['status'] !== 'available') {
                http_response_code(400);
                echo json_encode(['error' => 'Selected court is currently busy or unavailable.']);
                break;
            }

            $tStmt = $pdo->prepare("SELECT * FROM teams WHERE id IN (?, ?) AND user_id = ? AND is_checked_in = 1 AND is_checked_out = 0");
            $tStmt->execute([$team1Id, $team2Id, $userId]);
            $tRows = $tStmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($tRows) < 2) {
                http_response_code(400);
                echo json_encode(['error' => 'Both teams must be checked in and active.']);
                break;
            }
            $bracketId = (int)$tRows[0]['bracket_id'];
            if ((int)$tRows[1]['bracket_id'] !== $bracketId) {
                http_response_code(400);
                echo json_encode(['error' => 'Both teams must belong to the same bracket.']);
                break;
            }
            if (!empty($court['bracket_id']) && (int)$court['bracket_id'] !== $bracketId) {
                $bNameStmt = $pdo->prepare("SELECT name FROM brackets WHERE id = ?");
                $bNameStmt->execute([$court['bracket_id']]);
                $bName = $bNameStmt->fetchColumn();
                http_response_code(400);
                echo json_encode(['error' => "Access denied! This court is exclusively reserved for Bracket $bName."]);
                break;
            }

            // Check if either team is already playing on another court
            $busyChk = $pdo->prepare("
                SELECT COUNT(*) FROM matches
                WHERE user_id = ? AND status = 'in_progress'
                  AND (team1_id IN (?, ?) OR team2_id IN (?, ?))
            ");
            $busyChk->execute([$userId, $team1Id, $team2Id, $team1Id, $team2Id]);
            if ((int)$busyChk->fetchColumn() > 0) {
                http_response_code(400);
                echo json_encode(['error' => 'One of the selected teams is already playing on another court.']);
                break;
            }

            // Reuse existing pending match between these 2 teams if available, else create one
            $findM = $pdo->prepare("
                SELECT id FROM matches
                WHERE user_id = ? AND bracket_id = ? AND category = ? AND status = 'pending'
                  AND ((team1_id = ? AND team2_id = ?) OR (team1_id = ? AND team2_id = ?))
                ORDER BY id ASC LIMIT 1
            ");
            $findM->execute([$userId, $bracketId, $category, $team1Id, $team2Id, $team2Id, $team1Id]);
            $matchId = (int)($findM->fetchColumn() ?: 0);

            if (!$matchId) {
                $insM = $pdo->prepare("INSERT INTO matches (user_id, bracket_id, court_id, team1_id, team2_id, category, status) VALUES (?, ?, ?, ?, ?, ?, 'in_progress')");
                $insM->execute([$userId, $bracketId, $courtId, $team1Id, $team2Id, $category]);
                $matchId = (int)$pdo->lastInsertId();
            } else {
                $pdo->prepare("UPDATE matches SET status = 'in_progress', court_id = ? WHERE id = ? AND user_id = ?")
                    ->execute([$courtId, $matchId, $userId]);
            }

            $pdo->prepare("UPDATE courts SET current_match_id = ?, current_playoff_id = NULL, current_open_play_id = NULL, prepared_match_id = CASE WHEN prepared_match_id = ? THEN NULL ELSE prepared_match_id END, status = 'in_use' WHERE id = ? AND user_id = ?")
                ->execute([$matchId, $matchId, $courtId, $userId]);

            echo json_encode([
                'match_id' => $matchId,
                'message'  => "Match started on Court {$court['name']}!"
            ]);
            break;
        }

        if ($action === 'prepare_match') {
            $courtId  = (int)($data['court_id'] ?? 0);
            $team1Id  = (int)($data['team1_id'] ?? 0);
            $team2Id  = (int)($data['team2_id'] ?? 0);
            $category = !empty($data['category']) ? $data['category'] : 'mens_doubles';

            if (!$courtId || !$team1Id || !$team2Id) {
                http_response_code(400);
                echo json_encode(['error' => 'Court, Team 1, and Opponent (Team 2) are required.']);
                break;
            }
            if ($team1Id === $team2Id) {
                http_response_code(400);
                echo json_encode(['error' => 'A team cannot play against itself.']);
                break;
            }

            $cStmt = $pdo->prepare("SELECT * FROM courts WHERE id = ? AND user_id = ? LIMIT 1");
            $cStmt->execute([$courtId, $userId]);
            $court = $cStmt->fetch(PDO::FETCH_ASSOC);
            if (!$court) { http_response_code(404); echo json_encode(['error' => 'Court not found.']); break; }
            if (!empty($court['is_open_play'])) {
                http_response_code(400);
                echo json_encode(['error' => 'This court is reserved for Open Play.']);
                break;
            }

            $tStmt = $pdo->prepare("SELECT * FROM teams WHERE id IN (?, ?) AND user_id = ? AND is_checked_in = 1 AND is_checked_out = 0");
            $tStmt->execute([$team1Id, $team2Id, $userId]);
            $tRows = $tStmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($tRows) < 2) {
                http_response_code(400);
                echo json_encode(['error' => 'Both teams must be checked in and active.']);
                break;
            }
            $bracketId = (int)$tRows[0]['bracket_id'];
            if ((int)$tRows[1]['bracket_id'] !== $bracketId) {
                http_response_code(400);
                echo json_encode(['error' => 'Both teams must belong to the same bracket.']);
                break;
            }
            if (!empty($court['bracket_id']) && (int)$court['bracket_id'] !== $bracketId) {
                $bNameStmt = $pdo->prepare("SELECT name FROM brackets WHERE id = ?");
                $bNameStmt->execute([$court['bracket_id']]);
                $bName = $bNameStmt->fetchColumn();
                http_response_code(400);
                echo json_encode(['error' => "Access denied! This court is exclusively reserved for Bracket $bName."]);
                break;
            }

            // Reuse existing pending match between these 2 teams if available, else create a pending match
            $findM = $pdo->prepare("
                SELECT id FROM matches
                WHERE user_id = ? AND bracket_id = ? AND category = ? AND status = 'pending'
                  AND ((team1_id = ? AND team2_id = ?) OR (team1_id = ? AND team2_id = ?))
                ORDER BY id ASC LIMIT 1
            ");
            $findM->execute([$userId, $bracketId, $category, $team1Id, $team2Id, $team2Id, $team1Id]);
            $matchId = (int)($findM->fetchColumn() ?: 0);

            if (!$matchId) {
                $insM = $pdo->prepare("INSERT INTO matches (user_id, bracket_id, team1_id, team2_id, category, status) VALUES (?, ?, ?, ?, ?, 'pending')");
                $insM->execute([$userId, $bracketId, $team1Id, $team2Id, $category]);
                $matchId = (int)$pdo->lastInsertId();
            }

            $pdo->prepare("UPDATE courts SET prepared_match_id = ? WHERE id = ? AND user_id = ?")
                ->execute([$matchId, $courtId, $userId]);

            echo json_encode([
                'prepared_match_id' => $matchId,
                'message'           => "Match prepared on Court {$court['name']}! Click Play once the court is free."
            ]);
            break;
        }

        if ($action === 'play_prepared') {
            $courtId = (int)($data['court_id'] ?? 0);
            if (!$courtId) { http_response_code(400); echo json_encode(['error' => 'court_id is required']); break; }

            $cStmt = $pdo->prepare("SELECT * FROM courts WHERE id = ? AND user_id = ? LIMIT 1");
            $cStmt->execute([$courtId, $userId]);
            $court = $cStmt->fetch(PDO::FETCH_ASSOC);
            if (!$court) { http_response_code(404); echo json_encode(['error' => 'Court not found']); break; }
            if (!empty($court['current_match_id']) || !empty($court['current_playoff_id']) || !empty($court['current_open_play_id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Finish or cancel the current active match on this court first.']);
                break;
            }
            $prepId = (int)($court['prepared_match_id'] ?? 0);
            if (!$prepId) {
                http_response_code(400);
                echo json_encode(['error' => 'No prepared match on this court.']);
                break;
            }

            $mStmt = $pdo->prepare("SELECT * FROM matches WHERE id = ? AND user_id = ? AND status = 'pending' LIMIT 1");
            $mStmt->execute([$prepId, $userId]);
            $match = $mStmt->fetch(PDO::FETCH_ASSOC);
            if (!$match) {
                $pdo->prepare("UPDATE courts SET prepared_match_id = NULL WHERE id = ? AND user_id = ?")->execute([$courtId, $userId]);
                http_response_code(400);
                echo json_encode(['error' => 'Prepared match was already played or removed.']);
                break;
            }

            // Ensure neither team is currently playing on another court
            $busyChk = $pdo->prepare("
                SELECT COUNT(*) FROM matches
                WHERE user_id = ? AND status = 'in_progress'
                  AND (team1_id IN (?, ?) OR team2_id IN (?, ?))
            ");
            $busyChk->execute([$userId, $match['team1_id'], $match['team2_id'], $match['team1_id'], $match['team2_id']]);
            if ((int)$busyChk->fetchColumn() > 0) {
                http_response_code(400);
                echo json_encode(['error' => 'One of the prepared teams is still playing on another court.']);
                break;
            }

            $pdo->prepare("UPDATE matches SET status = 'in_progress', court_id = ? WHERE id = ? AND user_id = ?")
                ->execute([$courtId, $prepId, $userId]);
            $pdo->prepare("UPDATE courts SET current_match_id = ?, prepared_match_id = NULL, current_playoff_id = NULL, current_open_play_id = NULL, status = 'in_use' WHERE id = ? AND user_id = ?")
                ->execute([$prepId, $courtId, $userId]);

            echo json_encode(['message' => "Prepared match is now PLAYING on Court {$court['name']}!"]);
            break;
        }

        if ($action === 'cancel_prepared') {
            $courtId = (int)($data['court_id'] ?? 0);
            if (!$courtId) { http_response_code(400); echo json_encode(['error' => 'court_id is required']); break; }
            $pdo->prepare("UPDATE courts SET prepared_match_id = NULL WHERE id = ? AND user_id = ?")->execute([$courtId, $userId]);
            echo json_encode(['message' => 'Prepared match removed from court.']);
            break;
        }

        if ($action === 'assign_match') {
            $courtId = $data['court_id'] ?? null;
            $matchId = $data['match_id'] ?? null;
            if (!$courtId || !$matchId) { http_response_code(400); echo json_encode(['error' => 'court_id and match_id are required']); break; }

            $courtStmt = $pdo->prepare("SELECT * FROM courts WHERE id = ? AND user_id = ?");
            $courtStmt->execute([$courtId, $userId]);
            $court = $courtStmt->fetch(PDO::FETCH_ASSOC);
            if (!$court) { http_response_code(404); echo json_encode(['error' => 'Court not found']); break; }

            $matchStmt = $pdo->prepare("SELECT * FROM matches WHERE id = ? AND user_id = ?");
            $matchStmt->execute([$matchId, $userId]);
            $match = $matchStmt->fetch(PDO::FETCH_ASSOC);
            if (!$match) { http_response_code(404); echo json_encode(['error' => 'Match not found']); break; }
            if ($match['status'] === 'completed') { http_response_code(400); echo json_encode(['error' => 'This match is already completed']); break; }

            if (!empty($court['is_open_play'])) {
                http_response_code(400);
                echo json_encode(['error' => 'This court is reserved for Open Play. Switch its bracket or manage it on the Open Play page.']);
                break;
            }
            if (!empty($court['bracket_id']) && $match['bracket_id'] != $court['bracket_id']) {
                $bNameStmt = $pdo->prepare("SELECT name FROM brackets WHERE id = ?");
                $bNameStmt->execute([$court['bracket_id']]);
                $bName = $bNameStmt->fetchColumn();
                http_response_code(400);
                echo json_encode(['error' => "Access denied! This court is exclusively reserved for Bracket $bName."]);
                break;
            }

            if (!empty($court['current_match_id']) && $court['current_match_id'] != $matchId) {
                $pdo->prepare("UPDATE matches SET status = 'pending', court_id = NULL WHERE id = ? AND user_id = ? AND status = 'in_progress'")->execute([$court['current_match_id'], $userId]);
            }

            $pdo->prepare("UPDATE matches SET status = 'in_progress', court_id = ? WHERE id = ? AND user_id = ?")->execute([$courtId, $matchId, $userId]);
            $pdo->prepare("UPDATE courts SET current_match_id = ?, current_playoff_id = NULL, prepared_match_id = CASE WHEN prepared_match_id = ? THEN NULL ELSE prepared_match_id END, status = 'in_use' WHERE id = ? AND user_id = ?")->execute([$matchId, $matchId, $courtId, $userId]);
            echo json_encode(['message' => 'Match started on court!']);
            break;
        }

        if ($action === 'assign_playoff') {
            $courtId   = $data['court_id']   ?? null;
            $playoffId = $data['playoff_id'] ?? null;
            if (!$courtId || !$playoffId) { http_response_code(400); echo json_encode(['error' => 'court_id and playoff_id are required']); break; }

            $pStmt = $pdo->prepare("SELECT * FROM playoffs WHERE id = ? AND user_id = ?");
            $pStmt->execute([$playoffId, $userId]);
            $pm = $pStmt->fetch(PDO::FETCH_ASSOC);
            if (!$pm || empty($pm['team1_id']) || empty($pm['team2_id'])) { http_response_code(400); echo json_encode(['error' => 'Both teams must be assigned to this playoff match first.']); break; }
            if ($pm['status'] === 'completed') { http_response_code(400); echo json_encode(['error' => 'This playoff match is already completed.']); break; }

            $cur = $pdo->prepare("SELECT current_match_id, current_playoff_id FROM courts WHERE id = ? AND user_id = ?");
            $cur->execute([$courtId, $userId]);
            $cRow = $cur->fetch(PDO::FETCH_ASSOC);
            if (!$cRow) { http_response_code(404); echo json_encode(['error' => 'Court not found']); break; }

            if (!empty($cRow['current_match_id'])) {
                $pdo->prepare("UPDATE matches SET status = 'pending', court_id = NULL WHERE id = ? AND user_id = ? AND status = 'in_progress'")->execute([$cRow['current_match_id'], $userId]);
            }
            if (!empty($cRow['current_playoff_id']) && $cRow['current_playoff_id'] != $playoffId) {
                $pdo->prepare("UPDATE playoffs SET status = 'pending', court_id = NULL WHERE id = ? AND user_id = ? AND status = 'in_progress'")->execute([$cRow['current_playoff_id'], $userId]);
            }

            $pdo->prepare("UPDATE playoffs SET status = 'in_progress', court_id = ? WHERE id = ? AND user_id = ?")->execute([$courtId, $playoffId, $userId]);
            $pdo->prepare("UPDATE courts SET current_match_id = NULL, current_playoff_id = ?, status = 'in_use' WHERE id = ? AND user_id = ?")->execute([$playoffId, $courtId, $userId]);
            echo json_encode(['message' => 'Playoff match started on court!']);
            break;
        }

        if ($action === 'cancel_match') {
            $courtId = $data['court_id'] ?? null;
            if (!$courtId) { http_response_code(400); echo json_encode(['error' => 'court_id required']); break; }
            $curStmt = $pdo->prepare("SELECT current_match_id, current_playoff_id FROM courts WHERE id = ? AND user_id = ?");
            $curStmt->execute([$courtId, $userId]);
            $cRow = $curStmt->fetch(PDO::FETCH_ASSOC);
            if (!empty($cRow['current_match_id'])) {
                $pdo->prepare("UPDATE matches SET status = 'pending', court_id = NULL WHERE id = ? AND user_id = ? AND status = 'in_progress'")->execute([$cRow['current_match_id'], $userId]);
            }
            if (!empty($cRow['current_playoff_id'])) {
                $pdo->prepare("UPDATE playoffs SET status = 'pending', court_id = NULL WHERE id = ? AND user_id = ? AND status = 'in_progress'")->execute([$cRow['current_playoff_id'], $userId]);
            }
            $pdo->prepare("UPDATE courts SET current_match_id = NULL, current_playoff_id = NULL, status = 'available' WHERE id = ? AND user_id = ?")->execute([$courtId, $userId]);
            echo json_encode(['message' => 'Match cancelled and court freed']);
            break;
        }

        if (empty($data['name'])) { http_response_code(400); echo json_encode(['error' => 'Court name is required']); break; }
        $rawBracket = $data['bracket_id'] ?? null;
        $isOpenPlay = ($rawBracket === 'open_play' || !empty($data['is_open_play'])) ? 1 : 0;
        $bracketId  = ($isOpenPlay || empty($rawBracket)) ? null : $rawBracket;
        $stmt = $pdo->prepare("INSERT INTO courts (user_id, name, bracket_id, is_open_play, referee_token) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $data['name'], $bracketId, $isOpenPlay, bin2hex(random_bytes(16))]);
        echo json_encode(['id' => $pdo->lastInsertId(), 'message' => 'Court added successfully']);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['id'])) { http_response_code(400); echo json_encode(['error' => 'Court ID is required']); break; }

        $fields = []; $params = [];
        if (array_key_exists('name', $data)) {
            $newName = trim((string)$data['name']);
            if ($newName === '') { http_response_code(400); echo json_encode(['error' => 'Court name cannot be empty']); break; }
            $fields[] = "name = ?";
            $params[] = $newName;
        }
        if (!empty($data['status'])) { $fields[] = "status = ?"; $params[] = $data['status']; }
        if (array_key_exists('bracket_id', $data)) {
            $rawBracket = $data['bracket_id'];
            $isOpenPlay = ($rawBracket === 'open_play') ? 1 : 0;
            $newBracket = ($isOpenPlay || empty($rawBracket)) ? null : $rawBracket;
            $fields[] = "bracket_id = ?";
            $params[] = $newBracket;
            $fields[] = "is_open_play = ?";
            $params[] = $isOpenPlay;

            $curStmt = $pdo->prepare("SELECT c.current_match_id, m.bracket_id as match_bracket_id FROM courts c LEFT JOIN matches m ON c.current_match_id = m.id WHERE c.id = ? AND c.user_id = ?");
            $curStmt->execute([$data['id'], $userId]);
            $cRow = $curStmt->fetch(PDO::FETCH_ASSOC);

            if (!empty($cRow['current_match_id']) && ($isOpenPlay || ($newBracket !== null && $cRow['match_bracket_id'] != $newBracket))) {
                $pdo->prepare("UPDATE matches SET status = 'pending', court_id = NULL WHERE id = ? AND user_id = ? AND status = 'in_progress'")->execute([$cRow['current_match_id'], $userId]);
                $fields[] = "current_match_id = NULL";
                $fields[] = "status = 'available'";
            }
        }

        if (empty($fields)) { http_response_code(400); echo json_encode(['error' => 'Nothing to update']); break; }
        $params[] = $data['id'];
        $params[] = $userId;
        $pdo->prepare("UPDATE courts SET " . implode(', ', $fields) . " WHERE id = ? AND user_id = ?")->execute($params);
        echo json_encode(['message' => 'Court updated successfully']);
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['id'])) { http_response_code(400); echo json_encode(['error' => 'Court ID required']); break; }
        $cur = $pdo->prepare("SELECT current_match_id, current_playoff_id FROM courts WHERE id = ? AND user_id = ?");
        $cur->execute([$data['id'], $userId]);
        $cRow = $cur->fetch(PDO::FETCH_ASSOC);
        if (!empty($cRow['current_match_id'])) {
            $pdo->prepare("UPDATE matches SET status = 'pending', court_id = NULL WHERE id = ? AND user_id = ?")->execute([$cRow['current_match_id'], $userId]);
        }
        if (!empty($cRow['current_playoff_id'])) {
            $pdo->prepare("UPDATE playoffs SET status = 'pending', court_id = NULL WHERE id = ? AND user_id = ?")->execute([$cRow['current_playoff_id'], $userId]);
        }
        $pdo->prepare("DELETE FROM courts WHERE id = ? AND user_id = ?")->execute([$data['id'], $userId]);
        echo json_encode(['message' => 'Court deleted']);
        break;
}
?>
