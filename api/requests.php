<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

try {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        respond(['ok' => true, 'requests' => buildSnapshot($pdo)['requests']]);
    }

    if ($method !== 'POST') {
        fail('Method not allowed', 405);
    }

    $b = jsonInput();
    $action = (string) ($b['action'] ?? '');

    if ($action === 'book') {
        $slotId = trim((string) ($b['slotId'] ?? ''));
        $studentId = trim((string) ($b['studentId'] ?? ($_SESSION['user_id'] ?? '')));
        $studentName = trim((string) ($b['studentName'] ?? ''));
        $topic = trim((string) ($b['topic'] ?? ''));
        $simulateConflict = !empty($b['simulateConflict']);
        $reqId = trim((string) ($b['id'] ?? ('r' . round(microtime(true) * 1000))));

        if ($slotId === '' || $studentId === '' || $topic === '') {
            fail('Missing required booking fields.', 400);
        }

        $pdo->beginTransaction();
        $sStmt = $pdo->prepare('SELECT * FROM slots WHERE id = :id FOR UPDATE');
        $sStmt->execute([':id' => $slotId]);
        $slot = $sStmt->fetch();

        if (!$slot) {
            $pdo->rollBack();
            fail('Slot no longer exists.', 404, ['conflict' => true]);
        }

        if ($simulateConflict) {
            $pdo->prepare("UPDATE slots SET status = 'Booked' WHERE id = :id")->execute([':id' => $slotId]);
            $pdo->commit();
            respond([
                'ok' => false,
                'conflict' => true,
                'code' => 'SIMULATED',
                'error' => 'Simulated conflict: slot was booked by another student.',
                'snapshot' => buildSnapshot($pdo, $studentId),
            ], 409);
        }

        if ($slot['status'] !== 'Open') {
            $pdo->rollBack();
            respond([
                'ok' => false,
                'conflict' => true,
                'code' => 'GONE',
                'error' => 'This slot is no longer available.',
                'snapshot' => buildSnapshot($pdo, $studentId),
            ], 409);
        }

        // Check student time clash
        $clStmt = $pdo->prepare(
            "SELECT r.id, COALESCE(s.lecturer_name, r.lecturer_name) AS lname,
                    COALESCE(s.start_time, r.start_time) AS st,
                    COALESCE(s.end_time, r.end_time) AS en
             FROM requests r
             LEFT JOIN slots s ON s.id = r.slot_id
             WHERE r.student_id = :sid
               AND r.status IN ('Pending','Approved')
               AND COALESCE(s.consultation_date, r.request_date) = :d
               AND COALESCE(s.start_time, r.start_time) < :end_t
               AND :start_t < COALESCE(s.end_time, r.end_time)
             LIMIT 1"
        );
        $clStmt->execute([
            ':sid' => $studentId,
            ':d' => $slot['consultation_date'],
            ':end_t' => $slot['end_time'],
            ':start_t' => $slot['start_time'],
        ]);
        if ($cl = $clStmt->fetch()) {
            $pdo->rollBack();
            fail(
                'You already have a booking at that time.',
                409,
                [
                    'conflict' => true,
                    'code' => 'CLASH',
                    'clash' => [
                        'name' => $cl['lname'] ?: 'Consultation',
                        'start' => fmtTime($cl['st']),
                        'end' => fmtTime($cl['en']),
                    ],
                ]
            );
        }

        $pdo->prepare("UPDATE slots SET status = 'Booked' WHERE id = :id")->execute([':id' => $slotId]);

        $ins = $pdo->prepare(
            "INSERT INTO requests (id, slot_id, is_custom, student_id, student_name, lecturer_name,
                                   lecturer_id, target_type, request_date, start_time, end_time,
                                   mode, subject, topic, status)
             VALUES (:id, :slot_id, 0, :sid, :sname, :lname, :lid, :ttype, :d, :st, :en,
                     :mode, :subj, :topic, 'Pending')"
        );
        $ins->execute([
            ':id' => $reqId,
            ':slot_id' => $slotId,
            ':sid' => $studentId,
            ':sname' => $studentName,
            ':lname' => $slot['lecturer_name'],
            ':lid' => $slot['lecturer_id'] ?: null,
            ':ttype' => $slot['type'] === 'Counseling' ? 'Counselor' : 'Lecturer',
            ':d' => $slot['consultation_date'],
            ':st' => $slot['start_time'],
            ':en' => $slot['end_time'],
            ':mode' => $slot['mode'],
            ':subj' => $slot['subject'],
            ':topic' => $topic,
        ]);

        addUpdateRow($pdo, 'Booked', 'uBooked', [
            'n' => (string) $slot['lecturer_name'],
            's' => (string) $slot['subject'],
            'd' => (string) $slot['consultation_date'],
        ], $studentId);

        $pdo->commit();
        respond(['ok' => true, 'id' => $reqId, 'snapshot' => buildSnapshot($pdo, $studentId)], 201);
    }

    if ($action === 'custom') {
        $reqId = trim((string) ($b['id'] ?? ('r' . round(microtime(true) * 1000))));
        $studentId = trim((string) ($b['studentId'] ?? ($_SESSION['user_id'] ?? '')));
        $studentName = trim((string) ($b['studentName'] ?? ''));
        $targetType = ($b['targetType'] ?? 'Lecturer') === 'Counselor' ? 'Counselor' : 'Lecturer';
        $lecturerId = trim((string) ($b['lecturerId'] ?? ''));
        $lecturerName = trim((string) ($b['lecturerName'] ?? ''));
        $date = trim((string) ($b['date'] ?? ''));
        $start = toSqlTime($b['startTime'] ?? null);
        $end = toSqlTime($b['endTime'] ?? null);
        $mode = ($b['mode'] ?? 'Online') === 'Face-to-Face' ? 'Face-to-Face' : 'Online';
        $subject = trim((string) ($b['subject'] ?? ''));
        $topic = trim((string) ($b['topic'] ?? ''));

        if ($studentId === '' || $date === '' || !$start || !$end || $subject === '' || $topic === '') {
            fail('Missing required custom request fields.', 400);
        }

        $ins = $pdo->prepare(
            "INSERT INTO requests (id, slot_id, is_custom, student_id, student_name, lecturer_name,
                                   lecturer_id, target_type, request_date, start_time, end_time,
                                   mode, subject, topic, status)
             VALUES (:id, NULL, 1, :sid, :sname, :lname, :lid, :ttype, :d, :st, :en,
                     :mode, :subj, :topic, 'Pending')"
        );
        $ins->execute([
            ':id' => $reqId,
            ':sid' => $studentId,
            ':sname' => $studentName,
            ':lname' => $lecturerName !== '' ? $lecturerName : null,
            ':lid' => $lecturerId !== '' ? $lecturerId : null,
            ':ttype' => $targetType,
            ':d' => $date,
            ':st' => $start,
            ':en' => $end,
            ':mode' => $mode,
            ':subj' => $subject,
            ':topic' => $topic,
        ]);

        addUpdateRow($pdo, 'Booked', 'uCustom', ['s' => $subject, 'd' => $date], $studentId);

        respond(['ok' => true, 'id' => $reqId, 'snapshot' => buildSnapshot($pdo, $studentId)], 201);
    }

    if ($action === 'approve') {
        $id = trim((string) ($b['id'] ?? ''));
        $place = trim((string) ($b['place'] ?? ''));
        $actorId = trim((string) ($b['actorId'] ?? ($_SESSION['user_id'] ?? '')));
        $actorName = trim((string) ($b['actorName'] ?? ''));

        $pdo->beginTransaction();
        $rStmt = $pdo->prepare('SELECT * FROM requests WHERE id = :id FOR UPDATE');
        $rStmt->execute([':id' => $id]);
        $r = $rStmt->fetch();
        if (!$r || $r['status'] !== 'Pending') {
            $pdo->rollBack();
            fail('This request is no longer pending.', 409);
        }

        $slotId = $r['slot_id'];
        $lecturerName = (string) ($r['lecturer_name'] ?: $actorName);
        $lecturerId = (string) ($r['lecturer_id'] ?: $actorId);

        if ($slotId) {
            $dup = $pdo->prepare(
                "SELECT id FROM requests WHERE slot_id = :sid AND id <> :id AND status IN ('Approved','Completed') LIMIT 1"
            );
            $dup->execute([':sid' => $slotId, ':id' => $id]);
            if ($dup->fetch()) {
                $pdo->rollBack();
                fail('This slot is already approved for another student.', 409);
            }
            $pdo->prepare("UPDATE slots SET status = 'Booked' WHERE id = :id")->execute([':id' => $slotId]);
        } else {
            $newSlotId = 'SL' . round(microtime(true) * 1000);
            $mode = ($r['mode'] ?? 'Online') === 'Face-to-Face' ? 'Face-to-Face' : 'Online';
            $isOnline = $mode === 'Online';
            if ($place === '') {
                $pdo->rollBack();
                fail($isOnline ? 'Meeting link is required.' : 'Room / location is required.', 400);
            }
            $type = ($r['target_type'] ?? 'Lecturer') === 'Counselor' ? 'Counseling' : 'Lecturer';
            $pdo->prepare(
                "INSERT INTO slots (id, type, lecturer_name, lecturer_id, subject, consultation_date,
                                    start_time, end_time, mode, status, room, meeting_link)
                 VALUES (:id, :type, :lname, :lid, :subj, :d, :st, :en, :mode, 'Booked', :room, :link)"
            )->execute([
                ':id' => $newSlotId,
                ':type' => $type,
                ':lname' => $lecturerName,
                ':lid' => $lecturerId !== '' ? $lecturerId : null,
                ':subj' => $r['subject'],
                ':d' => $r['request_date'],
                ':st' => $r['start_time'],
                ':en' => $r['end_time'],
                ':mode' => $mode,
                ':room' => $isOnline ? null : $place,
                ':link' => $isOnline ? $place : null,
            ]);
            $slotId = $newSlotId;
        }

        $pdo->prepare(
            "UPDATE requests SET slot_id = :sid, status = 'Approved', rejection_reason = '' WHERE id = :id"
        )->execute([':sid' => $slotId, ':id' => $id]);

        addUpdateRow($pdo, 'Approved', 'uApproved', [
            'n' => $lecturerName,
            's' => (string) $r['subject'],
        ], (string) $r['student_id']);

        $pdo->commit();
        respond(['ok' => true, 'snapshot' => buildSnapshot($pdo, $actorId ?: null)]);
    }

    if ($action === 'reject') {
        $id = trim((string) ($b['id'] ?? ''));
        $reason = trim((string) ($b['reason'] ?? ''));
        $actorId = trim((string) ($b['actorId'] ?? ($_SESSION['user_id'] ?? '')));

        $pdo->beginTransaction();
        $rStmt = $pdo->prepare('SELECT * FROM requests WHERE id = :id FOR UPDATE');
        $rStmt->execute([':id' => $id]);
        $r = $rStmt->fetch();
        if (!$r || $r['status'] !== 'Pending') {
            $pdo->rollBack();
            fail('This request is no longer pending.', 409);
        }

        $pdo->prepare(
            "UPDATE requests SET status = 'Rejected', rejection_reason = :reason WHERE id = :id"
        )->execute([':reason' => $reason, ':id' => $id]);

        if (!empty($r['slot_id'])) {
            $act = $pdo->prepare(
                "SELECT COUNT(*) FROM requests WHERE slot_id = :sid AND id <> :id AND status IN ('Pending','Approved')"
            );
            $act->execute([':sid' => $r['slot_id'], ':id' => $id]);
            if ((int) $act->fetchColumn() === 0) {
                $pdo->prepare("UPDATE slots SET status = 'Open' WHERE id = :sid")->execute([':sid' => $r['slot_id']]);
            }
        }

        addUpdateRow($pdo, 'Rejected', 'uRejected', [
            'n' => (string) ($r['lecturer_name'] ?: 'Lecturer'),
            's' => (string) $r['subject'],
        ], (string) $r['student_id']);

        $pdo->commit();
        respond(['ok' => true, 'snapshot' => buildSnapshot($pdo, $actorId ?: null)]);
    }

    if ($action === 'complete') {
        $id = trim((string) ($b['id'] ?? ''));
        $pdo->prepare("UPDATE requests SET status = 'Completed' WHERE id = :id AND status = 'Approved'")
            ->execute([':id' => $id]);
        respond(['ok' => true, 'snapshot' => buildSnapshot($pdo)]);
    }

    if ($action === 'cancel') {
        $id = trim((string) ($b['id'] ?? ''));
        $reason = trim((string) ($b['reason'] ?? ''));
        $userId = trim((string) ($b['userId'] ?? ($_SESSION['user_id'] ?? '')));

        $pdo->beginTransaction();
        $rStmt = $pdo->prepare('SELECT * FROM requests WHERE id = :id FOR UPDATE');
        $rStmt->execute([':id' => $id]);
        $r = $rStmt->fetch();
        if (!$r) {
            $pdo->rollBack();
            fail('Request not found.', 404);
        }

        $pdo->prepare(
            "UPDATE requests SET status = 'Canceled', cancel_reason = :reason WHERE id = :id"
        )->execute([':reason' => $reason !== '' ? $reason : null, ':id' => $id]);

        if (!empty($r['slot_id'])) {
            $pdo->prepare("UPDATE slots SET status = 'Open' WHERE id = :sid")->execute([':sid' => $r['slot_id']]);
        }

        $pdo->prepare('DELETE FROM reminders WHERE request_id = :id')->execute([':id' => $id]);

        addUpdateRow($pdo, 'Canceled', 'uCanceled', [
            'n' => (string) ($r['lecturer_name'] ?: 'Lecturer'),
            's' => (string) $r['subject'],
            'd' => (string) ($r['request_date'] ?? ''),
        ], (string) $r['student_id']);

        $pdo->commit();
        respond(['ok' => true, 'snapshot' => buildSnapshot($pdo, $userId ?: null)]);
    }

    if ($action === 'cancel_by_slot') {
        $slotId = trim((string) ($b['slotId'] ?? ''));
        $reason = trim((string) ($b['reason'] ?? 'Cancelled by lecturer'));

        $pdo->beginTransaction();
        $rows = $pdo->prepare(
            "SELECT * FROM requests WHERE slot_id = :sid AND status IN ('Pending','Approved') FOR UPDATE"
        );
        $rows->execute([':sid' => $slotId]);
        foreach ($rows->fetchAll() as $r) {
            $pdo->prepare(
                "UPDATE requests SET status = 'Canceled', rejection_reason = :reason, cancel_reason = :reason2 WHERE id = :id"
            )->execute([':reason' => $reason, ':reason2' => $reason, ':id' => $r['id']]);
            $pdo->prepare('DELETE FROM reminders WHERE request_id = :id')->execute([':id' => $r['id']]);
            addUpdateRow($pdo, 'Canceled', 'uCanceled', [
                'n' => (string) ($r['lecturer_name'] ?: 'Lecturer'),
                's' => (string) $r['subject'],
                'd' => (string) ($r['request_date'] ?? ''),
            ], (string) $r['student_id']);
        }
        $pdo->prepare("UPDATE slots SET status = 'Open' WHERE id = :sid")->execute([':sid' => $slotId]);
        $pdo->commit();

        respond(['ok' => true, 'snapshot' => buildSnapshot($pdo)]);
    }

    if ($action === 'delete') {
        $id = trim((string) ($b['id'] ?? ''));
        $userId = trim((string) ($b['userId'] ?? ($_SESSION['user_id'] ?? '')));

        $rStmt = $pdo->prepare('SELECT * FROM requests WHERE id = :id');
        $rStmt->execute([':id' => $id]);
        $r = $rStmt->fetch();
        if (!$r || $r['status'] !== 'Rejected') {
            fail('Only rejected requests can be deleted.', 400);
        }

        $pdo->prepare('DELETE FROM requests WHERE id = :id')->execute([':id' => $id]);
        addUpdateRow($pdo, 'Reset', 'uRemoved', [
            'n' => (string) ($r['lecturer_name'] ?: 'Lecturer'),
            's' => (string) $r['subject'],
        ], (string) $r['student_id']);

        respond(['ok' => true, 'snapshot' => buildSnapshot($pdo, $userId ?: null)]);
    }

    if ($action === 'change_request') {
        $reqId = trim((string) ($b['requestId'] ?? ''));
        $date = trim((string) ($b['date'] ?? ''));
        $start = toSqlTime($b['startTime'] ?? null);
        $end = toSqlTime($b['endTime'] ?? null);
        $mode = ($b['mode'] ?? 'Online') === 'Face-to-Face' ? 'Face-to-Face' : 'Online';
        $reason = trim((string) ($b['reason'] ?? ''));
        $userId = trim((string) ($b['userId'] ?? ($_SESSION['user_id'] ?? '')));

        if ($reqId === '' || $date === '' || !$start || !$end || $reason === '') {
            fail('Missing required reschedule fields.', 400);
        }

        $rStmt = $pdo->prepare('SELECT * FROM requests WHERE id = :id');
        $rStmt->execute([':id' => $reqId]);
        $r = $rStmt->fetch();
        if (!$r || !in_array($r['status'], ['Pending', 'Approved'], true)) {
            fail('Only pending or approved requests can be rescheduled.', 409);
        }

        $pdo->beginTransaction();
        $pdo->prepare("UPDATE change_requests SET status = 'Rejected' WHERE request_id = :rid AND status = 'Pending'")
            ->execute([':rid' => $reqId]);
        $pdo->prepare(
            "INSERT INTO change_requests (request_id, new_date, new_start_time, new_end_time, mode, reason, status)
             VALUES (:rid, :d, :st, :en, :mode, :reason, 'Pending')"
        )->execute([
            ':rid' => $reqId,
            ':d' => $date,
            ':st' => $start,
            ':en' => $end,
            ':mode' => $mode,
            ':reason' => $reason,
        ]);

        addUpdateRow($pdo, 'Booked', 'uChange', [
            'n' => (string) ($r['lecturer_name'] ?: 'Lecturer'),
            's' => (string) $r['subject'],
            'd' => $date,
            'h' => fmtTime($start) . ' – ' . fmtTime($end),
        ], (string) $r['student_id']);

        $pdo->commit();
        respond(['ok' => true, 'snapshot' => buildSnapshot($pdo, $userId ?: null)]);
    }

    fail('Unknown request action', 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fail('Database error: ' . $e->getMessage(), 500);
}
