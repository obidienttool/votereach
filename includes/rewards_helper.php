<?php
/**
 * VoteReach NG
 * File: includes/rewards_helper.php
 * Purpose: Logic for calculating canvasser rewards and payouts
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/settings_helper.php';

/**
 * Calculate total earned rewards for a specific canvasser
 */
function calculateCanvasserEarnings(int $canvasser_id): array {
    global $pdo;

    // Fetch Milestone Settings
    $inec_milestone = (int)getSetting('reward_inec_milestone', 50);
    $inec_amount = (float)getSetting('reward_inec_amount', 500);
    $adc_milestone = (int)getSetting('reward_adc_milestone', 50);
    $adc_amount = (float)getSetting('reward_adc_amount', 300);

    // Count registrations for this canvasser
    // We only count registrations where the specific flag is set
    $stmt = $pdo->prepare("SELECT 
        COUNT(CASE WHEN register_inec = 1 THEN 1 END) as inec_count,
        COUNT(CASE WHEN register_adc = 1 THEN 1 END) as adc_count
        FROM voters WHERE canvasser_id = ?");
    $stmt->execute([$canvasser_id]);
    $counts = $stmt->fetch();

    $inec_count = $counts['inec_count'] ?? 0;
    $adc_count = $counts['adc_count'] ?? 0;

    // Calculate Milestones
    $inec_milestones_reached = $inec_milestone > 0 ? floor($inec_count / $inec_milestone) : 0;
    $adc_milestones_reached = $adc_milestone > 0 ? floor($adc_count / $adc_milestone) : 0;

    $inec_earnings = $inec_milestones_reached * $inec_amount;
    $adc_earnings = $adc_milestones_reached * $adc_amount;

    return [
        'inec_count' => $inec_count,
        'adc_count' => $adc_count,
        'inec_milestones' => $inec_milestones_reached,
        'adc_milestones' => $adc_milestones_reached,
        'inec_earnings' => $inec_earnings,
        'adc_earnings' => $adc_earnings,
        'total' => $inec_earnings + $adc_earnings
    ];
}

/**
 * Get total payouts earned by ALL canvassers combined
 */
function getTotalSystemPayouts(): float {
    global $pdo;
    
    // Get all active canvassers
    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'canvasser' AND is_active = 1");
    $canvassers = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $total_payout = 0;
    foreach ($canvassers as $id) {
        $rewards = calculateCanvasserEarnings((int)$id);
        $total_payout += $rewards['total'];
    }
    
    return (float)$total_payout;
}
