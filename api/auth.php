<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

try {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'me';
        if ($action === 'me') {
            $uid = $_SESSION['user_id'] ?? null;
            if (!$uid) {
                respond(['ok' => true, 'user' => null]);
            }
            $stmt = $pdo->prepare(
                'SELECT id, name, role, email, dept, office, phone, subject, bio, avatar_color
                 FROM users WHERE id = :id'
            );
            $stmt->execute([':id' => $uid]);
            $row = $stmt->fetch();
            respond(['ok' => true, 'user' => $row ? mapUser($row) : null]);
        }
        fail('Unknown GET action', 404);
    }

    if ($method !== 'POST') {
        fail('Method not allowed', 405);
    }

    $body = jsonInput();
    $action = (string) ($body['action'] ?? '');

    if ($action === 'login') {
        $id = strtoupper(trim((string) ($body['id'] ?? '')));
        $password = (string) ($body['password'] ?? '');
        $role = strtolower(trim((string) ($body['role'] ?? '')));

        if ($id === '' || $password === '') {
            fail('Please enter both your ID and password.', 400);
        }

        $stmt = $pdo->prepare(
            'SELECT id, name, role, email, password_hash, dept, office, phone, subject, bio, avatar_color
             FROM users WHERE UPPER(id) = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, (string) $row['password_hash'])) {
            fail('Invalid ID, password, or role.', 401);
        }

        $dbRole = strtolower((string) $row['role']);
        if ($role !== '' && $dbRole !== $role) {
            fail('Invalid ID, password, or role.', 401);
        }

        $_SESSION['user_id'] = (string) $row['id'];
        $_SESSION['role'] = $dbRole;

        respond([
            'ok' => true,
            'user' => mapUser($row),
            'snapshot' => buildSnapshot($pdo, (string) $row['id']),
        ]);
    }

    if ($action === 'register') {
        $id = strtoupper(trim((string) ($body['id'] ?? '')));
        $name = trim((string) ($body['name'] ?? ''));
        $email = trim((string) ($body['email'] ?? ''));
        $role = strtolower(trim((string) ($body['role'] ?? '')));
        $password = (string) ($body['password'] ?? '');

        if (!in_array($role, ['student', 'lecturer', 'counselor'], true)) {
            fail('Invalid role selected.', 400);
        }
        if ($id === '' || $name === '' || $password === '') {
            fail('ID, name, and password are required.', 400);
        }
        if ($role === 'student' && !preg_match('/^S\d{4}$/', $id)) {
            fail('Student ID must start with S followed by 4 digits (e.g., S1005).', 400);
        }
        if ($role === 'lecturer' && !preg_match('/^L\d{4}$/', $id)) {
            fail('Lecturer ID must start with L followed by 4 digits (e.g., L2005).', 400);
        }

        $validPw = strlen($password) >= 8
            && preg_match_all('/[0-9]/', $password) >= 2
            && preg_match('/[^A-Za-z0-9\s]/', $password);
        if (!$validPw) {
            fail('Password must have at least 8 characters, 2 numbers, and 1 symbol.', 400);
        }

        $check = $pdo->prepare('SELECT id FROM users WHERE UPPER(id) = :id LIMIT 1');
        $check->execute([':id' => $id]);
        if ($check->fetch()) {
            fail('This ID is already registered.', 409);
        }

        $emailVal = $email !== '' ? $email : null;
        if ($emailVal !== null) {
            $eCheck = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
            $eCheck->execute([':email' => $emailVal]);
            if ($eCheck->fetch()) {
                fail('This email is already registered.', 409);
            }
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $ins = $pdo->prepare(
            'INSERT INTO users (id, name, role, email, password_hash)
             VALUES (:id, :name, :role, :email, :hash)'
        );
        $ins->execute([
            ':id' => $id,
            ':name' => $name,
            ':role' => $role,
            ':email' => $emailVal,
            ':hash' => $hash,
        ]);

        respond(['ok' => true, 'user' => [
            'id' => $id,
            'name' => $name,
            'role' => $role,
            'email' => $email,
        ]], 201);
    }

    if ($action === 'change_password') {
        $id = strtoupper(trim((string) ($body['id'] ?? ($_SESSION['user_id'] ?? ''))));
        $current = (string) ($body['currentPassword'] ?? '');
        $newPw = (string) ($body['newPassword'] ?? '');

        if ($id === '' || $current === '' || $newPw === '') {
            fail('Please fill in all password fields.', 400);
        }
        if (strlen($newPw) < 6) {
            fail('New password must be at least 6 characters.', 400);
        }
        if ($newPw === $current) {
            fail('New password must be different from your current password.', 400);
        }

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE UPPER(id) = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($current, (string) $row['password_hash'])) {
            fail('Current password is incorrect.', 401);
        }

        $upd = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE UPPER(id) = :id');
        $upd->execute([':hash' => password_hash($newPw, PASSWORD_DEFAULT), ':id' => $id]);

        respond(['ok' => true]);
    }

    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        respond(['ok' => true]);
    }

    fail('Unknown action', 400);
} catch (Throwable $e) {
    fail('Database error: ' . $e->getMessage(), 500);
}
