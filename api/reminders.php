<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        fail('Method not allowed', 405);
    }

    $pdo = db();
    $b = jsonInput();
    $requestId = trim((string) ($b['requestId'] ?? ''));
    $studentId = strtoupper(trim((string) ($b['studentId'] ?? ($_SESSION['user_id'] ?? ''))));
    $enabled = !empty($b['enabled']);

    if ($requestId === '' || $studentId === '') {
        fail('requestId and studentId are required.', 400);
    }

    if ($enabled) {
        $pdo->prepare(
            'INSERT IGNORE INTO reminders (request_id, student_id) VALUES (:rid, :sid)'
        )->execute([':rid' => $requestId, ':sid' => $studentId]);
    } else {
        $pdo->prepare(
            'DELETE FROM reminders WHERE request_id = :rid AND student_id = :sid'
        )->execute([':rid' => $requestId, ':sid' => $studentId]);
    }

    respond(['ok' => true, 'snapshot' => buildSnapshot($pdo, $studentId)]);
} catch (Throwable $e) {
    fail('Database error: ' . $e->getMessage(), 500);
}
