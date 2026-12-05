<?php
/**
 * Persistent 30-day session & "Remember Me" token helper.
 * Ensures users stay logged in even after closing the app or shutting down
 * their laptop for days, as long as the database is persistent.
 */

const DKP_REMEMBER_COOKIE = 'dkp_remember';
const DKP_REMEMBER_DAYS   = 30;

function dkp_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $lifetime = DKP_REMEMBER_DAYS * 86400;
        @ini_set('session.gc_maxlifetime', (string)$lifetime);
        @session_set_cookie_params([
            'lifetime' => $lifetime,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function dkp_issue_remember_token(PDO $pdo, int $userId): void
{
    try {
        $rawToken  = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', time() + (DKP_REMEMBER_DAYS * 86400));

        // Clean up expired tokens occasionally
        $pdo->exec("DELETE FROM user_sessions WHERE expires_at < NOW()");

        $stmt = $pdo->prepare("INSERT INTO user_sessions (user_id, token_hash, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $tokenHash, $expiresAt]);

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        setcookie(DKP_REMEMBER_COOKIE, $rawToken, [
            'expires'  => time() + (DKP_REMEMBER_DAYS * 86400),
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } catch (Throwable $e) {
        // Non-fatal: regular PHP session still works
    }
}

function dkp_restore_session_from_cookie(PDO $pdo): void
{
    dkp_start_session();
    if (!empty($_SESSION['user_id'])) return;
    $rawToken = $_COOKIE[DKP_REMEMBER_COOKIE] ?? '';
    if (!$rawToken || strlen($rawToken) < 32) return;

    try {
        $tokenHash = hash('sha256', $rawToken);
        $stmt = $pdo->prepare("
            SELECT u.id, u.username, u.full_name, u.role, u.organizer_id, s.id AS session_id
            FROM user_sessions s
            JOIN users u ON s.user_id = u.id
            WHERE s.token_hash = ? AND s.expires_at > NOW()
            LIMIT 1
        ");
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return;

        $_SESSION['user_id']      = (int)$row['id'];
        $_SESSION['username']     = $row['username'];
        $_SESSION['full_name']    = $row['full_name'];
        $_SESSION['role']         = $row['role'] ?? 'organizer';
        $_SESSION['organizer_id'] = !empty($row['organizer_id']) ? (int)$row['organizer_id'] : null;

        // Extend sliding expiration by 30 days
        $newExp = date('Y-m-d H:i:s', time() + (DKP_REMEMBER_DAYS * 86400));
        $pdo->prepare("UPDATE user_sessions SET expires_at = ? WHERE id = ?")->execute([$newExp, (int)$row['session_id']]);
    } catch (Throwable $e) {
        // Ignore if table not ready yet
    }
}

function dkp_clear_remember_token(PDO $pdo): void
{
    $rawToken = $_COOKIE[DKP_REMEMBER_COOKIE] ?? '';
    if ($rawToken) {
        try {
            $tokenHash = hash('sha256', $rawToken);
            $pdo->prepare("DELETE FROM user_sessions WHERE token_hash = ?")->execute([$tokenHash]);
        } catch (Throwable $e) {}
        setcookie(DKP_REMEMBER_COOKIE, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
