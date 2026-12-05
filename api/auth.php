<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
dkp_start_session();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'me') {
    if (!empty($_SESSION['user_id'])) {
        echo json_encode([
            'authenticated' => true,
            'user' => [
                'id'           => $_SESSION['user_id'],
                'username'     => $_SESSION['username'],
                'full_name'    => $_SESSION['full_name'],
                'role'         => $_SESSION['role'] ?? 'organizer',
                'organizer_id' => $_SESSION['organizer_id'] ?? null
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
        $fullName      = trim($data['full_name'] ?? '');
        $username      = trim($data['username'] ?? '');
        $password      = $data['password'] ?? '';
        $confirm       = $data['confirm_password'] ?? '';
        $role          = ($data['role'] ?? '') === 'referee' ? 'referee' : 'organizer';
        $orgUsername   = trim($data['organizer_username'] ?? '');
        $organizerId   = null;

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

        // Optional organizer linking for referee accounts
        if ($role === 'referee' && $orgUsername !== '') {
            $orgChk = $pdo->prepare("SELECT id FROM users WHERE username = ? AND role IN ('organizer','admin') LIMIT 1");
            $orgChk->execute([$orgUsername]);
            $orgRow = $orgChk->fetch(PDO::FETCH_ASSOC);
            if (!$orgRow) {
                http_response_code(400);
                echo json_encode(['error' => "Organizer username \"$orgUsername\" was not found. Leave blank to access all active courts."]);
                exit;
            }
            $organizerId = (int)$orgRow['id'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $ins = $pdo->prepare("INSERT INTO users (full_name, username, password_hash, role, organizer_id) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$fullName, $username, $hash, $role, $organizerId]);

        $uid = $pdo->lastInsertId();
        $_SESSION['user_id']      = (int)$uid;
        $_SESSION['username']     = $username;
        $_SESSION['full_name']    = $fullName;
        $_SESSION['role']         = $role;
        $_SESSION['organizer_id'] = $organizerId;
        dkp_issue_remember_token($pdo, (int)$uid);

        $redirect = $role === 'referee' ? 'referee.php' : 'index.php';
        echo json_encode([
            'message'  => $role === 'referee' ? 'Referee account created! Opening Mobile Scorer...' : 'Account created! Redirecting to dashboard...',
            'role'     => $role,
            'redirect' => $redirect
        ]);
        exit;
    }

    if ($action === 'login') {
        $username     = trim($data['username'] ?? '');
        $password     = $data['password'] ?? '';
        $selectedRole = trim($data['role'] ?? '');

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

        $actualRole = $user['role'] ?? 'organizer';
        if ($selectedRole === 'referee' && $actualRole !== 'referee') {
            http_response_code(403);
            echo json_encode(['error' => 'This account is an Organizer/Admin account. Please select Organizer role to sign in.']);
            exit;
        }
        if ($selectedRole === 'organizer' && $actualRole === 'referee') {
            http_response_code(403);
            echo json_encode(['error' => 'This account is a Referee account. Please select Referee role to sign in.']);
            exit;
        }

        $_SESSION['user_id']      = (int)$user['id'];
        $_SESSION['username']     = $user['username'];
        $_SESSION['full_name']    = $user['full_name'];
        $_SESSION['role']         = $actualRole;
        $_SESSION['organizer_id'] = !empty($user['organizer_id']) ? (int)$user['organizer_id'] : null;
        dkp_issue_remember_token($pdo, (int)$user['id']);

        $redirect = $actualRole === 'referee' ? 'referee.php' : 'index.php';
        echo json_encode([
            'message'  => 'Login successful!',
            'role'     => $actualRole,
            'redirect' => $redirect
        ]);
        exit;
    }

    if ($action === 'logout') {
        dkp_clear_remember_token($pdo);
        $_SESSION = [];
        session_destroy();
        echo json_encode(['message' => 'Logged out successfully.']);
        exit;
    }
}

http_response_code(400);
echo json_encode(['error' => 'Invalid auth request.']);
?>
