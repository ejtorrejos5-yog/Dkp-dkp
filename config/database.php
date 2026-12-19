<?php
require_once __DIR__ . '/session.php';

// Bump this when adding new tables or columns so existing cloud DBs re-run migrations once.
const DKP_SCHEMA_VERSION = 2;

// Support single connection URL (DATABASE_URL, MYSQL_URL, or TIDB_URL) for TiDB Cloud / managed MySQL
$dbUrl    = getenv('DATABASE_URL') ?: (getenv('MYSQL_URL') ?: (getenv('TIDB_URL') ?: ''));
$host     = getenv('DB_HOST')      ?: (getenv('MYSQLHOST') ?: (getenv('TIDB_HOST') ?: '127.0.0.1'));
$port     = getenv('DB_PORT')      ?: (getenv('MYSQLPORT') ?: (getenv('TIDB_PORT') ?: ''));
$dbname   = getenv('DB_NAME')      ?: (getenv('MYSQLDATABASE') ?: (getenv('TIDB_DATABASE') ?: 'pickleball_tournament'));
$username = getenv('DB_USER')      ?: (getenv('MYSQLUSER') ?: (getenv('TIDB_USER') ?: 'root'));
$password = getenv('DB_PASS')      !== false ? getenv('DB_PASS')
          : (getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD')
          : (getenv('TIDB_PASSWORD') !== false ? getenv('TIDB_PASSWORD') : ''));
$useSsl   = in_array(strtolower((string)(getenv('DB_SSL') ?: '')), ['1', 'true', 'required', 'yes'], true);

if ($dbUrl !== '') {
    $parsed = parse_url($dbUrl);
    if (!empty($parsed['host'])) $host     = $parsed['host'];
    if (!empty($parsed['port'])) $port     = (string)$parsed['port'];
    if (!empty($parsed['path']) && ltrim($parsed['path'], '/') !== '') {
        $dbname = ltrim($parsed['path'], '/');
    }
    if (isset($parsed['user']))  $username = rawurldecode($parsed['user']);
    if (isset($parsed['pass']))  $password = rawurldecode($parsed['pass']);
    if (!empty($parsed['query']) && stripos($parsed['query'], 'ssl') !== false) {
        $useSsl = true;
    }
}

$isTiDb = (stripos($host, 'tidbcloud.com') !== false);
if ($port === '') {
    $port = $isTiDb ? '4000' : '3306';
}
if ($isTiDb) {
    $useSsl = true;
}

$pdoOptions = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_TIMEOUT => 10,
];

// Enable TLS automatically for TiDB Cloud, explicit DB_SSL=1, or any external cloud MySQL host
if ($useSsl || ($host !== '127.0.0.1' && $host !== 'localhost')) {
    $caBundle = trim((string)(getenv('DB_SSL_CA') ?: ''));
    if ($caBundle === '') {
        $candidates = [
            '/etc/ssl/certs/ca-certificates.crt', // Debian/Ubuntu (Render Docker php:8.2-apache)
            '/etc/pki/tls/certs/ca-bundle.crt',   // RHEL/CentOS/Fedora
            '/etc/ssl/cert.pem',                  // Alpine / macOS
            '/etc/ssl/ca-bundle.pem',             // openSUSE
            ini_get('openssl.cafile') ?: '',
            ini_get('curl.cainfo') ?: '',
        ];
        if (function_exists('openssl_get_cert_locations')) {
            $loc = openssl_get_cert_locations();
            if (!empty($loc['default_cert_file'])) {
                $candidates[] = $loc['default_cert_file'];
            }
        }
        foreach ($candidates as $candidate) {
            if ($candidate !== '' && is_file($candidate)) {
                $caBundle = $candidate;
                break;
            }
        }
    }

    if ($caBundle !== '' && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $caBundle;
    }
    if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
        $verifyEnv = getenv('DB_SSL_VERIFY');
        $verifyCert = ($verifyEnv !== false)
            ? in_array(strtolower($verifyEnv), ['1', 'true', 'yes'], true)
            : ($caBundle !== '');
        $pdoOptions[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = $verifyCert;
    }
}

