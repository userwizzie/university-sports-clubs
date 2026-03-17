<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $stmt = $pdo->query('SELECT id, full_name, email, phone, skill_level, joined_at FROM players ORDER BY joined_at DESC');
    respond_json(['players' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $body = parse_body();

    $fullName = trim((string)($body['full_name'] ?? ''));
    $email = trim((string)($body['email'] ?? ''));
    $phone = trim((string)($body['phone'] ?? ''));
    $skillLevel = trim((string)($body['skill_level'] ?? 'Beginner'));

    if ($fullName === '' || $email === '') {
        respond_json(['error' => 'Full name and email are required.'], 422);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        respond_json(['error' => 'Invalid email address.'], 422);
    }

    $validSkills = ['Beginner', 'Intermediate', 'Advanced'];
    if (!in_array($skillLevel, $validSkills, true)) {
        $skillLevel = 'Beginner';
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO players (full_name, email, phone, skill_level) VALUES (:full_name, :email, :phone, :skill_level)'
        );
        $stmt->execute([
            ':full_name' => $fullName,
            ':email' => $email,
            ':phone' => $phone,
            ':skill_level' => $skillLevel,
        ]);
    } catch (PDOException $exception) {
        if ((int)$exception->getCode() === 23000) {
            respond_json(['error' => 'A player with this email already exists.'], 409);
        }

        throw $exception;
    }

    respond_json(['message' => 'Player registered successfully.'], 201);
}

respond_json(['error' => 'Method not allowed'], 405);
