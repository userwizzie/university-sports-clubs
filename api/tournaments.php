<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    if ($action === 'entries') {
        $tournamentId = (int)($_GET['tournament_id'] ?? 0);
        if ($tournamentId <= 0) {
            respond_json(['error' => 'Tournament id is required.'], 422);
        }

        $stmt = $pdo->prepare(
            'SELECT te.id, te.seed, te.created_at, p.id AS player_id, p.full_name, p.skill_level
             FROM tournament_entries te
             INNER JOIN players p ON p.id = te.player_id
             WHERE te.tournament_id = :tournament_id
             ORDER BY COALESCE(te.seed, 9999), te.created_at'
        );
        $stmt->execute([':tournament_id' => $tournamentId]);
        respond_json(['entries' => $stmt->fetchAll()]);
    }

    if ($action === 'bracket') {
        $tournamentId = (int)($_GET['tournament_id'] ?? 0);
        if ($tournamentId <= 0) {
            respond_json(['error' => 'Tournament id is required.'], 422);
        }

        $stmt = $pdo->prepare(
            'SELECT
                m.id,
                m.round_number,
                m.match_number,
                m.status,
                m.player1_id,
                p1.full_name AS player1_name,
                m.player2_id,
                p2.full_name AS player2_name,
                m.winner_id,
                w.full_name AS winner_name
             FROM matches m
             LEFT JOIN players p1 ON p1.id = m.player1_id
             LEFT JOIN players p2 ON p2.id = m.player2_id
             LEFT JOIN players w ON w.id = m.winner_id
             WHERE m.tournament_id = :tournament_id
             ORDER BY m.round_number, m.match_number'
        );
        $stmt->execute([':tournament_id' => $tournamentId]);

        $rows = $stmt->fetchAll();
        $grouped = [];
        foreach ($rows as $row) {
            $roundKey = 'Round ' . $row['round_number'];
            if (!isset($grouped[$roundKey])) {
                $grouped[$roundKey] = [];
            }
            $grouped[$roundKey][] = $row;
        }

        respond_json(['rounds' => $grouped]);
    }

    $stmt = $pdo->query(
        'SELECT
            t.id,
            t.name,
            t.event_date,
            t.status,
            t.created_at,
            COUNT(DISTINCT te.id) AS participant_count,
            COUNT(DISTINCT m.id) AS match_count
         FROM tournaments t
         LEFT JOIN tournament_entries te ON te.tournament_id = t.id
         LEFT JOIN matches m ON m.tournament_id = t.id
         GROUP BY t.id
         ORDER BY t.event_date DESC, t.created_at DESC'
    );

    respond_json(['tournaments' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $body = parse_body();
    $postAction = (string)($body['action'] ?? '');

    if ($postAction === 'create') {
        $name = trim((string)($body['name'] ?? ''));
        $eventDate = trim((string)($body['event_date'] ?? ''));

        if ($name === '' || $eventDate === '') {
            respond_json(['error' => 'Name and event date are required.'], 422);
        }

        $stmt = $pdo->prepare('INSERT INTO tournaments (name, event_date) VALUES (:name, :event_date)');
        $stmt->execute([
            ':name' => $name,
            ':event_date' => $eventDate,
        ]);

        respond_json(['message' => 'Tournament created.'], 201);
    }

    if ($postAction === 'register_player') {
        $tournamentId = (int)($body['tournament_id'] ?? 0);
        $playerId = (int)($body['player_id'] ?? 0);
        $seed = isset($body['seed']) && $body['seed'] !== '' ? (int)$body['seed'] : null;

        if ($tournamentId <= 0 || $playerId <= 0) {
            respond_json(['error' => 'Tournament and player are required.'], 422);
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO tournament_entries (tournament_id, player_id, seed)
                 VALUES (:tournament_id, :player_id, :seed)'
            );
            $stmt->execute([
                ':tournament_id' => $tournamentId,
                ':player_id' => $playerId,
                ':seed' => $seed,
            ]);
        } catch (PDOException $exception) {
            if ((int)$exception->getCode() === 23000) {
                respond_json(['error' => 'Player already registered in this tournament.'], 409);
            }

            throw $exception;
        }

        respond_json(['message' => 'Player added to tournament.'], 201);
    }

    if ($postAction === 'generate_bracket') {
        $tournamentId = (int)($body['tournament_id'] ?? 0);
        if ($tournamentId <= 0) {
            respond_json(['error' => 'Tournament id is required.'], 422);
        }

        $countStmt = $pdo->prepare('SELECT COUNT(*) AS total FROM matches WHERE tournament_id = :tournament_id');
        $countStmt->execute([':tournament_id' => $tournamentId]);
        $totalMatches = (int)$countStmt->fetchColumn();

        if ($totalMatches > 0) {
            respond_json(['error' => 'Bracket already exists for this tournament.'], 409);
        }

        $entryStmt = $pdo->prepare(
            'SELECT te.player_id
             FROM tournament_entries te
             WHERE te.tournament_id = :tournament_id
             ORDER BY COALESCE(te.seed, 9999), te.created_at'
        );
        $entryStmt->execute([':tournament_id' => $tournamentId]);
        $playerIds = array_map(static fn(array $row): int => (int)$row['player_id'], $entryStmt->fetchAll());

        if (count($playerIds) < 2) {
            respond_json(['error' => 'At least 2 players are required to generate a bracket.'], 422);
        }

        $slotCount = next_power_of_two(count($playerIds));
        while (count($playerIds) < $slotCount) {
            $playerIds[] = null;
        }

        $roundCount = 0;
        $tempSlots = $slotCount;
        while ($tempSlots > 1) {
            $roundCount++;
            $tempSlots = intdiv($tempSlots, 2);
        }

        $pdo->beginTransaction();

        try {
            for ($round = 1; $round <= $roundCount; $round++) {
                $matchesInRound = intdiv($slotCount, 2 ** $round);

                for ($match = 1; $match <= $matchesInRound; $match++) {
                    $player1Id = null;
                    $player2Id = null;

                    if ($round === 1) {
                        $slotIndex = ($match - 1) * 2;
                        $player1Id = $playerIds[$slotIndex];
                        $player2Id = $playerIds[$slotIndex + 1];
                    }

                    $insertStmt = $pdo->prepare(
                        'INSERT INTO matches (tournament_id, round_number, match_number, player1_id, player2_id)
                         VALUES (:tournament_id, :round_number, :match_number, :player1_id, :player2_id)'
                    );
                    $insertStmt->execute([
                        ':tournament_id' => $tournamentId,
                        ':round_number' => $round,
                        ':match_number' => $match,
                        ':player1_id' => $player1Id,
                        ':player2_id' => $player2Id,
                    ]);
                }
            }

            $roundOneStmt = $pdo->prepare(
                'SELECT id, match_number, player1_id, player2_id
                 FROM matches
                 WHERE tournament_id = :tournament_id AND round_number = 1
                 ORDER BY match_number'
            );
            $roundOneStmt->execute([':tournament_id' => $tournamentId]);

            foreach ($roundOneStmt->fetchAll() as $match) {
                $winnerId = null;
                if ((int)$match['player1_id'] > 0 && empty($match['player2_id'])) {
                    $winnerId = (int)$match['player1_id'];
                }

                if ((int)$match['player2_id'] > 0 && empty($match['player1_id'])) {
                    $winnerId = (int)$match['player2_id'];
                }

                if ($winnerId !== null) {
                    $updateStmt = $pdo->prepare(
                        'UPDATE matches
                         SET winner_id = :winner_id, status = "Completed"
                         WHERE id = :id'
                    );
                    $updateStmt->execute([
                        ':winner_id' => $winnerId,
                        ':id' => $match['id'],
                    ]);

                    propagate_winner($pdo, $tournamentId, 1, (int)$match['match_number'], $winnerId);
                }
            }

            $statusStmt = $pdo->prepare('UPDATE tournaments SET status = "Bracket Generated" WHERE id = :id');
            $statusStmt->execute([':id' => $tournamentId]);

            $pdo->commit();
        } catch (Throwable $throwable) {
            $pdo->rollBack();
            throw $throwable;
        }

        respond_json(['message' => 'Bracket generated successfully.']);
    }

    if ($postAction === 'record_result') {
        $tournamentId = (int)($body['tournament_id'] ?? 0);
        $matchId = (int)($body['match_id'] ?? 0);
        $winnerId = (int)($body['winner_id'] ?? 0);

        if ($tournamentId <= 0 || $matchId <= 0 || $winnerId <= 0) {
            respond_json(['error' => 'Tournament, match, and winner are required.'], 422);
        }

        $matchStmt = $pdo->prepare(
            'SELECT id, round_number, match_number, player1_id, player2_id, status
             FROM matches
             WHERE id = :id AND tournament_id = :tournament_id'
        );
        $matchStmt->execute([
            ':id' => $matchId,
            ':tournament_id' => $tournamentId,
        ]);
        $match = $matchStmt->fetch();

        if (!$match) {
            respond_json(['error' => 'Match not found.'], 404);
        }

        $player1Id = (int)($match['player1_id'] ?? 0);
        $player2Id = (int)($match['player2_id'] ?? 0);

        if ($winnerId !== $player1Id && $winnerId !== $player2Id) {
            respond_json(['error' => 'Winner must be one of the match players.'], 422);
        }

        $pdo->beginTransaction();

        try {
            $updateStmt = $pdo->prepare(
                'UPDATE matches
                 SET winner_id = :winner_id, status = "Completed"
                 WHERE id = :id'
            );
            $updateStmt->execute([
                ':winner_id' => $winnerId,
                ':id' => $matchId,
            ]);

            propagate_winner(
                $pdo,
                $tournamentId,
                (int)$match['round_number'],
                (int)$match['match_number'],
                $winnerId
            );

            $pdo->commit();
        } catch (Throwable $throwable) {
            $pdo->rollBack();
            throw $throwable;
        }

        respond_json(['message' => 'Match result recorded.']);
    }

    respond_json(['error' => 'Unsupported action.'], 400);
}

