<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$pdo = get_db();

$playerCount = (int)$pdo->query('SELECT COUNT(*) FROM players')->fetchColumn();
$verifiedPlayerCount = (int)$pdo->query('SELECT COUNT(*) FROM players WHERE student_verified = 1')->fetchColumn();
$tournamentCount = (int)$pdo->query('SELECT COUNT(*) FROM tournaments')->fetchColumn();
$activeTournamentCount = (int)$pdo->query('SELECT COUNT(*) FROM tournaments WHERE status != "Completed"')->fetchColumn();
$outstandingFees = (float)$pdo->query('SELECT COALESCE(SUM(membership_fee_amount - membership_fee_paid), 0) FROM players')->fetchColumn();

$equipmentTotal = (int)$pdo->query('SELECT COALESCE(SUM(total_quantity), 0) FROM equipment')->fetchColumn();
$equipmentAvailable = (int)$pdo->query('SELECT COALESCE(SUM(available_quantity), 0) FROM equipment')->fetchColumn();

$lowStockStmt = $pdo->query(
    'SELECT id, item_name, available_quantity, total_quantity, reorder_level
     FROM equipment
     WHERE total_quantity > 0 AND available_quantity <= reorder_level
     ORDER BY available_quantity ASC, item_name ASC
     LIMIT 5'
);

$recentLogsStmt = $pdo->query(
    'SELECT el.id, el.action_type, el.quantity_change, el.note, el.created_at, el.borrower_name, e.item_name
     FROM equipment_logs el
     INNER JOIN equipment e ON e.id = el.equipment_id
     ORDER BY el.created_at DESC
     LIMIT 8'
);

$leaderboardStmt = $pdo->query(
    'SELECT
        p.id,
        p.full_name,
        COUNT(CASE WHEN m.winner_id = p.id THEN 1 END) AS wins,
        COUNT(
            CASE
                WHEN m.status = "Completed"
                 AND (m.player1_id = p.id OR m.player2_id = p.id)
                 AND m.winner_id IS NOT NULL
                 AND m.winner_id != p.id THEN 1
            END
        ) AS losses,
        ROUND(
            CAST(COUNT(CASE WHEN m.winner_id = p.id THEN 1 END) AS REAL)
            / NULLIF(COUNT(CASE WHEN m.status = "Completed" AND (m.player1_id = p.id OR m.player2_id = p.id) THEN 1 END), 0),
            2
        ) AS win_ratio,
        ROUND(AVG(m.rally_length), 1) AS average_rally_length
     FROM players p
     LEFT JOIN matches m ON m.player1_id = p.id OR m.player2_id = p.id
     GROUP BY p.id, p.full_name
     ORDER BY wins DESC, win_ratio DESC, p.full_name ASC
     LIMIT 5'
);

$attendanceStmt = $pdo->query(
    'SELECT
        COUNT(*) AS total,
        COUNT(CASE WHEN attendance_status IN ("Present", "Late") THEN 1 END) AS attended
     FROM attendance_records'
);
$attendance = $attendanceStmt->fetch() ?: ['total' => 0, 'attended' => 0];
$attendanceRate = (int)$attendance['total'] > 0
    ? round(((int)$attendance['attended'] / (int)$attendance['total']) * 100, 1)
    : 0;

$upcomingMatchesStmt = $pdo->query(
    'SELECT
        m.id,
        m.scheduled_at,
        m.court_name,
        t.name AS tournament_name,
        p1.full_name AS player1_name,
        p2.full_name AS player2_name
     FROM matches m
     INNER JOIN tournaments t ON t.id = m.tournament_id
     LEFT JOIN players p1 ON p1.id = m.player1_id
     LEFT JOIN players p2 ON p2.id = m.player2_id
     WHERE m.scheduled_at IS NOT NULL
       AND m.scheduled_at >= datetime("now")
     ORDER BY m.scheduled_at ASC
     LIMIT 8'
);

$upcomingEventsStmt = $pdo->query(
    'SELECT id, title, event_type, start_at, location
     FROM club_events
     WHERE start_at >= datetime("now")
     ORDER BY start_at ASC
     LIMIT 8'
);

respond_json([
    'summary' => [
        'player_count' => $playerCount,
        'verified_player_count' => $verifiedPlayerCount,
        'tournament_count' => $tournamentCount,
        'active_tournaments' => $activeTournamentCount,
        'outstanding_fees' => round($outstandingFees, 2),
        'attendance_rate' => $attendanceRate,
        'equipment_total' => $equipmentTotal,
        'equipment_available' => $equipmentAvailable,
    ],
    'low_stock' => $lowStockStmt->fetchAll(),
    'recent_equipment_activity' => $recentLogsStmt->fetchAll(),
    'leaderboard' => $leaderboardStmt->fetchAll(),
    'upcoming_matches' => $upcomingMatchesStmt->fetchAll(),
    'upcoming_events' => $upcomingEventsStmt->fetchAll(),
    'integrations' => [
        ['name' => 'Student Portal Authentication', 'status' => 'Needs university SSO/API credentials'],
        ['name' => 'Membership Payments', 'status' => 'Needs payment gateway keys'],
        ['name' => 'Match Reminders', 'status' => 'In-app schedule reminders available'],
    ],
]);
