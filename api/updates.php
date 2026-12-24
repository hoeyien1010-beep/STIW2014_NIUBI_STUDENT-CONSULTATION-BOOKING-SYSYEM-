<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        fail('Method not allowed', 405);
    }

    $pdo = db();
    $b = jsonInput();
    $action = (string) ($b['action'] ?? '');
    $userId = strtoupper(trim((string) ($b['userId'] ?? ($_SESSION['user_id'] ?? ''))));

    if ($userId === '') {
        fail('User ID is required.', 400);
    }

    if ($action === 'add') {
        $type = (string) ($b['type'] ?? 'Reset');
        $key = (string) ($b['key'] ?? '');
        $params = is_array($b['params'] ?? null) ? $b['params'] : [];
        if ($key !== '') {
            addUpdateRow($pdo, $type, $key, $params, $userId);
        }
        respond(['ok' => true, 'snapshot' => buildSnapshot($pdo, $userId)]);
    }

    if ($action === 'mark_all_read') {
        $pdo->prepare('UPDATE updates SET is_read = 1 WHERE user_id = :uid')->execute([':uid' => $userId]);
        respond(['ok' => true, 'snapshot' => buildSnapshot($pdo, $userId)]);
    }

    if ($action === 'clear') {
        $pdo->prepare('DELETE FROM updates WHERE user_id = :uid')->execute([':uid' => $userId]);
        respond(['ok' => true, 'snapshot' => buildSnapshot($pdo, $userId)]);
    }

    fail('Unknown updates action', 400);
} catch (Throwable $e) {
    fail('Database error: ' . $e->getMessage(), 500);
}
