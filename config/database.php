<?php
$host     = getenv('DB_HOST')     ?: (getenv('MYSQLHOST')     ?: '127.0.0.1');
$port     = getenv('DB_PORT')     ?: (getenv('MYSQLPORT')     ?: '3306');
$dbname   = getenv('DB_NAME')     ?: (getenv('MYSQLDATABASE') ?: 'pickleball_tournament');
$username = getenv('DB_USER')     ?: (getenv('MYSQLUSER')     ?: 'root');
$password = getenv('DB_PASS')     !== false ? getenv('DB_PASS') : (getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : '');

try {
    try {
        // Connect directly to target database (works on managed cloud MySQL where CREATE DATABASE may be restricted)
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        // Fallback for local/fresh servers: create the database if it doesn't exist yet
        $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$dbname`");
    }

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

    // Add bracket_id column to courts if it doesn't exist
    $cols = $pdo->query("SHOW COLUMNS FROM courts")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('bracket_id', $cols)) {
        $pdo->exec("ALTER TABLE courts ADD COLUMN `bracket_id` INT DEFAULT NULL");
        $pdo->exec("ALTER TABLE courts ADD CONSTRAINT fk_court_bracket FOREIGN KEY (`bracket_id`) REFERENCES `brackets`(`id`) ON DELETE SET NULL");
    }
    // Add current_match_id to courts if not present
    if (!in_array('current_match_id', $cols)) {
        $pdo->exec("ALTER TABLE courts ADD COLUMN `current_match_id` INT DEFAULT NULL");
        $pdo->exec("ALTER TABLE courts ADD CONSTRAINT fk_court_match FOREIGN KEY (`current_match_id`) REFERENCES `matches`(`id`) ON DELETE SET NULL");
    }

    // Playoffs table (Quarterfinals, Semifinals, Finals, 3rd Place)
    $pdo->exec("CREATE TABLE IF NOT EXISTS `playoffs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `round` ENUM('quarterfinals','semifinals','finals','third_place') NOT NULL,
        `match_number` INT NOT NULL,
        `team1_id` INT DEFAULT NULL,
        `team2_id` INT DEFAULT NULL,
        `team1_seed` VARCHAR(30) DEFAULT NULL,
        `team2_seed` VARCHAR(30) DEFAULT NULL,
        `team1_score` INT DEFAULT NULL,
        `team2_score` INT DEFAULT NULL,
        `winner_team_id` INT DEFAULT NULL,
        `court_id` INT DEFAULT NULL,
        `status` ENUM('pending','in_progress','completed') DEFAULT 'pending',
        `played_at` TIMESTAMP NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`team1_id`) REFERENCES `teams`(`id`) ON DELETE SET NULL,
        FOREIGN KEY (`team2_id`) REFERENCES `teams`(`id`) ON DELETE SET NULL,
        FOREIGN KEY (`winner_team_id`) REFERENCES `teams`(`id`) ON DELETE SET NULL,
        FOREIGN KEY (`court_id`) REFERENCES `courts`(`id`) ON DELETE SET NULL
    )");

    // Add current_playoff_id to courts if not present
    if (!in_array('current_playoff_id', $cols)) {
        $pdo->exec("ALTER TABLE courts ADD COLUMN `current_playoff_id` INT DEFAULT NULL");
        $pdo->exec("ALTER TABLE courts ADD CONSTRAINT fk_court_playoff FOREIGN KEY (`current_playoff_id`) REFERENCES `playoffs`(`id`) ON DELETE SET NULL");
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
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Seed default admin account (admin / admin123) if not exists
    $adminChk = $pdo->prepare("SELECT id FROM users WHERE username = 'admin' LIMIT 1");
    $adminChk->execute();
    if (!$adminChk->fetch()) {
        $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (full_name, username, password_hash, role) VALUES ('System Admin', 'admin', ?, 'admin')")
            ->execute([$adminHash]);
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
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized. Please sign in.']);
            exit;
        }
        return (int)$_SESSION['user_id'];
    }
}
?>