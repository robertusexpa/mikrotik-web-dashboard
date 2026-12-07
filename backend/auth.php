<?php
// Dikembangkan dengan bantuan AI: Claude Sonnet 5.5 (Anthropic)

const AUTH_IDLE_SECONDS = 7200;   // sesi habis setelah 2 jam tidak aktif
const AUTH_MAX_FAILS = 5;         // gagal login maksimal
const AUTH_LOCK_SECONDS = 300;    // dikunci 5 menit

function authStart(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_name('labnet_sid');
    session_start();
}

function authUser(): ?string
{
    authStart();
    $user = $_SESSION['user'] ?? null;
    if ($user === null) {
        return null;
    }
    if (time() - ($_SESSION['last'] ?? 0) > AUTH_IDLE_SECONDS) {
        $_SESSION = [];
        session_destroy();
        return null;
    }
    $_SESSION['last'] = time();
    return $user;
}

function requireLogin(): string
{
    $user = authUser();
    if ($user === null) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Belum login.']);
        exit;
    }
    return $user;
}

function authReply(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

function lockFile(string $user): string
{
    $key = md5(($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $user);
    return sys_get_temp_dir() . '/labnet_lock_' . $key . '.json';
}

// ---- Endpoint login/logout/me (hanya jika file ini dipanggil langsung) ----
if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'auth.php') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    $action = $_GET['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];

    if ($action === 'me' && $method === 'GET') {
        $user = authUser();
        if ($user === null) {
            authReply(401, ['success' => false, 'message' => 'Belum login.']);
        }
        authReply(200, ['success' => true, 'user' => $user]);
    }

    if ($action === 'logout' && $method === 'POST') {
        authStart();
        $_SESSION = [];
        session_destroy();
        authReply(200, ['success' => true]);
    }

    if ($action === 'login' && $method === 'POST') {
        $usersFile = __DIR__ . '/users.local.php';
        if (!is_readable($usersFile)) {
            authReply(500, ['success' => false, 'message' => 'Pengguna belum dibuat. Jalankan: php backend/make-users.php']);
        }
        $users = require $usersFile;

        $input = json_decode(file_get_contents('php://input'), true);
        $username = is_array($input) ? ($input['username'] ?? '') : '';
        $password = is_array($input) ? ($input['password'] ?? '') : '';

        if (!is_string($username) || !is_string($password)
            || $username === '' || strlen($username) > 20 || strlen($password) > 200) {
            authReply(400, ['success' => false, 'message' => 'Username dan password wajib diisi.']);
        }

        // Batasi percobaan login
        $lock = lockFile($username);
        $state = is_readable($lock) ? json_decode(file_get_contents($lock), true) : null;
        if (is_array($state) && ($state['count'] ?? 0) >= AUTH_MAX_FAILS
            && time() - ($state['first'] ?? 0) < AUTH_LOCK_SECONDS) {
            authReply(429, ['success' => false, 'message' => 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.']);
        }

        $hash = $users[$username] ?? password_hash('tidak-dipakai', PASSWORD_DEFAULT);
        $valid = isset($users[$username]) && password_verify($password, $hash);

        if (!$valid) {
            $fresh = !is_array($state) || time() - ($state['first'] ?? 0) >= AUTH_LOCK_SECONDS;
            $state = $fresh
                ? ['count' => 1, 'first' => time()]
                : ['count' => ($state['count'] ?? 0) + 1, 'first' => $state['first']];
            file_put_contents($lock, json_encode($state));
            usleep(500000);
            authReply(401, ['success' => false, 'message' => 'Username atau password salah.']);
        }

        @unlink($lock);
        authStart();
        session_regenerate_id(true);
        $_SESSION['user'] = $username;
        $_SESSION['last'] = time();
        authReply(200, ['success' => true, 'user' => $username]);
    }

    authReply(405, ['success' => false, 'message' => 'Permintaan tidak dikenal.']);
}