try {
    try {
        // Connect directly to target database (works on managed cloud MySQL / TiDB Cloud)
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, $pdoOptions);
    } catch (PDOException $e) {
        $errCode = (int)($e->errorInfo[1] ?? 0);
        $isUnknownDb = ($errCode === 1049 || stripos($e->getMessage(), 'Unknown database') !== false);
        if (!$isUnknownDb) {
            throw $e;
        }
        // Create the database if it doesn't exist yet (e.g. fresh TiDB Cloud / local MySQL)
        $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $username, $password, $pdoOptions);
        $safeDb = str_replace('`', '``', $dbname);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$safeDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$safeDb`");
    }

    // Cache schema initialization per host/db/version so remote cloud DBs (TiDB) skip ~20 DDL round-trips on every request
    $schemaMarker = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR
        . 'dkp_schema_' . hash('sha256', "$host:$port/$dbname:v" . DKP_SCHEMA_VERSION) . '.ok';

    if (!is_file($schemaMarker)) {
        // Ensure base tables exist on fresh cloud/Docker databases
        $bracketsExisted = (bool)$pdo->query("SHOW TABLES LIKE 'brackets'")->fetchColumn();
        $pdo->exec("CREATE TABLE IF NOT EXISTS `brackets` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(10) NOT NULL UNIQUE,
            `game_limit` INT DEFAULT 10,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        if (!$bracketsExisted) {
            $pdo->exec("INSERT IGNORE INTO `brackets` (`name`) VALUES ('A'), ('B'), ('C'), ('D')");
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS `courts` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL DEFAULT 1,
            `name` VARCHAR(100) NOT NULL,
            `status` ENUM('available','in_use','maintenance') DEFAULT 'available',
            `bracket_id` INT DEFAULT NULL,
            `current_match_id` INT DEFAULT NULL,
            `current_playoff_id` INT DEFAULT NULL,
            `is_open_play` TINYINT(1) NOT NULL DEFAULT 0,
            `current_open_play_id` INT DEFAULT NULL,
            `prepared_match_id` INT DEFAULT NULL,
            `referee_token` VARCHAR(64) DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `teams` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL DEFAULT 1,
            `bracket_id` INT NOT NULL,
            `player1` VARCHAR(100) NOT NULL,
            `player2` VARCHAR(100) NOT NULL,
            `category` VARCHAR(30) NOT NULL DEFAULT 'mens_doubles',
            `is_checked_in` TINYINT(1) NOT NULL DEFAULT 1,
            `checked_in_at` TIMESTAMP NULL DEFAULT NULL,
            `is_checked_out` TINYINT(1) NOT NULL DEFAULT 0,
            `checked_out_at` TIMESTAMP NULL DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`bracket_id`) REFERENCES `brackets`(`id`) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `matches` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL DEFAULT 1,
            `bracket_id` INT NOT NULL,
            `court_id` INT DEFAULT NULL,
            `team1_id` INT NOT NULL,
            `team2_id` INT NOT NULL,
            `team1_score` INT DEFAULT NULL,
            `team2_score` INT DEFAULT NULL,
            `category` VARCHAR(30) NOT NULL DEFAULT 'mens_doubles',
            `status` ENUM('pending','in_progress','completed') DEFAULT 'pending',
            `played_at` TIMESTAMP NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`bracket_id`) REFERENCES `brackets`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`court_id`) REFERENCES `courts`(`id`) ON DELETE SET NULL,
            FOREIGN KEY (`team1_id`) REFERENCES `teams`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`team2_id`) REFERENCES `teams`(`id`) ON DELETE CASCADE
        )");

        // Playoffs table (Round of 16, Quarterfinals, Semifinals, Finals, 3rd Place)
        $pdo->exec("CREATE TABLE IF NOT EXISTS `playoffs` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL DEFAULT 1,
            `round` ENUM('round_of_16','quarterfinals','semifinals','finals','third_place') NOT NULL,
            `match_number` INT NOT NULL,
            `team1_id` INT DEFAULT NULL,
            `team2_id` INT DEFAULT NULL,
            `team1_seed` VARCHAR(30) DEFAULT NULL,
            `team2_seed` VARCHAR(30) DEFAULT NULL,
            `team1_score` INT DEFAULT NULL,
            `team2_score` INT DEFAULT NULL,
            `winner_team_id` INT DEFAULT NULL,
            `court_id` INT DEFAULT NULL,
            `category` VARCHAR(30) NOT NULL DEFAULT 'mens_doubles',
            `status` ENUM('pending','in_progress','completed') DEFAULT 'pending',
            `played_at` TIMESTAMP NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`team1_id`) REFERENCES `teams`(`id`) ON DELETE SET NULL,
            FOREIGN KEY (`team2_id`) REFERENCES `teams`(`id`) ON DELETE SET NULL,
            FOREIGN KEY (`winner_team_id`) REFERENCES `teams`(`id`) ON DELETE SET NULL,
            FOREIGN KEY (`court_id`) REFERENCES `courts`(`id`) ON DELETE SET NULL
        )");

        // Upgrade older databases missing newer columns
        $cols = $pdo->query("SHOW COLUMNS FROM `courts`")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('bracket_id', $cols)) {
            $pdo->exec("ALTER TABLE `courts` ADD COLUMN `bracket_id` INT DEFAULT NULL");
            $pdo->exec("ALTER TABLE `courts` ADD CONSTRAINT fk_court_bracket FOREIGN KEY (`bracket_id`) REFERENCES `brackets`(`id`) ON DELETE SET NULL");
        }
        if (!in_array('current_match_id', $cols)) {
            $pdo->exec("ALTER TABLE `courts` ADD COLUMN `current_match_id` INT DEFAULT NULL");
            $pdo->exec("ALTER TABLE `courts` ADD CONSTRAINT fk_court_match FOREIGN KEY (`current_match_id`) REFERENCES `matches`(`id`) ON DELETE SET NULL");
        }
        if (!in_array('current_playoff_id', $cols)) {
            $pdo->exec("ALTER TABLE `courts` ADD COLUMN `current_playoff_id` INT DEFAULT NULL");
            $pdo->exec("ALTER TABLE `courts` ADD CONSTRAINT fk_court_playoff FOREIGN KEY (`current_playoff_id`) REFERENCES `playoffs`(`id`) ON DELETE SET NULL");
        }
        if (!in_array('is_open_play', $cols)) {
            $pdo->exec("ALTER TABLE `courts` ADD COLUMN `is_open_play` TINYINT(1) NOT NULL DEFAULT 0");
        }
        if (!in_array('current_open_play_id', $cols)) {
            $pdo->exec("ALTER TABLE `courts` ADD COLUMN `current_open_play_id` INT DEFAULT NULL");
        }
        if (!in_array('prepared_match_id', $cols)) {
            $pdo->exec("ALTER TABLE `courts` ADD COLUMN `prepared_match_id` INT DEFAULT NULL");
        }
        if (!in_array('referee_token', $cols)) {
            $pdo->exec("ALTER TABLE `courts` ADD COLUMN `referee_token` VARCHAR(64) DEFAULT NULL");
        }

        // Ensure every court has a unique referee token for mobile scoring
        $missingTokens = $pdo->query("SELECT id FROM `courts` WHERE referee_token IS NULL OR referee_token = ''")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($missingTokens)) {
            $tokStmt = $pdo->prepare("UPDATE `courts` SET referee_token = ? WHERE id = ?");
            foreach ($missingTokens as $cid) {
                $tokStmt->execute([bin2hex(random_bytes(16)), $cid]);
            }
        }

        // Ensure playoffs.round ENUM includes 'round_of_16' on existing databases
        $roundColInfo = $pdo->query("SHOW COLUMNS FROM `playoffs` LIKE 'round'")->fetch(PDO::FETCH_ASSOC);
        if ($roundColInfo && stripos($roundColInfo['Type'] ?? '', 'round_of_16') === false) {
            $pdo->exec("ALTER TABLE `playoffs` MODIFY COLUMN `round` ENUM('round_of_16','quarterfinals','semifinals','finals','third_place') NOT NULL");
        }

        // Add category column to teams, matches, and playoffs if not present
        foreach (['teams', 'matches', 'playoffs'] as $tbl) {
            $tCols = $pdo->query("SHOW COLUMNS FROM `$tbl`")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('category', $tCols)) {
                $pdo->exec("ALTER TABLE `$tbl` ADD COLUMN `category` VARCHAR(30) NOT NULL DEFAULT 'mens_doubles'");
            }
        }

        // Add check-in & soft check-out columns to teams if not present
        $teamCols = $pdo->query("SHOW COLUMNS FROM `teams`")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('is_checked_in', $teamCols)) {
            $pdo->exec("ALTER TABLE `teams` ADD COLUMN `is_checked_in` TINYINT(1) NOT NULL DEFAULT 1");
        }
        if (!in_array('checked_in_at', $teamCols)) {
            $pdo->exec("ALTER TABLE `teams` ADD COLUMN `checked_in_at` TIMESTAMP NULL DEFAULT NULL");
        }
        if (!in_array('is_checked_out', $teamCols)) {
            $pdo->exec("ALTER TABLE `teams` ADD COLUMN `is_checked_out` TINYINT(1) NOT NULL DEFAULT 0");
        }
        if (!in_array('checked_out_at', $teamCols)) {
            $pdo->exec("ALTER TABLE `teams` ADD COLUMN `checked_out_at` TIMESTAMP NULL DEFAULT NULL");
        }

        // Category status table (tracks active / ended state per category)
        $pdo->exec("CREATE TABLE IF NOT EXISTS `category_status` (
            `category` VARCHAR(30) PRIMARY KEY,
            `status` ENUM('active','ended') DEFAULT 'active',
            `ended_at` TIMESTAMP NULL
        )");
        $pdo->exec("INSERT IGNORE INTO `category_status` (`category`, `status`) VALUES ('mens_doubles','active'), ('womens_doubles','active'), ('mixed_doubles','active')");

        // Past tournaments archive table (for Recent Games)
        $pdo->exec("CREATE TABLE IF NOT EXISTS `past_tournaments` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL DEFAULT 1,
            `category` VARCHAR(30) NOT NULL,
            `category_label` VARCHAR(50) NOT NULL,
            `champion` VARCHAR(150) DEFAULT NULL,
            `silver` VARCHAR(150) DEFAULT NULL,
            `bronze` VARCHAR(150) DEFAULT NULL,
            `total_matches` INT DEFAULT 0,
            `summary_json` LONGTEXT NOT NULL,
            `ended_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        // Users table for Login & Registration
        $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `full_name` VARCHAR(100) NOT NULL,
            `username` VARCHAR(60) NOT NULL UNIQUE,
            `password_hash` VARCHAR(255) NOT NULL,
            `role` VARCHAR(30) DEFAULT 'organizer',
            `organizer_id` INT DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $userCols = $pdo->query("SHOW COLUMNS FROM `users`")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('organizer_id', $userCols)) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `organizer_id` INT DEFAULT NULL");
        }

        // Seed default admin account (admin / admin123) if not exists
        $adminChk = $pdo->prepare("SELECT id FROM `users` WHERE username = 'admin' LIMIT 1");
        $adminChk->execute();
        if (!$adminChk->fetch()) {
            $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO `users` (full_name, username, password_hash, role) VALUES ('System Admin', 'admin', ?, 'admin')")
                ->execute([$adminHash]);
        }

        // Seed default referee account (referee / referee123) if not exists
        $refChk = $pdo->prepare("SELECT id FROM `users` WHERE username = 'referee' LIMIT 1");
        $refChk->execute();
        if (!$refChk->fetch()) {
            $refHash = password_hash('referee123', PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO `users` (full_name, username, password_hash, role) VALUES ('Court Referee', 'referee', ?, 'referee')")
                ->execute([$refHash]);
        }

        // Multi-tenant isolation: add user_id to all data tables if not present
        foreach (['courts', 'teams', 'matches', 'playoffs', 'past_tournaments'] as $tbl) {
            $uCols = $pdo->query("SHOW COLUMNS FROM `$tbl`")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('user_id', $uCols)) {
                $pdo->exec("ALTER TABLE `$tbl` ADD COLUMN `user_id` INT NOT NULL DEFAULT 1");
            }
        }

        // Per-user category status table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `user_category_status` (
            `user_id` INT NOT NULL,
            `category` VARCHAR(30) NOT NULL,
            `status` ENUM('active','ended') DEFAULT 'active',
            `ended_at` TIMESTAMP NULL,
            PRIMARY KEY (`user_id`, `category`)
        )");

        // Open Play players queue table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `open_play_players` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL DEFAULT 1,
            `name` VARCHAR(100) NOT NULL,
            `skill_level` VARCHAR(30) NOT NULL DEFAULT 'open',
            `status` ENUM('waiting','playing','resting','checked_out') DEFAULT 'waiting',
            `games_played` INT NOT NULL DEFAULT 0,
            `wins` INT NOT NULL DEFAULT 0,
            `queued_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        // Open Play games table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `open_play_games` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL DEFAULT 1,
            `court_id` INT DEFAULT NULL,
            `court_name` VARCHAR(100) NOT NULL,
            `team1_p1_id` INT NOT NULL,
            `team1_p2_id` INT DEFAULT NULL,
            `team2_p1_id` INT NOT NULL,
            `team2_p2_id` INT DEFAULT NULL,
            `team1_score` INT DEFAULT NULL,
            `team2_score` INT DEFAULT NULL,
            `status` ENUM('in_progress','completed') DEFAULT 'in_progress',
            `started_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `ended_at` TIMESTAMP NULL DEFAULT NULL
        )");

        $opGameCols = $pdo->query("SHOW COLUMNS FROM `open_play_games`")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('court_id', $opGameCols)) {
            $pdo->exec("ALTER TABLE `open_play_games` ADD COLUMN `court_id` INT DEFAULT NULL AFTER `user_id`");
        }

        // Persistent 30-day login sessions table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `user_sessions` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `token_hash` VARCHAR(64) NOT NULL UNIQUE,
            `expires_at` TIMESTAMP NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_user_sessions_user` (`user_id`),
            INDEX `idx_user_sessions_exp` (`expires_at`)
        )");

        @file_put_contents($schemaMarker, (string)time());
    }

    // Auto-restore persistent 30-day login session from cookie if present
    if (PHP_SAPI !== 'cli') {
        dkp_restore_session_from_cookie($pdo);
    }

} catch(PDOException $e) {
    $isApi = (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false);
    if ($isApi) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
        exit;
    }
    die("Connection failed: " . $e->getMessage());
}

if (!function_exists('requireAuthUserId')) {
    function requireAuthUserId() {
        dkp_start_session();
        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized. Please sign in.']);
            exit;
        }
        if (($_SESSION['role'] ?? '') === 'referee') {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Forbidden. Referee accounts can only access Court & Score.']);
            exit;
        }
        return (int)$_SESSION['user_id'];
    }
}
?>
