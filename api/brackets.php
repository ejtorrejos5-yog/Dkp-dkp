<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $stmt = $pdo->query("SELECT * FROM brackets ORDER BY name");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $rawName = trim((string)($data['name'] ?? ''));
        $rawName = preg_replace('/^bracket\s+/i', '', $rawName);
        $name = strtoupper(trim($rawName));

        if ($name === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Bracket name is required (e.g., E, F)']);
            break;
        }
        if (strlen($name) > 10) {
            http_response_code(400);
            echo json_encode(['error' => 'Bracket name must be 10 characters or less']);
            break;
        }

        $check = $pdo->prepare("SELECT id FROM brackets WHERE UPPER(name) = ?");
        $check->execute([$name]);
        if ($check->fetch()) {
            http_response_code(400);
            echo json_encode(['error' => "Bracket $name already exists"]);
            break;
        }

        $gameLimit = isset($data['game_limit']) ? max(0, (int)$data['game_limit']) : 10;
        $stmt = $pdo->prepare("INSERT INTO brackets (name, game_limit) VALUES (?, ?)");
        $stmt->execute([$name, $gameLimit]);
        echo json_encode([
            'id' => (int)$pdo->lastInsertId(),
            'name' => $name,
            'game_limit' => $gameLimit,
            'message' => "Bracket $name added successfully!"
        ]);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);

        // Bulk update all brackets (0 = Unlimited)
        if (!empty($data['apply_all']) && isset($data['game_limit'])) {
            $limit = max(0, (int)$data['game_limit']);
            $stmt = $pdo->prepare("UPDATE brackets SET game_limit = ?");
            $stmt->execute([$limit]);
            $label = $limit === 0 ? 'Unlimited' : "$limit games";
            echo json_encode(['message' => "Game limit set to $label for all brackets!"]);
            break;
        }

        // Batch update array of { id, game_limit } (0 = Unlimited)
        if (!empty($data['limits']) && is_array($data['limits'])) {
            $stmt = $pdo->prepare("UPDATE brackets SET game_limit = ? WHERE id = ?");
            foreach ($data['limits'] as $item) {
                if (!empty($item['id']) && isset($item['game_limit'])) {
                    $stmt->execute([max(0, (int)$item['game_limit']), (int)$item['id']]);
                }
            }
            echo json_encode(['message' => 'Bracket game limits saved!']);
            break;
        }

        // Single bracket update
        if (empty($data['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Bracket ID is required']);
            break;
        }
        if (isset($data['game_limit'])) {
            $limit = max(0, (int)$data['game_limit']);
            $stmt = $pdo->prepare("UPDATE brackets SET game_limit = ? WHERE id = ?");
            $stmt->execute([$limit, (int)$data['id']]);
        }
        echo json_encode(['message' => 'Bracket game limit updated!']);
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Bracket ID is required']);
            break;
        }
        $id = (int)$data['id'];
        $stmt = $pdo->prepare("SELECT name FROM brackets WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            http_response_code(404);
            echo json_encode(['error' => 'Bracket not found']);
            break;
        }

        // Unassign any courts exclusively set to this bracket first
        $pdo->prepare("UPDATE courts SET bracket_id = NULL WHERE bracket_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM brackets WHERE id = ?")->execute([$id]);

        echo json_encode(['message' => "Bracket {$row['name']} deleted"]);
        break;
}
?>
