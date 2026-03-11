<?php
/**
 * VoteReach NG
 * File: api/stats.php
 * Purpose: JSON API for dashboard charts and live stats
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Allow canvassers to see their own stats, admins see everything
if (!isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = getCurrentUser();
$is_admin = isAdmin();
$canvasser_id = $_GET['canvasser_id'] ?? null;
$days = (int)($_GET['days'] ?? 30);

// If not admin, force canvasser_id to self
if (!$is_admin) {
    $canvasser_id = $user['id'];
}

$response = [
    'summary' => [],
    'daily_trend' => [],
    'state_breakdown' => [],
    'status_counts' => []
];

// 1. Daily Trend
$trend_sql = "SELECT DATE(created_at) as date, COUNT(*) as count FROM voters WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)";
$params = [$days];

if ($canvasser_id) {
    $trend_sql .= " AND canvasser_id = ?";
    $params[] = $canvasser_id;
}

$trend_sql .= " GROUP BY DATE(created_at) ORDER BY date ASC";
$stmt = $pdo->prepare($trend_sql);
$stmt->execute($params);
$response['daily_trend'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Status Counts
$status_sql = "SELECT status, COUNT(*) as count FROM voters WHERE 1=1";
$params = [];
if ($canvasser_id) {
    $status_sql .= " AND canvasser_id = ?";
    $params[] = $canvasser_id;
}
$status_sql .= " GROUP BY status";
$stmt = $pdo->prepare($status_sql);
$stmt->execute($params);
$response['status_counts'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// 3. State Breakdown (Admins only)
if ($is_admin) {
    $state_sql = "SELECT s.name, COUNT(v.id) as count 
                  FROM states s 
                  JOIN voters v ON s.id = v.state_id 
                  GROUP BY s.id 
                  ORDER BY count DESC";
    $response['state_breakdown'] = $pdo->query($state_sql)->fetchAll(PDO::FETCH_KEY_PAIR);
}

header('Content-Type: application/json');
echo json_encode($response);
exit;
