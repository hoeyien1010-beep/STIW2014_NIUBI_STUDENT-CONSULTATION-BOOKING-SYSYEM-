<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function dbConfig(): array
{
    $host = getenv('DB_HOST');
    $port = getenv('DB_PORT');
    $name = getenv('DB_NAME');
    $user = getenv('DB_USER');
    $pass = getenv('DB_PASS');

    return [
        'host' => ($host !== false && $host !== '') ? $host : '127.0.0.1',
        'port' => ($port !== false && $port !== '') ? (int) $port : 3307,
        'portExplicit' => ($port !== false && $port !== ''),
        'name' => ($name !== false && $name !== '') ? $name : 'universitydb',
        'user' => ($user !== false && $user !== '') ? $user : 'root',
        'pass' => $pass !== false ? $pass : '',
    ];
}

function importSqlFile(PDO $pdo, string $filePath): void
{
    if (!is_file($filePath)) {
        return;
    }
    $sql = file_get_contents($filePath);
    if ($sql === false) {
        return;
    }

    $lines = preg_split('/\R/', $sql) ?: [];
    $delimiter = ';';
    $buffer = '';

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        if (preg_match('/^DELIMITER\s+(\S+)$/i', $trimmed, $m)) {
            $delimiter = $m[1];
            continue;
        }

        $buffer .= $line . "\n";
        $bufferTrimmed = rtrim($buffer);
        $delimLen = strlen($delimiter);
        if ($delimLen > 0 && str_ends_with($bufferTrimmed, $delimiter)) {
            $stmt = trim(substr($bufferTrimmed, 0, -$delimLen));
            $buffer = '';
            if ($stmt !== '') {
                $pdo->exec($stmt);
            }
        }
    }

    $remaining = trim($buffer);
    if ($remaining !== '') {
        $pdo->exec($remaining);
    }
}

