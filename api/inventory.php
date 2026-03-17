<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $stmt = $pdo->query(
        'SELECT id, item_name, category, total_quantity, available_quantity, condition_status, storage_location, updated_at
         FROM equipment
         ORDER BY item_name ASC'
    );

    respond_json(['equipment' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $body = parse_body();
    $action = (string)($body['action'] ?? 'create');

    if ($action === 'create') {
        $itemName = trim((string)($body['item_name'] ?? ''));
        $category = trim((string)($body['category'] ?? ''));
        $quantity = (int)($body['total_quantity'] ?? 0);
        $condition = trim((string)($body['condition_status'] ?? 'Good'));
        $location = trim((string)($body['storage_location'] ?? ''));

        if ($itemName === '' || $category === '' || $quantity < 0) {
            respond_json(['error' => 'Item name, category, and valid quantity are required.'], 422);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO equipment (
                item_name,
                category,
                total_quantity,
                available_quantity,
                condition_status,
                storage_location,
                updated_at
             ) VALUES (
                :item_name,
                :category,
                :total_quantity,
                :available_quantity,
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
            ':condition_status' => $condition !== '' ? $condition : 'Good',
            ':storage_location' => $location,
        ]);

        $equipmentId = (int)$pdo->lastInsertId();
        log_equipment_change($pdo, $equipmentId, 'initial_stock', $quantity, 'Initial stock entry');

        respond_json(['message' => 'Equipment item created.'], 201);
    }

    if ($action === 'adjust') {
        $equipmentId = (int)($body['equipment_id'] ?? 0);
        $change = (int)($body['quantity_change'] ?? 0);
        $adjustmentType = trim((string)($body['adjustment_type'] ?? 'issue'));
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

        log_equipment_change($pdo, $equipmentId, $actionType, $logChange, $note);

        respond_json(['message' => 'Inventory updated successfully.']);
    }

    respond_json(['error' => 'Unsupported action.'], 400);
}

respond_json(['error' => 'Method not allowed'], 405);

function log_equipment_change(PDO $pdo, int $equipmentId, string $action, int $quantityChange, string $note): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO equipment_logs (equipment_id, action_type, quantity_change, note)
         VALUES (:equipment_id, :action_type, :quantity_change, :note)'
    );
    $stmt->execute([
        ':equipment_id' => $equipmentId,
        ':action_type' => $action,
        ':quantity_change' => $quantityChange,
        ':note' => $note,
    ]);
}
