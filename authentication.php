<?php
// this file just provides some helper functions for authentication and authorization and checking user permissions and login status

session_start();
require_once __DIR__ . DIRECTORY_SEPARATOR . 'db.php';

function getRelativePath($filename) {
    $current_dir = substr(__DIR__, strlen($_SERVER['DOCUMENT_ROOT']));
    return $current_dir . DIRECTORY_SEPARATOR . $filename;
}

function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) { return null; }
    try {
        $pdo = getPdoConnection();
        $stmt = $pdo->prepare('SELECT user_id, username, is_admin, volunteer_id FROM users WHERE user_id = :id');
        $stmt->execute([':id' => (int)$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    } catch (Throwable $e) { return null; }
}

function requireLogin(): array {
    $user = currentUser();
    if (!$user) {
        header('Location: ' . getRelativePath('login.php')); // this doesn't work in some environments, so you might get a 404
        exit();
    }
    return $user;
}

function requireAdmin(): array {
    $user = requireLogin();
    if ((int)$user['is_admin'] !== 1) {
        header('HTTP/1.1 403 Forbidden');
        echo 'Administrator privileges required.';
        exit();
    }
    return $user;
}

function requireAdminOrSelfVolunteer(int $volunteerId): array {
    $user = requireLogin();
    if ((int)$user['is_admin'] === 1) { return $user; }
    if (!empty($user['volunteer_id']) && (int)$user['volunteer_id'] === $volunteerId) { return $user; }
    header('HTTP/1.1 403 Forbidden');
    echo 'Not authorized.';
    exit();
}

