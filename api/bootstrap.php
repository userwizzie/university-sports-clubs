<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbPath = __DIR__ . '/../data/sports_hub.sqlite';
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    initialize_schema($pdo);

    return $pdo;
}

function initialize_schema(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS players (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            student_id TEXT,
            student_verified INTEGER NOT NULL DEFAULT 0,
            verified_at TEXT,
            phone TEXT,
            skill_level TEXT NOT NULL DEFAULT "Beginner",
            preferred_play_times TEXT,
            membership_fee_amount REAL NOT NULL DEFAULT 0,
            membership_fee_paid REAL NOT NULL DEFAULT 0,
            membership_status TEXT NOT NULL DEFAULT "Outstanding",
            notes TEXT,
            joined_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    ensure_column_exists($pdo, 'players', 'student_id', 'TEXT');
    ensure_column_exists($pdo, 'players', 'student_verified', 'INTEGER NOT NULL DEFAULT 0');
    ensure_column_exists($pdo, 'players', 'verified_at', 'TEXT');
    ensure_column_exists($pdo, 'players', 'preferred_play_times', 'TEXT');
    ensure_column_exists($pdo, 'players', 'membership_fee_amount', 'REAL NOT NULL DEFAULT 0');
    ensure_column_exists($pdo, 'players', 'membership_fee_paid', 'REAL NOT NULL DEFAULT 0');
    ensure_column_exists($pdo, 'players', 'membership_status', 'TEXT NOT NULL DEFAULT "Outstanding"');
    ensure_column_exists($pdo, 'players', 'notes', 'TEXT');
    $pdo->exec(
        'CREATE UNIQUE INDEX IF NOT EXISTS idx_players_student_id_unique
         ON players(student_id)
         WHERE student_id IS NOT NULL AND student_id != ""'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS tournaments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            event_date TEXT NOT NULL,
            format TEXT NOT NULL DEFAULT "Single Elimination",
            venue TEXT,
            notification_channel TEXT NOT NULL DEFAULT "In-App",
            status TEXT NOT NULL DEFAULT "Open",
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            bracket_generated_at TEXT
        )'
    );

    ensure_column_exists($pdo, 'tournaments', 'format', 'TEXT NOT NULL DEFAULT "Single Elimination"');
    ensure_column_exists($pdo, 'tournaments', 'venue', 'TEXT');
    ensure_column_exists($pdo, 'tournaments', 'notification_channel', 'TEXT NOT NULL DEFAULT "In-App"');
    ensure_column_exists($pdo, 'tournaments', 'bracket_generated_at', 'TEXT');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS tournament_entries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tournament_id INTEGER NOT NULL,
            player_id INTEGER NOT NULL,
            seed INTEGER,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (tournament_id, player_id),
            FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
            FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS matches (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tournament_id INTEGER NOT NULL,
            round_number INTEGER NOT NULL,
            match_number INTEGER NOT NULL,
            bracket_stage TEXT NOT NULL DEFAULT "Main",
            player1_id INTEGER,
            player2_id INTEGER,
            winner_id INTEGER,
            scheduled_at TEXT,
            court_name TEXT,
            rally_length INTEGER,
            notes TEXT,
            status TEXT NOT NULL DEFAULT "Pending",
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (tournament_id, bracket_stage, round_number, match_number),
            FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
            FOREIGN KEY (player1_id) REFERENCES players(id) ON DELETE SET NULL,
            FOREIGN KEY (player2_id) REFERENCES players(id) ON DELETE SET NULL,
            FOREIGN KEY (winner_id) REFERENCES players(id) ON DELETE SET NULL
        )'
    );

    ensure_column_exists($pdo, 'matches', 'bracket_stage', 'TEXT NOT NULL DEFAULT "Main"');
    ensure_column_exists($pdo, 'matches', 'scheduled_at', 'TEXT');
    ensure_column_exists($pdo, 'matches', 'court_name', 'TEXT');
    ensure_column_exists($pdo, 'matches', 'rally_length', 'INTEGER');
    ensure_column_exists($pdo, 'matches', 'notes', 'TEXT');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS equipment (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            item_name TEXT NOT NULL,
            category TEXT NOT NULL,
            total_quantity INTEGER NOT NULL DEFAULT 0,
            available_quantity INTEGER NOT NULL DEFAULT 0,
            reorder_level INTEGER NOT NULL DEFAULT 3,
            condition_status TEXT NOT NULL DEFAULT "Good",
            storage_location TEXT,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    ensure_column_exists($pdo, 'equipment', 'reorder_level', 'INTEGER NOT NULL DEFAULT 3');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS equipment_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            equipment_id INTEGER NOT NULL,
            player_id INTEGER,
            borrower_name TEXT,
            action_type TEXT NOT NULL,
            quantity_change INTEGER NOT NULL,
            due_back_at TEXT,
            note TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
            FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE SET NULL
        )'
    );

    ensure_column_exists($pdo, 'equipment_logs', 'player_id', 'INTEGER');
    ensure_column_exists($pdo, 'equipment_logs', 'borrower_name', 'TEXT');
    ensure_column_exists($pdo, 'equipment_logs', 'due_back_at', 'TEXT');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS club_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            event_type TEXT NOT NULL,
            start_at TEXT NOT NULL,
            location TEXT,
            details TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS attendance_records (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            event_id INTEGER NOT NULL,
            player_id INTEGER NOT NULL,
            attendance_status TEXT NOT NULL DEFAULT "Present",
            recorded_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (event_id, player_id),
            FOREIGN KEY (event_id) REFERENCES club_events(id) ON DELETE CASCADE,
            FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS discussion_posts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            author_name TEXT NOT NULL,
            title TEXT NOT NULL,
            body TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS gallery_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            media_url TEXT NOT NULL,
            media_type TEXT NOT NULL DEFAULT "Photo",
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );
}

function ensure_column_exists(PDO $pdo, string $table, string $column, string $definition): void
{
    $stmt = $pdo->query('PRAGMA table_info(' . $table . ')');
    $columns = $stmt->fetchAll();

    foreach ($columns as $item) {
        if (($item['name'] ?? '') === $column) {
            return;
        }
    }

    $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
}

function parse_body(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    return $_POST;
}

function respond_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function next_power_of_two(int $value): int
{
    if ($value <= 1) {
        return 1;
    }

    $power = 1;
    while ($power < $value) {
        $power *= 2;
    }

    return $power;
}

function is_valid_student_id(string $studentId): bool
{
    return (bool)preg_match('/^[A-Z0-9]{6,12}$/i', $studentId);
}

function membership_status(float $feeAmount, float $feePaid): string
{
    if ($feePaid >= $feeAmount) {
        return 'Paid';
    }

    if ($feePaid <= 0.0) {
        return 'Outstanding';
    }

    return 'Partial';
}

function normalize_tournament_format(string $format): string
{
    $allowed = ['Single Elimination', 'Round Robin', 'Double Elimination'];

    foreach ($allowed as $candidate) {
        if (strcasecmp($candidate, $format) === 0) {
            return $candidate;
        }
    }

    return 'Single Elimination';
}

function normalize_datetime_input(string $value): string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return '';
    }

    return str_replace('T', ' ', $trimmed) . (strlen($trimmed) === 16 ? ':00' : '');
}
