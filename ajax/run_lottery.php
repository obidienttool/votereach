<?php
/**
 * VoteReach NG
 * File: api/run_lottery.php
 * Purpose: Process random lottery draw from verified voters
 * Last Updated: 2026-03-10
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Require admin role
if (!isAdmin()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $draw_name = sanitizeInput($_POST['draw_name'] ?? '');
        $prize_desc = sanitizeInput($_POST['prize_description'] ?? '');
        $prize_amt = (float)($_POST['prize_amount'] ?? 0);
        $winner_count = (int)($_POST['winners_count'] ?? 1);
        $state_id = (int)($_POST['state_id'] ?? 0);

        if (empty($draw_name)) throw new Exception("Draw name is required.");

        // 1. Fetch eligible voters (Verified only)
        $query = "SELECT id FROM voters WHERE status = 'verified'";
        $params = [];
        if ($state_id > 0) {
            $query .= " AND state_id = ?";
            $params[] = $state_id;
        }
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $voter_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (count($voter_ids) < $winner_count) {
            throw new Exception("Not enough eligible verified voters (found " . count($voter_ids) . ").");
        }

        // 2. Pick random winners
        shuffle($voter_ids);
        $winners = array_slice($voter_ids, 0, $winner_count);

        // 3. Create Draw Record
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("INSERT INTO lottery_draws (draw_name, prize_description, prize_amount, winners_count, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$draw_name, $prize_desc, $prize_amt, $winner_count, $_SESSION['user_id']]);
        $draw_id = $pdo->lastInsertId();

        // 4. Insert Winners
        $stmt = $pdo->prepare("INSERT INTO lottery_winners (draw_id, voter_id, prize_amount) VALUES (?, ?, ?)");
        foreach ($winners as $vid) {
            $stmt->execute([$draw_id, $vid, $prize_amt]);
        }

        $pdo->commit();
        
        logActivity('lottery_run', "Run lottery draw: $draw_name (Winners: $winner_count)");
        
        header('Location: ../dashboard/incentives.php?success=Lottery draw "' . urlencode($draw_name) . '" completed successfully! ' . $winner_count . ' winners picked.');
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        header('Location: ../dashboard/incentives.php?error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: ../dashboard/incentives.php');
}
