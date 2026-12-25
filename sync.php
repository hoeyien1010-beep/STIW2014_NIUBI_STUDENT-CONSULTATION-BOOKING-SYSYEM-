<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

try {
    $pdo = db();
    $userId = isset($_GET['userId']) && trim((string) $_GET['userId']) !== ''
        ? strtoupper(trim((string) $_GET['userId']))
        : null;
    respond(buildSnapshot($pdo, $userId));
} catch (Throwable $e) {
    fail('Database error: ' . $e->getMessage(), 500);
}
