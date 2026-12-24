<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

try {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $rows = $pdo->query(
            'SELECT id, type, lecturer_name, lecturer_id, subject, consultation_date,
                    start_time, end_time, mode, status, room, meeting_link
             FROM slots
             ORDER BY consultation_date, start_time, id'
        )->fetchAll();
        respond(['ok' => true, 'slots' => array_map('mapSlot', $rows)]);
    }

    if ($method === 'POST') {
        $b = jsonInput();
        $id = trim((string) ($b['id'] ?? ('SL' . round(microtime(true) * 1000))));
        $type = ($b['type'] ?? 'Lecturer') === 'Counseling' ? 'Counseling' : 'Lecturer';
        $lecturerId = trim((string) ($b['lecturerId'] ?? ($_SESSION['user_id'] ?? '')));
        $lecturerName = trim((string) ($b['lecturerName'] ?? ''));
        $subject = trim((string) ($b['subject'] ?? ''));
        $date = trim((string) ($b['date'] ?? ''));
        $start = toSqlTime($b['startTime'] ?? null);
        $end = toSqlTime($b['endTime'] ?? null);
        $mode = ($b['mode'] ?? 'Online') === 'Face-to-Face' ? 'Face-to-Face' : 'Online';
        $room = trim((string) ($b['room'] ?? ''));
        $link = trim((string) ($b['meetingLink'] ?? ''));

        if ($lecturerName === '' || $subject === '' || $date === '' || !$start || !$end) {
            fail('Missing required slot fields.', 400);
        }
        if ($end <= $start) {
            fail('End time must be after start time.', 400);
        }

        // Prevent overlapping slot for the same lecturer on the same date
        $clStmt = $pdo->prepare(
            'SELECT id, consultation_date, start_time, end_time
             FROM slots
             WHERE consultation_date = :d
               AND ((:lid <> \'\' AND lecturer_id = :lid2) OR lecturer_name = :lname)
               AND start_time < :end_t AND :start_t < end_time
             LIMIT 1'
        );
        $clStmt->execute([
            ':d' => $date,
            ':lid' => $lecturerId,
            ':lid2' => $lecturerId,
            ':lname' => $lecturerName,
            ':end_t' => $end,
            ':start_t' => $start,
        ]);
        if ($cl = $clStmt->fetch()) {
            fail(
                sprintf(
                    'Overlaps an existing slot on %s (%s–%s).',
                    $cl['consultation_date'],
                    fmtTime($cl['start_time']),
                    fmtTime($cl['end_time'])
                ),
                409
            );
        }

        $ins = $pdo->prepare(
            'INSERT INTO slots (id, type, lecturer_name, lecturer_id, subject, consultation_date,
                                start_time, end_time, mode, status, room, meeting_link)
             VALUES (:id, :type, :lname, :lid, :subj, :d, :st, :en, :mode, \'Open\', :room, :link)'
        );
        $ins->execute([
            ':id' => $id,
            ':type' => $type,
            ':lname' => $lecturerName,
            ':lid' => $lecturerId !== '' ? $lecturerId : null,
            ':subj' => $subject,
            ':d' => $date,
            ':st' => $start,
            ':en' => $end,
            ':mode' => $mode,
            ':room' => $mode === 'Face-to-Face' && $room !== '' ? $room : null,
            ':link' => $mode === 'Online' && $link !== '' ? $link : null,
        ]);

        respond([
            'ok' => true,
            'id' => $id,
            'snapshot' => buildSnapshot($pdo, $lecturerId !== '' ? $lecturerId : null),
        ], 201);
    }

    if ($method === 'DELETE') {
        $id = trim((string) ($_GET['id'] ?? ''));
        if ($id === '') {
            fail('Slot ID is required.', 400);
        }

        $stmt = $pdo->prepare('SELECT status FROM slots WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $slot = $stmt->fetch();
        if (!$slot) {
            fail('Slot not found.', 404);
        }

        $act = $pdo->prepare(
            "SELECT COUNT(*) FROM requests WHERE slot_id = :id AND status IN ('Pending','Approved')"
        );
        $act->execute([':id' => $id]);
        if ($slot['status'] === 'Booked' || (int) $act->fetchColumn() > 0) {
            fail('Cannot delete a booked or requested slot.', 409);
        }

        $del = $pdo->prepare('DELETE FROM slots WHERE id = :id');
        $del->execute([':id' => $id]);

        respond([
            'ok' => true,
            'snapshot' => buildSnapshot($pdo),
        ]);
    }

    fail('Method not allowed', 405);
} catch (Throwable $e) {
    fail('Database error: ' . $e->getMessage(), 500);
}