respond_json(['error' => 'Method not allowed'], 405);

function propagate_winner(PDO $pdo, int $tournamentId, int $roundNumber, int $matchNumber, int $winnerId): void
{
    $nextRound = $roundNumber + 1;
    $nextMatchNumber = (int)ceil($matchNumber / 2);

    $nextStmt = $pdo->prepare(
        'SELECT id FROM matches
         WHERE tournament_id = :tournament_id
           AND round_number = :round_number
           AND match_number = :match_number'
    );
    $nextStmt->execute([
        ':tournament_id' => $tournamentId,
        ':round_number' => $nextRound,
        ':match_number' => $nextMatchNumber,
    ]);
    $nextMatch = $nextStmt->fetch();

    if (!$nextMatch) {
        $finalStatusStmt = $pdo->prepare('UPDATE tournaments SET status = "Completed" WHERE id = :id');
        $finalStatusStmt->execute([':id' => $tournamentId]);
        return;
    }

    $field = ($matchNumber % 2 === 1) ? 'player1_id' : 'player2_id';
    $updateNextStmt = $pdo->prepare(
        'UPDATE matches SET ' . $field . ' = :winner_id WHERE id = :id'
    );
    $updateNextStmt->execute([
        ':winner_id' => $winnerId,
        ':id' => $nextMatch['id'],
    ]);

    $statusStmt = $pdo->prepare('UPDATE tournaments SET status = "In Progress" WHERE id = :id');
    $statusStmt->execute([':id' => $tournamentId]);
}
