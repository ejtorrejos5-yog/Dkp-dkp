<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $stmt = $pdo->query("SELECT * FROM brackets ORDER BY name");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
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
}
?>
