<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $equipmentStmt = $pdo->query(
        'SELECT id, item_name, category, total_quantity, available_quantity, reorder_level, condition_status, storage_location, updated_at
         FROM equipment
         ORDER BY item_name ASC'
    );

    $logsStmt = $pdo->query(
        'SELECT
            el.id,
            el.action_type,
            el.quantity_change,
            el.borrower_name,
            el.due_back_at,
            el.note,
            el.created_at,
            e.item_name,
            p.full_name AS player_name
         FROM equipment_logs el
         INNER JOIN equipment e ON e.id = el.equipment_id
         LEFT JOIN players p ON p.id = el.player_id
         ORDER BY el.created_at DESC
         LIMIT 12'
    );

    respond_json([
        'equipment' => $equipmentStmt->fetchAll(),
        'logs' => $logsStmt->fetchAll(),
    ]);
}

if ($method === 'POST') {
    $body = parse_body();
    $action = (string)($body['action'] ?? 'create');

    if ($action === 'create') {
        $itemName = trim((string)($body['item_name'] ?? ''));
        $category = trim((string)($body['category'] ?? ''));
        $quantity = (int)($body['total_quantity'] ?? 0);
        $reorderLevel = (int)($body['reorder_level'] ?? 3);
        $condition = trim((string)($body['condition_status'] ?? 'Good'));
        $location = trim((string)($body['storage_location'] ?? ''));

        if ($itemName === '' || $category === '' || $quantity < 0 || $reorderLevel < 0) {
            respond_json(['error' => 'Item name, category, and valid quantity are required.'], 422);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO equipment (
                item_name,
                category,
                total_quantity,
                available_quantity,
                reorder_level,
                condition_status,
                storage_location,
                updated_at
             ) VALUES (
                :item_name,
                :category,
                :total_quantity,
                :available_quantity,
                :reorder_level,
                :condition_status,
                :storage_location,
                CURRENT_TIMESTAMP
             )'
        );
        $stmt->execute([
            ':item_name' => $itemName,
            ':category' => $category,
            ':total_quantity' => $quantity,
            ':available_quantity' => $quantity,
            ':reorder_level' => $reorderLevel,
            ':condition_status' => $condition !== '' ? $condition : 'Good',
            ':storage_location' => $location,
        ]);

        $equipmentId = (int)$pdo->lastInsertId();
        log_equipment_change($pdo, $equipmentId, 'initial_stock', $quantity, 'Initial stock entry');

        respond_json(['message' => 'Equipment item created.'], 201);
    }

    if ($action === 'adjust') {
        $equipmentId = (int)($body['equipment_id'] ?? 0);
        $playerId = isset($body['player_id']) && $body['player_id'] !== '' ? (int)$body['player_id'] : null;
        $change = (int)($body['quantity_change'] ?? 0);
        $adjustmentType = trim((string)($body['adjustment_type'] ?? 'issue'));
        $borrowerName = trim((string)($body['borrower_name'] ?? ''));
        $dueBackAt = normalize_datetime_input((string)($body['due_back_at'] ?? ''));
        $note = trim((string)($body['note'] ?? ''));

        if ($equipmentId <= 0 || $change <= 0) {
            respond_json(['error' => 'Equipment and quantity are required.'], 422);
        }

        $stmt = $pdo->prepare('SELECT id, available_quantity, total_quantity FROM equipment WHERE id = :id');
        $stmt->execute([':id' => $equipmentId]);
        $item = $stmt->fetch();

        if (!$item) {
            respond_json(['error' => 'Equipment item not found.'], 404);
        }

        $available = (int)$item['available_quantity'];
        $total = (int)$item['total_quantity'];

        if ($adjustmentType === 'return') {
            $newAvailable = min($total, $available + $change);
            $logChange = $newAvailable - $available;
            $actionType = 'return';
        } else {
            $newAvailable = $available - $change;
            if ($newAvailable < 0) {
                respond_json(['error' => 'Not enough available stock.'], 422);
            }
            $logChange = -$change;
            $actionType = 'issue';
        }

        $updateStmt = $pdo->prepare(
            'UPDATE equipment
             SET available_quantity = :available_quantity,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $updateStmt->execute([
            ':available_quantity' => $newAvailable,
            ':id' => $equipmentId,
        ]);

        log_equipment_change($pdo, $equipmentId, $actionType, $logChange, $note, $playerId, $borrowerName, $dueBackAt);

        respond_json(['message' => 'Inventory updated successfully.']);
    }

    respond_json(['error' => 'Unsupported action.'], 400);
}

respond_json(['error' => 'Method not allowed'], 405);

function log_equipment_change(
    PDO $pdo,
    int $equipmentId,
    string $action,
    int $quantityChange,
    string $note,
    ?int $playerId = null,
    string $borrowerName = '',
    string $dueBackAt = ''
): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO equipment_logs (equipment_id, player_id, borrower_name, action_type, quantity_change, due_back_at, note)
         VALUES (:equipment_id, :player_id, :borrower_name, :action_type, :quantity_change, :due_back_at, :note)'
    );
    $stmt->execute([
        ':equipment_id' => $equipmentId,
        ':player_id' => $playerId,
        ':borrower_name' => $borrowerName,
        ':action_type' => $action,
        ':quantity_change' => $quantityChange,
        ':due_back_at' => $dueBackAt !== '' ? $dueBackAt : null,
        ':note' => $note,
    ]);
}
