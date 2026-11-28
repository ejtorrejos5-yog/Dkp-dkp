<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$userId = requireAuthUserId();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        $bracketId  = $_GET['bracket_id'] ?? null;
        $category   = $_GET['category'] ?? null;
        $checkedOut = isset($_GET['checked_out']) && $_GET['checked_out'] == '1' ? 1 : 0;

        $where = ["t.user_id = ?", "t.is_checked_out = ?"];
        $params = [$userId, $checkedOut];
        if ($bracketId) { $where[] = "t.bracket_id = ?"; $params[] = $bracketId; }
        if ($category)  { $where[] = "t.category = ?";   $params[] = $category; }

        $sql = "
            SELECT t.*, b.name as bracket_name, b.game_limit,
                (SELECT COUNT(*) FROM matches m WHERE m.user_id = t.user_id AND (m.team1_id = t.id OR m.team2_id = t.id) AND m.status = 'completed') AS games_played
            FROM teams t
            JOIN brackets b ON t.bracket_id = b.id
        ";
        $sql .= " WHERE " . implode(' AND ', $where);
        $sql .= $checkedOut ? " ORDER BY t.checked_out_at DESC, t.id DESC" : " ORDER BY b.name, t.id";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['bracket_id']) || empty($data['player1']) || empty($data['player2'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Bracket ID, Player 1, and Player 2 are required']);
            break;
        }
        $category = !empty($data['category']) ? $data['category'] : 'mens_doubles';
        $stmt = $pdo->prepare("INSERT INTO teams (user_id, bracket_id, player1, player2, category, is_checked_out) VALUES (?, ?, ?, ?, ?, 0)");
        $stmt->execute([$userId, $data['bracket_id'], $data['player1'], $data['player2'], $category]);
        echo json_encode(['id' => $pdo->lastInsertId(), 'message' => 'Team added successfully']);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Team ID is required']);
            break;
        }
        if ($action === 'restore') {
            $stmt = $pdo->prepare("UPDATE teams SET is_checked_out = 0, checked_out_at = NULL WHERE id = ? AND user_id = ?");
            $stmt->execute([$data['id'], $userId]);
            echo json_encode(['message' => 'Team restored to active bracket!']);
            break;
        }
        $player1 = trim($data['player1'] ?? '');
        $player2 = trim($data['player2'] ?? '');
        if ($player1 === '' || $player2 === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Player 1 and Player 2 names are required']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE teams SET player1 = ?, player2 = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$player1, $player2, $data['id'], $userId]);
        echo json_encode(['message' => 'Team updated successfully']);
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Team ID is required']);
            break;
        }
        if (!empty($_GET['permanent']) && $_GET['permanent'] == '1') {
            $stmt = $pdo->prepare("DELETE FROM teams WHERE id = ? AND user_id = ?");
            $stmt->execute([$data['id'], $userId]);
            echo json_encode(['message' => 'Team permanently deleted']);
        } else {
            $stmt = $pdo->prepare("UPDATE teams SET is_checked_out = 1, checked_out_at = NOW() WHERE id = ? AND user_id = ?");
            $stmt->execute([$data['id'], $userId]);
            echo json_encode(['message' => 'Team moved to Checked-Out Players']);
        }
        break;
}
?>
