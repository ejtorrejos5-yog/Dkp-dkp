<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'me') {
    if (!empty($_SESSION['user_id'])) {
        echo json_encode([
            'authenticated' => true,
            'user' => [
                'id'        => $_SESSION['user_id'],
                'username'  => $_SESSION['username'],
                'full_name' => $_SESSION['full_name']
            ]
        ]);
    } else {
        echo json_encode(['authenticated' => false]);
    }
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    if ($action === 'register') {
        $fullName = trim($data['full_name'] ?? '');
        $username = trim($data['username'] ?? '');
        $password = $data['password'] ?? '';
        $confirm  = $data['confirm_password'] ?? '';

        if ($fullName === '' || $username === '' || $password === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Please fill in all required fields.']);
            exit;
        }
        if (strlen($username) < 3) {
            http_response_code(400);
            echo json_encode(['error' => 'Username must be at least 3 characters.']);
            exit;
        }
        if (strlen($password) < 6) {
            http_response_code(400);
            echo json_encode(['error' => 'Password must be at least 6 characters.']);
            exit;
        }
        if ($password !== $confirm) {
            http_response_code(400);
            echo json_encode(['error' => 'Passwords do not match.']);
            exit;
        }

        // Check if username already exists
        $chk = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $chk->execute([$username]);
        if ($chk->fetch()) {
            http_response_code(409);
            echo json_encode(['error' => 'Username is already taken. Please choose another.']);
            exit;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $ins = $pdo->prepare("INSERT INTO users (full_name, username, password_hash) VALUES (?, ?, ?)");
        $ins->execute([$fullName, $username, $hash]);

        $uid = $pdo->lastInsertId();
        $_SESSION['user_id']   = (int)$uid;
        $_SESSION['username']  = $username;
        $_SESSION['full_name'] = $fullName;
        $_SESSION['role']      = 'organizer';

        echo json_encode(['message' => 'Account created! Redirecting to dashboard...']);
        exit;
    }

    if ($action === 'login') {
        $username = trim($data['username'] ?? '');
        $password = $data['password'] ?? '';

        if ($username === '' || $password === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Please enter your username and password.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid username or password.']);
            exit;
        }

        $_SESSION['user_id']   = (int)$user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'] ?? 'organizer';

        echo json_encode(['message' => 'Login successful!']);
        exit;
    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        echo json_encode(['message' => 'Logged out successfully.']);
        exit;
    }
}

http_response_code(400);
echo json_encode(['error' => 'Invalid auth request.']);
?>
