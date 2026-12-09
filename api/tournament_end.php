<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$userId = requireAuthUserId();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

$CATEGORY_LABELS = [
    'mens_doubles'   => "Men's Doubles",
    'womens_doubles' => "Women's Doubles",
    'mixed_doubles'  => "Mixed Doubles",
];

switch ($method) {
    case 'GET':
        if ($action === 'recent') {
            $category = $_GET['category'] ?? null;
            if ($category) {
                $stmt = $pdo->prepare("SELECT id, category, category_label, champion, silver, bronze, total_matches, ended_at FROM past_tournaments WHERE user_id = ? AND category = ? ORDER BY ended_at DESC, id DESC");
                $stmt->execute([$userId, $category]);
            } else {
                $stmt = $pdo->prepare("SELECT id, category, category_label, champion, silver, bronze, total_matches, ended_at FROM past_tournaments WHERE user_id = ? ORDER BY ended_at DESC, id DESC");
                $stmt->execute([$userId]);
            }
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;
        }

        if ($action === 'recent_detail') {
            $id = $_GET['id'] ?? null;
            if (!$id) { http_response_code(400); echo json_encode(['error' => 'Tournament ID is required']); break; }
            $stmt = $pdo->prepare("SELECT * FROM past_tournaments WHERE id = ? AND user_id = ?");
            $stmt->execute([(int)$id, $userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) { http_response_code(404); echo json_encode(['error' => 'Archived tournament not found']); break; }
            $row['summary'] = json_decode($row['summary_json'], true);
            unset($row['summary_json']);
            echo json_encode($row);
            break;
        }

        $category = $_GET['category'] ?? 'mens_doubles';
        $stmt = $pdo->prepare("SELECT * FROM user_category_status WHERE user_id = ? AND category = ?");
        $stmt->execute([$userId, $category]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $row = ['user_id' => $userId, 'category' => $category, 'status' => 'active', 'ended_at' => null];
        }
        echo json_encode($row);
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $category = !empty($data['category']) ? $data['category'] : 'mens_doubles';

        if ($action === 'end') {
            $stmt = $pdo->prepare("
                INSERT INTO user_category_status (user_id, category, status, ended_at)
                VALUES (?, ?, 'ended', NOW())
                ON DUPLICATE KEY UPDATE status = 'ended', ended_at = NOW()
            ");
            $stmt->execute([$userId, $category]);

            $catLabel = $CATEGORY_LABELS[$category] ?? $category;

            $pStmt = $pdo->prepare("
                SELECT p.*,
                    CONCAT(t1.player1, ' / ', t1.player2) AS team1_name,
                    CONCAT(t2.player1, ' / ', t2.player2) AS team2_name,
                    CONCAT(tw.player1, ' / ', tw.player2) AS winner_name,
                    c.name AS court_name
                FROM playoffs p
                LEFT JOIN teams t1 ON p.team1_id = t1.id
                LEFT JOIN teams t2 ON p.team2_id = t2.id
                LEFT JOIN teams tw ON p.winner_team_id = tw.id
                LEFT JOIN courts c ON p.court_id = c.id
                WHERE p.user_id = ? AND p.category = ?
                ORDER BY FIELD(p.round, 'round_of_16', 'quarterfinals', 'semifinals', 'finals', 'third_place'), p.match_number ASC
            ");
            $pStmt->execute([$userId, $category]);
            $playoffs = $pStmt->fetchAll(PDO::FETCH_ASSOC);

            $gold = null; $silver = null; $bronze = null;
            foreach ($playoffs as $pm) {
                if ($pm['round'] === 'finals' && $pm['status'] === 'completed' && !empty($pm['winner_team_id'])) {
                    $gold = ['team_id' => (int)$pm['winner_team_id'], 'team_name' => $pm['winner_name']];
                    $isT1W = ((int)$pm['winner_team_id'] === (int)$pm['team1_id']);
                    $silver = ['team_id' => $isT1W ? (int)$pm['team2_id'] : (int)$pm['team1_id'], 'team_name' => $isT1W ? $pm['team2_name'] : $pm['team1_name']];
                }
                if ($pm['round'] === 'third_place' && $pm['status'] === 'completed' && !empty($pm['winner_team_id'])) {
                    $bronze = ['team_id' => (int)$pm['winner_team_id'], 'team_name' => $pm['winner_name']];
                }
            }

            $sStmt = $pdo->prepare("
                SELECT t.id as team_id, CONCAT(t.player1, ' / ', t.player2) as team_name, b.name as bracket_name,
                    COUNT(CASE WHEN m.status = 'completed' THEN 1 END) as games_played,
                    COUNT(CASE WHEN m.status = 'completed' AND ((m.team1_id = t.id AND m.team1_score > m.team2_score) OR (m.team2_id = t.id AND m.team2_score > m.team1_score)) THEN 1 END) as wins,
                    COUNT(CASE WHEN m.status = 'completed' AND ((m.team1_id = t.id AND m.team1_score < m.team2_score) OR (m.team2_id = t.id AND m.team2_score < m.team1_score)) THEN 1 END) as losses,
                    COALESCE(SUM(CASE WHEN m.status = 'completed' AND m.team1_id = t.id THEN m.team1_score WHEN m.status = 'completed' AND m.team2_id = t.id THEN m.team2_score ELSE 0 END), 0) as points_for,
                    COALESCE(SUM(CASE WHEN m.status = 'completed' AND m.team1_id = t.id THEN m.team2_score WHEN m.status = 'completed' AND m.team2_id = t.id THEN m.team1_score ELSE 0 END), 0) as points_against
                FROM teams t
                JOIN brackets b ON t.bracket_id = b.id
                LEFT JOIN matches m ON (m.team1_id = t.id OR m.team2_id = t.id)
                WHERE t.user_id = ? AND t.category = ? AND t.is_checked_in = 1 AND t.is_checked_out = 0
                GROUP BY t.id, t.player1, t.player2, b.name
                ORDER BY b.name, wins DESC, losses ASC
            ");
            $sStmt->execute([$userId, $category]);
            $standings = $sStmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($standings as &$sr) {
                $sr['point_diff'] = (int)$sr['points_for'] - (int)$sr['points_against'];
            }
            unset($sr);

            $hStmt = $pdo->prepare("
                SELECT m.*, CONCAT(t1.player1, ' / ', t1.player2) as team1_name, CONCAT(t2.player1, ' / ', t2.player2) as team2_name, b.name as bracket_name, c.name as court_name
                FROM matches m
                JOIN teams t1 ON m.team1_id = t1.id
                JOIN teams t2 ON m.team2_id = t2.id
                JOIN brackets b ON m.bracket_id = b.id
                LEFT JOIN courts c ON m.court_id = c.id
                WHERE m.user_id = ? AND m.status = 'completed' AND m.category = ?
                ORDER BY m.played_at DESC
            ");
            $hStmt->execute([$userId, $category]);
            $history = $hStmt->fetchAll(PDO::FETCH_ASSOC);

            $completedPlayoffs = array_values(array_filter($playoffs, fn($m) => $m['status'] === 'completed'));
            $totalMatches = count($history) + count($completedPlayoffs);

            $summaryPayload = [
                'podium'    => ['gold' => $gold, 'silver' => $silver, 'bronze' => $bronze],
                'standings' => $standings,
                'playoffs'  => $playoffs,
                'history'   => $history,
            ];

            $arch = $pdo->prepare("
                INSERT INTO past_tournaments (user_id, category, category_label, champion, silver, bronze, total_matches, summary_json)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $arch->execute([
                $userId,
                $category,
                $catLabel,
                $gold['team_name'] ?? null,
                $silver['team_name'] ?? null,
                $bronze['team_name'] ?? null,
                $totalMatches,
                json_encode($summaryPayload)
            ]);

            echo json_encode(['status' => 'ended', 'archive_id' => $pdo->lastInsertId(), 'message' => 'Tournament ended and saved to Recent Games!']);
            break;
        }

        if ($action === 'reopen') {
            $stmt = $pdo->prepare("
                INSERT INTO user_category_status (user_id, category, status, ended_at)
                VALUES (?, ?, 'active', NULL)
                ON DUPLICATE KEY UPDATE status = 'active', ended_at = NULL
            ");
            $stmt->execute([$userId, $category]);
            echo json_encode(['status' => 'active', 'message' => 'Tournament reopened for this category.']);
            break;
        }

        if ($action === 'clear_category') {
            $pdo->prepare("
                UPDATE courts c
                JOIN matches m ON c.current_match_id = m.id
                SET c.current_match_id = NULL, c.status = 'available'
                WHERE c.user_id = ? AND m.category = ?
            ")->execute([$userId, $category]);

            $pdo->prepare("
                UPDATE courts c
                JOIN playoffs p ON c.current_playoff_id = p.id
                SET c.current_playoff_id = NULL, c.status = 'available'
                WHERE c.user_id = ? AND p.category = ?
            ")->execute([$userId, $category]);

            $pdo->prepare("DELETE FROM playoffs WHERE user_id = ? AND category = ?")->execute([$userId, $category]);
            $pdo->prepare("DELETE FROM matches WHERE user_id = ? AND category = ?")->execute([$userId, $category]);
            $pdo->prepare("DELETE FROM teams WHERE user_id = ? AND category = ?")->execute([$userId, $category]);

            $pdo->prepare("
                INSERT INTO user_category_status (user_id, category, status, ended_at)
                VALUES (?, ?, 'active', NULL)
                ON DUPLICATE KEY UPDATE status = 'active', ended_at = NULL
            ")->execute([$userId, $category]);

            echo json_encode(['message' => 'All teams, matches, and playoffs cleared for this category. Past tournaments remain saved in Recent Games!']);
            break;
        }

        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        break;

    case 'DELETE':
        if ($action === 'delete_recent') {
            $data = json_decode(file_get_contents('php://input'), true);
            $id = $data['id'] ?? $_GET['id'] ?? null;
            if (!$id) { http_response_code(400); echo json_encode(['error' => 'Archive ID is required']); break; }
            $pdo->prepare("DELETE FROM past_tournaments WHERE id = ? AND user_id = ?")->execute([(int)$id, $userId]);
            echo json_encode(['message' => 'Archived tournament deleted.']);
            break;
        }
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        break;
}
?>
