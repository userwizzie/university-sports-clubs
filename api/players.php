<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    if ($action === 'history') {
        $playerId = (int)($_GET['player_id'] ?? 0);
        if ($playerId <= 0) {
            respond_json(['error' => 'Player id is required.'], 422);
        }

        $stmt = $pdo->prepare(
            'SELECT
                m.id,
                t.name AS tournament_name,
                t.format AS tournament_format,
                m.round_number,
                m.match_number,
                m.bracket_stage,
                m.status,
                m.scheduled_at,
                m.court_name,
                m.rally_length,
                p1.full_name AS player1_name,
                p2.full_name AS player2_name,
                w.full_name AS winner_name
             FROM matches m
             INNER JOIN tournaments t ON t.id = m.tournament_id
             LEFT JOIN players p1 ON p1.id = m.player1_id
             LEFT JOIN players p2 ON p2.id = m.player2_id
             LEFT JOIN players w ON w.id = m.winner_id
             WHERE m.player1_id = :player_id OR m.player2_id = :player_id
             ORDER BY COALESCE(m.scheduled_at, m.created_at) DESC'
        );
        $stmt->execute([':player_id' => $playerId]);

        respond_json(['history' => $stmt->fetchAll()]);
    }

    $stmt = $pdo->query(
        'SELECT
            p.id,
            p.full_name,
            p.email,
            p.student_id,
            p.student_verified,
            p.verified_at,
            p.phone,
            p.skill_level,
            p.preferred_play_times,
            p.membership_fee_amount,
            p.membership_fee_paid,
            p.membership_status,
            p.joined_at,
            (
                SELECT COUNT(*)
                FROM matches m
                WHERE m.status = "Completed"
                  AND (m.player1_id = p.id OR m.player2_id = p.id)
            ) AS matches_played,
            (
                SELECT COUNT(*)
                FROM matches m
                WHERE m.status = "Completed"
                  AND m.winner_id = p.id
            ) AS wins,
            (
                SELECT COUNT(*)
                FROM matches m
                WHERE m.status = "Completed"
                  AND (m.player1_id = p.id OR m.player2_id = p.id)
                  AND m.winner_id IS NOT NULL
                  AND m.winner_id != p.id
            ) AS losses,
            (
                SELECT ROUND(AVG(m.rally_length), 1)
                FROM matches m
                WHERE m.status = "Completed"
                  AND m.rally_length IS NOT NULL
                  AND (m.player1_id = p.id OR m.player2_id = p.id)
            ) AS average_rally_length,
            (
                SELECT COUNT(*)
                FROM attendance_records ar
                WHERE ar.player_id = p.id
                  AND ar.attendance_status IN ("Present", "Late")
            ) AS attendance_count
         FROM players p
         ORDER BY p.joined_at DESC'
    );

    respond_json(['players' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $body = parse_body();
    $postAction = (string)($body['action'] ?? 'create');

    if ($postAction === 'record_payment') {
        $playerId = (int)($body['player_id'] ?? 0);
        $amount = (float)($body['amount'] ?? 0);

        if ($playerId <= 0 || $amount <= 0) {
            respond_json(['error' => 'Player and payment amount are required.'], 422);
        }

        $stmt = $pdo->prepare(
            'SELECT membership_fee_amount, membership_fee_paid
             FROM players
             WHERE id = :id'
        );
        $stmt->execute([':id' => $playerId]);
        $player = $stmt->fetch();

        if (!$player) {
            respond_json(['error' => 'Player not found.'], 404);
        }

        $newPaid = (float)$player['membership_fee_paid'] + $amount;
        $status = membership_status((float)$player['membership_fee_amount'], $newPaid);

        $updateStmt = $pdo->prepare(
            'UPDATE players
             SET membership_fee_paid = :membership_fee_paid,
                 membership_status = :membership_status
             WHERE id = :id'
        );
        $updateStmt->execute([
            ':membership_fee_paid' => $newPaid,
            ':membership_status' => $status,
            ':id' => $playerId,
        ]);

        respond_json(['message' => 'Membership payment recorded.']);
    }

    $fullName = trim((string)($body['full_name'] ?? ''));
    $email = trim((string)($body['email'] ?? ''));
    $studentId = strtoupper(trim((string)($body['student_id'] ?? '')));
    $phone = trim((string)($body['phone'] ?? ''));
    $skillLevel = trim((string)($body['skill_level'] ?? 'Beginner'));
    $preferredPlayTimes = trim((string)($body['preferred_play_times'] ?? ''));
    $feeAmount = (float)($body['membership_fee_amount'] ?? 0);
    $feePaid = (float)($body['membership_fee_paid'] ?? 0);

    if ($fullName === '' || $email === '' || $studentId === '') {
        respond_json(['error' => 'Full name, email, and student ID are required.'], 422);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        respond_json(['error' => 'Invalid email address.'], 422);
    }

    if (!is_valid_student_id($studentId)) {
        respond_json(['error' => 'Student ID must be 6-12 letters or digits.'], 422);
    }

    $validSkills = ['Beginner', 'Intermediate', 'Advanced'];
    if (!in_array($skillLevel, $validSkills, true)) {
        $skillLevel = 'Beginner';
    }

    if ($feeAmount < 0 || $feePaid < 0 || $feePaid > $feeAmount) {
        respond_json(['error' => 'Membership fee amounts are invalid.'], 422);
    }

    $studentVerified = 1;
    $verifiedAt = date('Y-m-d H:i:s');
    $membershipStatus = membership_status($feeAmount, $feePaid);

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO players (
                full_name,
                email,
                student_id,
                student_verified,
                verified_at,
                phone,
                skill_level,
                preferred_play_times,
                membership_fee_amount,
                membership_fee_paid,
                membership_status
             ) VALUES (
                :full_name,
                :email,
                :student_id,
                :student_verified,
                :verified_at,
                :phone,
                :skill_level,
                :preferred_play_times,
                :membership_fee_amount,
                :membership_fee_paid,
                :membership_status
             )'
        );
        $stmt->execute([
            ':full_name' => $fullName,
            ':email' => $email,
            ':student_id' => $studentId,
            ':student_verified' => $studentVerified,
            ':verified_at' => $verifiedAt,
            ':phone' => $phone,
            ':skill_level' => $skillLevel,
            ':preferred_play_times' => $preferredPlayTimes,
            ':membership_fee_amount' => $feeAmount,
            ':membership_fee_paid' => $feePaid,
            ':membership_status' => $membershipStatus,
        ]);
    } catch (PDOException $exception) {
        if ((int)$exception->getCode() === 23000) {
            respond_json(['error' => 'Email or student ID is already registered.'], 409);
        }

        throw $exception;
    }

    respond_json(['message' => 'Player registered successfully.'], 201);
}

respond_json(['error' => 'Method not allowed'], 405);
