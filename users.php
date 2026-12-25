<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        fail('Method not allowed', 405);
    }

    $pdo = db();
    $b = jsonInput();
    $id = strtoupper(trim((string) ($b['id'] ?? ($_SESSION['user_id'] ?? ''))));
    if ($id === '') {
        fail('User ID is required.', 400);
    }

    $allowed = [
        'dept' => 'dept',
        'office' => 'office',
        'email' => 'email',
        'phone' => 'phone',
        'subject' => 'subject',
        'bio' => 'bio',
        'avatarColor' => 'avatar_color',
    ];

    $sets = [];
    $params = [':id' => $id];
    foreach ($allowed as $jsKey => $col) {
        if (array_key_exists($jsKey, $b)) {
            $val = trim((string) $b[$jsKey]);
            $sets[] = "$col = :$col";
            $params[":$col"] = ($col === 'email' && $val === '') ? null : $val;
        }
    }

    if (empty($sets)) {
        respond(['ok' => true, 'snapshot' => buildSnapshot($pdo, $id)]);
    }

    $sql = 'UPDATE users SET ' . implode(', ', $sets) . ' WHERE UPPER(id) = :id';
    $pdo->prepare($sql)->execute($params);

    respond(['ok' => true, 'snapshot' => buildSnapshot($pdo, $id)]);
} catch (Throwable $e) {
    fail('Database error: ' . $e->getMessage(), 500);
}
