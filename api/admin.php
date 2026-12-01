<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$adminId = requireAuthUserId();
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden. Admin access required.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        $stats = [
            'total_users'       => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
            'total_courts'      => (int)$pdo->query("SELECT COUNT(*) FROM courts")->fetchColumn(),
            'total_teams'       => (int)$pdo->query("SELECT COUNT(*) FROM teams WHERE is_checked_in = 1 AND is_checked_out = 0")->fetchColumn(),
            'completed_matches' => (int)$pdo->query("SELECT COUNT(*) FROM matches WHERE status = 'completed'")->fetchColumn(),
            'past_tournaments'  => (int)$pdo->query("SELECT COUNT(*) FROM past_tournaments")->fetchColumn(),
        ];

        $users = $pdo->query("
            SELECT u.id, u.full_name, u.username, u.role, u.created_at,
                (SELECT COUNT(*) FROM courts c WHERE c.user_id = u.id) AS courts_count,
                (SELECT COUNT(*) FROM teams t WHERE t.user_id = u.id AND t.is_checked_in = 1 AND t.is_checked_out = 0) AS teams_count,
                (SELECT COUNT(*) FROM matches m WHERE m.user_id = u.id AND m.status = 'completed') AS matches_count,
                (SELECT COUNT(*) FROM past_tournaments pt WHERE pt.user_id = u.id) AS archives_count
            FROM users u
            ORDER BY FIELD(u.role, 'admin', 'organizer'), u.created_at DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'current_admin_id' => $adminId,
            'stats' => $stats,
            'users' => $users
        ]);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $targetId = (int)($data['id'] ?? 0);
        $newRole  = ($data['role'] ?? '') === 'admin' ? 'admin' : 'organizer';
        if (!$targetId) { http_response_code(400); echo json_encode(['error' => 'User ID is required']); break; }
        if ($targetId === $adminId) { http_response_code(400); echo json_encode(['error' => 'You cannot change your own role.']); break; }

        $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$newRole, $targetId]);
        echo json_encode(['message' => "User role updated to " . ucfirst($newRole) . "!"]);
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $targetId = (int)($data['id'] ?? 0);
        if (!$targetId) { http_response_code(400); echo json_encode(['error' => 'User ID is required']); break; }
        if ($targetId === $adminId) { http_response_code(400); echo json_encode(['error' => 'You cannot delete your own admin account.']); break; }

        // Clean up all data belonging to that user
        $pdo->prepare("DELETE FROM playoffs WHERE user_id = ?")->execute([$targetId]);
        $pdo->prepare("DELETE FROM matches WHERE user_id = ?")->execute([$targetId]);
        $pdo->prepare("DELETE FROM teams WHERE user_id = ?")->execute([$targetId]);
        $pdo->prepare("DELETE FROM courts WHERE user_id = ?")->execute([$targetId]);
        $pdo->prepare("DELETE FROM past_tournaments WHERE user_id = ?")->execute([$targetId]);
        $pdo->prepare("DELETE FROM user_category_status WHERE user_id = ?")->execute([$targetId]);
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$targetId]);

        echo json_encode(['message' => 'User account and all associated data deleted.']);
        break;
}
?>
