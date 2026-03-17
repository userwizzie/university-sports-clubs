<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $eventsStmt = $pdo->query(
        'SELECT id, title, event_type, start_at, location, details, created_at
         FROM club_events
         ORDER BY start_at ASC, created_at DESC'
    );

    $postsStmt = $pdo->query(
        'SELECT id, author_name, title, body, created_at
         FROM discussion_posts
         ORDER BY created_at DESC
         LIMIT 12'
    );

    $galleryStmt = $pdo->query(
        'SELECT id, title, media_url, media_type, created_at
         FROM gallery_items
         ORDER BY created_at DESC
         LIMIT 12'
    );

    $attendanceStmt = $pdo->query(
        'SELECT
            ar.id,
            ar.attendance_status,
            ar.recorded_at,
            e.title AS event_title,
            e.start_at,
            p.full_name AS player_name
         FROM attendance_records ar
         INNER JOIN club_events e ON e.id = ar.event_id
         INNER JOIN players p ON p.id = ar.player_id
         ORDER BY ar.recorded_at DESC
         LIMIT 12'
    );

    respond_json([
        'events' => $eventsStmt->fetchAll(),
        'posts' => $postsStmt->fetchAll(),
        'gallery' => $galleryStmt->fetchAll(),
        'attendance' => $attendanceStmt->fetchAll(),
    ]);
}

if ($method === 'POST') {
    $body = parse_body();
    $action = (string)($body['action'] ?? '');

    if ($action === 'create_event') {
        $title = trim((string)($body['title'] ?? ''));
        $eventType = trim((string)($body['event_type'] ?? 'Training'));
        $startAt = normalize_datetime_input((string)($body['start_at'] ?? ''));
        $location = trim((string)($body['location'] ?? ''));
        $details = trim((string)($body['details'] ?? ''));

        if ($title === '' || $startAt === '') {
            respond_json(['error' => 'Event title and start time are required.'], 422);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO club_events (title, event_type, start_at, location, details)
             VALUES (:title, :event_type, :start_at, :location, :details)'
        );
        $stmt->execute([
            ':title' => $title,
            ':event_type' => $eventType !== '' ? $eventType : 'Training',
            ':start_at' => $startAt,
            ':location' => $location,
            ':details' => $details,
        ]);

        respond_json(['message' => 'Event created.'], 201);
    }

    if ($action === 'record_attendance') {
        $eventId = (int)($body['event_id'] ?? 0);
        $playerId = (int)($body['player_id'] ?? 0);
        $status = trim((string)($body['attendance_status'] ?? 'Present'));
        $allowedStatuses = ['Present', 'Absent', 'Late'];

        if ($eventId <= 0 || $playerId <= 0 || !in_array($status, $allowedStatuses, true)) {
            respond_json(['error' => 'Valid event, player, and attendance status are required.'], 422);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO attendance_records (event_id, player_id, attendance_status, recorded_at)
             VALUES (:event_id, :player_id, :attendance_status, CURRENT_TIMESTAMP)
             ON CONFLICT(event_id, player_id)
             DO UPDATE SET attendance_status = excluded.attendance_status, recorded_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([
            ':event_id' => $eventId,
            ':player_id' => $playerId,
            ':attendance_status' => $status,
        ]);

        respond_json(['message' => 'Attendance saved.']);
    }

    if ($action === 'create_post') {
        $authorName = trim((string)($body['author_name'] ?? ''));
        $title = trim((string)($body['title'] ?? ''));
        $bodyText = trim((string)($body['body'] ?? ''));

        if ($authorName === '' || $title === '' || $bodyText === '') {
            respond_json(['error' => 'Author, title, and message are required.'], 422);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO discussion_posts (author_name, title, body)
             VALUES (:author_name, :title, :body)'
        );
        $stmt->execute([
            ':author_name' => $authorName,
            ':title' => $title,
            ':body' => $bodyText,
        ]);

        respond_json(['message' => 'Discussion post published.'], 201);
    }

    if ($action === 'add_gallery_item') {
        $title = trim((string)($body['title'] ?? ''));
        $mediaUrl = trim((string)($body['media_url'] ?? ''));
        $mediaType = trim((string)($body['media_type'] ?? 'Photo'));

        if ($title === '' || $mediaUrl === '') {
            respond_json(['error' => 'Title and media URL are required.'], 422);
        }

        if (!filter_var($mediaUrl, FILTER_VALIDATE_URL)) {
            respond_json(['error' => 'Media URL must be valid.'], 422);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO gallery_items (title, media_url, media_type)
             VALUES (:title, :media_url, :media_type)'
        );
        $stmt->execute([
            ':title' => $title,
            ':media_url' => $mediaUrl,
            ':media_type' => $mediaType !== '' ? $mediaType : 'Photo',
        ]);

        respond_json(['message' => 'Gallery item added.'], 201);
    }

    respond_json(['error' => 'Unsupported action.'], 400);
}

respond_json(['error' => 'Method not allowed'], 405);