function ensureDatabaseReady(PDO $pdo, string $dbName): void
{
    $safeDb = str_replace('`', '``', $dbName);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$safeDb}`");

    $tableCheck = $pdo->query("SHOW TABLES LIKE 'users'");
    $hasUsersTable = $tableCheck !== false && $tableCheck->fetchColumn() !== false;

    $dbDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database';
    if (!$hasUsersTable) {
        importSqlFile($pdo, $dbDir . DIRECTORY_SEPARATOR . 'schema.sql');
        importSqlFile($pdo, $dbDir . DIRECTORY_SEPARATOR . 'seed.sql');
        return;
    }

    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount === 0) {
        importSqlFile($pdo, $dbDir . DIRECTORY_SEPARATOR . 'seed.sql');
    }
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = dbConfig();
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $portsToTry = [$cfg['port']];
    if (!$cfg['portExplicit']) {
        $fallback = $cfg['port'] === 3307 ? 3306 : 3307;
        $portsToTry[] = $fallback;
    }

    $conn = null;
    $lastError = null;
    foreach ($portsToTry as $port) {
        try {
            $serverDsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $cfg['host'], $port);
            $conn = new PDO($serverDsn, $cfg['user'], $cfg['pass'], $options);
            break;
        } catch (PDOException $e) {
            $lastError = $e;
        }
    }

    if (!$conn instanceof PDO) {
        throw $lastError ?? new RuntimeException('Unable to connect to MySQL database.');
    }

    ensureDatabaseReady($conn, $cfg['name']);
    $pdo = $conn;
    return $pdo;
}

function respond(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(string $message, int $status = 400, array $extra = []): never
{
    respond(array_merge(['ok' => false, 'error' => $message], $extra), $status);
}

function jsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function fmtTime(?string $t): string
{
    if ($t === null || $t === '') {
        return '';
    }
    return substr($t, 0, 5);
}

function toSqlTime(?string $t): ?string
{
    if ($t === null || trim($t) === '') {
        return null;
    }
    $t = trim($t);
    return strlen($t) === 5 ? $t . ':00' : $t;
}

function toMillis(?string $dt): int
{
    if ($dt === null || $dt === '') {
        return (int) round(microtime(true) * 1000);
    }
    $ts = strtotime($dt);
    return $ts !== false ? $ts * 1000 : (int) round(microtime(true) * 1000);
}

function mapUser(array $row): array
{
    return [
        'id' => (string) $row['id'],
        'name' => (string) $row['name'],
        'role' => (string) $row['role'],
        'email' => $row['email'] ?? '',
        'dept' => $row['dept'] ?? '',
        'office' => $row['office'] ?? '',
        'phone' => $row['phone'] ?? '',
        'subject' => $row['subject'] ?? '',
        'bio' => $row['bio'] ?? '',
        'avatarColor' => $row['avatar_color'] ?? '#dfe6ff',
    ];
}

function mapSlot(array $row): array
{
    $type = (string) $row['type'];
    return [
        'id' => (string) $row['id'],
        'type' => $type,
        'isCounseling' => $type === 'Counseling',
        'lecturerId' => $row['lecturer_id'] ?? '',
        'lecturerName' => (string) $row['lecturer_name'],
        'subject' => (string) $row['subject'],
        'date' => (string) $row['consultation_date'],
        'startTime' => fmtTime($row['start_time'] ?? null),
        'endTime' => fmtTime($row['end_time'] ?? null),
        'mode' => (string) $row['mode'],
        'status' => (string) $row['status'],
        'room' => $row['room'] ?? '',
        'meetingLink' => $row['meeting_link'] ?? '',
    ];
}

function mapRequest(array $row, ?array $change = null): array
{
    $req = [
        'id' => (string) $row['id'],
        'slotId' => $row['slot_id'] !== null && $row['slot_id'] !== '' ? (string) $row['slot_id'] : null,
        'isCustom' => (bool) ($row['is_custom'] ?? ($row['slot_id'] === null)),
        'studentId' => (string) $row['student_id'],
        'studentName' => (string) $row['student_name'],
        'lecturerId' => $row['lecturer_id'] ?? null,
        'lecturerName' => $row['lecturer_name'] ?? null,
        'targetType' => $row['target_type'] ?? null,
        'date' => $row['request_date'] ?? null,
        'startTime' => fmtTime($row['start_time'] ?? null) ?: null,
        'endTime' => fmtTime($row['end_time'] ?? null) ?: null,
        'mode' => $row['mode'] ?? null,
        'subject' => (string) ($row['subject'] ?? ''),
        'topic' => (string) ($row['topic'] ?? ''),
        'status' => (string) $row['status'],
        'rejectionReason' => (string) ($row['rejection_reason'] ?? ''),
        'cancelReason' => (string) ($row['cancel_reason'] ?? ''),
        'createdAt' => toMillis($row['created_at'] ?? null),
    ];

    if ($change !== null) {
        $req['changeRequest'] = [
            'id' => (int) $change['id'],
            'date' => (string) $change['new_date'],
            'startTime' => fmtTime($change['new_start_time'] ?? null),
            'endTime' => fmtTime($change['new_end_time'] ?? null),
            'mode' => (string) $change['mode'],
            'reason' => (string) $change['reason'],
            'requestedAt' => toMillis($change['requested_at'] ?? null),
        ];
    }

    return $req;
}

function mapUpdate(array $row): array
{
    $params = [];
    if (!empty($row['parameters'])) {
        $decoded = json_decode((string) $row['parameters'], true);
        if (is_array($decoded)) {
            $params = $decoded;
        }
    }
    return [
        'id' => (string) $row['id'],
        'type' => (string) $row['update_type'],
        'key' => (string) $row['update_key'],
        'params' => $params,
        'read' => (bool) $row['is_read'],
        'ts' => toMillis($row['created_at'] ?? null),
        'userId' => $row['user_id'] ?? null,
    ];
}

function addUpdateRow(PDO $pdo, string $type, string $key, array $params = [], ?string $userId = null): string
{
    $id = 'u' . round(microtime(true) * 1000) . substr(bin2hex(random_bytes(2)), 0, 3);
    $stmt = $pdo->prepare(
        'INSERT INTO updates (id, update_type, update_key, parameters, is_read, user_id)
         VALUES (:id, :type, :key, :params, 0, :user_id)'
    );
    $stmt->execute([
        ':id' => $id,
        ':type' => $type,
        ':key' => $key,
        ':params' => json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ':user_id' => $userId,
    ]);
    return $id;
}

function buildSnapshot(PDO $pdo, ?string $userId = null): array
{
    $sessionUserId = $userId ?? ($_SESSION['user_id'] ?? null);

    $users = array_map(
        'mapUser',
        $pdo->query(
            'SELECT id, name, role, email, dept, office, phone, subject, bio, avatar_color
             FROM users
             ORDER BY role, id'
        )->fetchAll()
    );

    $slots = array_map(
        'mapSlot',
        $pdo->query(
            'SELECT id, type, lecturer_name, lecturer_id, subject, consultation_date,
                    start_time, end_time, mode, status, room, meeting_link
             FROM slots
             ORDER BY consultation_date, start_time, id'
        )->fetchAll()
    );

    $pendingChanges = [];
    foreach ($pdo->query(
        "SELECT id, request_id, new_date, new_start_time, new_end_time, mode, reason, requested_at
         FROM change_requests
         WHERE status = 'Pending'
         ORDER BY id DESC"
    )->fetchAll() as $cr) {
        $rid = (string) $cr['request_id'];
        if (!isset($pendingChanges[$rid])) {
            $pendingChanges[$rid] = $cr;
        }
    }

    $requests = [];
    foreach ($pdo->query(
        'SELECT id, slot_id, is_custom, student_id, student_name, lecturer_name, lecturer_id,
                target_type, request_date, start_time, end_time, mode, subject, topic,
                status, rejection_reason, cancel_reason, created_at
         FROM requests
         ORDER BY created_at DESC, id DESC'
    )->fetchAll() as $r) {
        $rid = (string) $r['id'];
        $requests[] = mapRequest($r, $pendingChanges[$rid] ?? null);
    }

    $reminders = [];
    $updates = [];
    if ($sessionUserId !== null && $sessionUserId !== '') {
        $rStmt = $pdo->prepare('SELECT request_id FROM reminders WHERE student_id = :sid');
        $rStmt->execute([':sid' => $sessionUserId]);
        $reminders = array_map('strval', $rStmt->fetchAll(PDO::FETCH_COLUMN));

        $uStmt = $pdo->prepare(
            'SELECT id, update_type, update_key, parameters, is_read, created_at, user_id
             FROM updates
             WHERE user_id = :uid
             ORDER BY created_at DESC, id DESC
             LIMIT 30'
        );
        $uStmt->execute([':uid' => $sessionUserId]);
        $updates = array_map('mapUpdate', $uStmt->fetchAll());
    }

    $session = null;
    if ($sessionUserId !== null && $sessionUserId !== '') {
        foreach ($users as $u) {
            if ($u['id'] === $sessionUserId) {
                $session = [
                    'id' => $u['id'],
                    'userId' => $u['id'],
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'role' => $u['role'],
                ];
                break;
            }
        }
    }

    return [
        'ok' => true,
        'users' => $users,
        'slots' => $slots,
        'requests' => $requests,
        'reminders' => $reminders,
        'updates' => $updates,
        'session' => $session,
    ];
}
