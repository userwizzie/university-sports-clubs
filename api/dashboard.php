<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$pdo = get_db();

$playerCount = (int)$pdo->query('SELECT COUNT(*) FROM players')->fetchColumn();
$tournamentCount = (int)$pdo->query('SELECT COUNT(*) FROM tournaments')->fetchColumn();
$activeTournamentCount = (int)$pdo->query('SELECT COUNT(*) FROM tournaments WHERE status != "Completed"')->fetchColumn();

$equipmentTotal = (int)$pdo->query('SELECT COALESCE(SUM(total_quantity), 0) FROM equipment')->fetchColumn();
$equipmentAvailable = (int)$pdo->query('SELECT COALESCE(SUM(available_quantity), 0) FROM equipment')->fetchColumn();

$lowStockStmt = $pdo->query(
    'SELECT id, item_name, available_quantity, total_quantity
     FROM equipment
     WHERE total_quantity > 0 AND available_quantity <= CAST(total_quantity * 0.3 AS INTEGER)
     ORDER BY available_quantity ASC, item_name ASC
     LIMIT 5'
);

$recentLogsStmt = $pdo->query(
    'SELECT el.id, el.action_type, el.quantity_change, el.note, el.created_at, e.item_name
     FROM equipment_logs el
     INNER JOIN equipment e ON e.id = el.equipment_id
     ORDER BY el.created_at DESC
     LIMIT 8'
);

respond_json([
    'summary' => [
        'player_count' => $playerCount,
        'tournament_count' => $tournamentCount,
        'active_tournaments' => $activeTournamentCount,
        'equipment_total' => $equipmentTotal,
        'equipment_available' => $equipmentAvailable,
    ],
    'low_stock' => $lowStockStmt->fetchAll(),
    'recent_equipment_activity' => $recentLogsStmt->fetchAll(),
]);
