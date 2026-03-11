<?php
/**
 * VoteReach NG
 * File: dashboard/rewards.php
 * Purpose: Canvasser rewards and earnings overview
 * Last Updated: 2026-03-10
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/settings_helper.php';
require_once __DIR__ . '/../includes/rewards_helper.php';

// Require login
requireAuth();

$user_id = $_SESSION['user_id'];
$app_name = getSetting('app_name', 'VoteReach NG');
$primary_color = getSetting('primary_color', '#16a34a');

// Fetch rankings and basic stats
$stmt = $pdo->prepare("SELECT rank FROM (
    SELECT canvasser_id, COUNT(*) as total, RANK() OVER (ORDER BY COUNT(*) DESC) as rank 
    FROM voters WHERE canvasser_id IS NOT NULL 
    GROUP BY canvasser_id
) as rankings WHERE canvasser_id = ?");
$stmt->execute([$user_id]);
$rank = $stmt->fetchColumn() ?: '-';

// Calculate Earnings
$earnings = calculateCanvasserEarnings($user_id);

// Registration breakdown for the current user
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN register_inec = 1 THEN 1 ELSE 0 END) as inec_total,
    SUM(CASE WHEN register_adc = 1 THEN 1 ELSE 0 END) as adc_total
    FROM voters WHERE canvasser_id = ?");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

// Milestone settings
$inec_milestone = (int)getSetting('reward_inec_milestone', 50);
$inec_amount = (int)getSetting('reward_inec_amount', 500);
$adc_milestone = (int)getSetting('reward_adc_milestone', 50);
$adc_amount = (int)getSetting('reward_adc_amount', 300);

// Calculate progress to next milestone
$inec_progress = $stats['inec_total'] % $inec_milestone;
$inec_percent = round(($inec_progress / $inec_milestone) * 100);

$adc_progress = $stats['adc_total'] % $adc_milestone;
$adc_percent = round(($adc_progress / $adc_milestone) * 100);

// Fetch Lottery Winners (from current canvasser's registrations)
$stmt = $pdo->prepare("SELECT w.*, v.full_name as voter_name, d.draw_name, d.draw_date 
    FROM lottery_winners w 
    JOIN voters v ON w.voter_id = v.id 
    JOIN lottery_draws d ON w.draw_id = d.id 
    WHERE v.canvasser_id = ? 
    ORDER BY w.created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$my_voter_winners = $stmt->fetchAll();

// Fetch Latest Winners (Global) for motivation
$stmt = $pdo->query("SELECT w.*, v.full_name as voter_name, d.draw_name, s.name as state_name 
    FROM lottery_winners w 
    JOIN voters v ON w.voter_id = v.id 
    JOIN states s ON v.state_id = s.id 
    JOIN lottery_draws d ON w.draw_id = d.id 
    ORDER BY w.created_at DESC LIMIT 3");
$global_winners = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Rewards | <?= htmlspecialchars($app_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-gray-50 pb-20 md:pb-0 md:pl-64 font-sans text-gray-900">

    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="p-4 md:p-8 max-w-4xl">
        
        <header class="mb-8">
            <h2 class="text-2xl font-extrabold text-gray-900 leading-tight">Your Rewards & Achievements</h2>
            <p class="text-gray-500 text-sm">Track your progress and earnings from the field.</p>
        </header>

        <!-- Earnings Summary -->
        <div class="bg-white rounded-3xl p-8 shadow-xl shadow-gray-200/50 border border-gray-100 mb-8 relative overflow-hidden">
            <div class="absolute top-0 right-0 p-8 opacity-5">
                <i class="fas fa-coins text-8xl"></i>
            </div>
            <div class="relative z-10">
                <p class="text-xs font-black uppercase tracking-widest text-gray-400 mb-2">Total Estimated Earnings</p>
                <h3 class="text-5xl font-black text-green-600">₦<?= number_format($earnings['total'], 2) ?></h3>
                <div class="flex flex-wrap gap-4 mt-6">
                    <div class="bg-green-50 px-4 py-2 rounded-xl text-green-700 font-bold border border-green-100">
                        <i class="fas fa-check-circle mr-2"></i> Rank #<?= $rank ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- INEC Milestone -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center">
                            <i class="fas fa-id-card"></i>
                        </div>
                        <h4 class="font-bold text-gray-800">INEC Milestones</h4>
                    </div>
                    <span class="text-xs font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded">₦<?= $inec_amount ?> / <?= $inec_milestone ?> regs</span>
                </div>
                
                <div class="mb-4">
                    <p class="text-2xl font-black text-gray-900">₦<?= number_format($earnings['inec_earnings'], 2) ?></p>
                    <p class="text-xs text-gray-400 font-bold"><?= $stats['inec_total'] ?> Total INEC registrations</p>
                </div>

                <div class="space-y-1">
                    <div class="flex justify-between text-[10px] font-bold text-gray-500 uppercase">
                        <span>Next Milestone: <?= $inec_progress ?> / <?= $inec_milestone ?></span>
                        <span><?= $inec_percent ?>%</span>
                    </div>
                    <div class="w-full bg-gray-50 h-1.5 rounded-full overflow-hidden">
                        <div class="bg-blue-500 h-full rounded-full" style="width: <?= $inec_percent ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- African Democratic Congress (ADC) Milestone -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gray-900 text-white rounded-lg flex items-center justify-center">
                            <i class="fas fa-flag"></i>
                        </div>
                        <h4 class="font-bold text-gray-800">African Democratic Congress (ADC) Milestones</h4>
                    </div>
                    <span class="text-xs font-bold text-gray-600 bg-gray-100 px-2 py-1 rounded">₦<?= $adc_amount ?> / <?= $adc_milestone ?> regs</span>
                </div>
                
                <div class="mb-4">
                    <p class="text-2xl font-black text-gray-900">₦<?= number_format($earnings['adc_earnings'], 2) ?></p>
                    <p class="text-xs text-gray-400 font-bold"><?= $stats['adc_total'] ?> Total African Democratic Congress (ADC) registrations</p>
                </div>

                <div class="space-y-1">
                    <div class="flex justify-between text-[10px] font-bold text-gray-500 uppercase">
                        <span>Next Milestone: <?= $adc_progress ?> / <?= $adc_milestone ?></span>
                        <span><?= $adc_percent ?>%</span>
                    </div>
                    <div class="w-full bg-gray-50 h-1.5 rounded-full overflow-hidden">
                        <div class="bg-gray-800 h-full rounded-full" style="width: <?= $adc_percent ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- Total stats card -->
            <div class="md:col-span-2 bg-gradient-to-br from-green-600 to-green-700 p-8 rounded-3xl text-white shadow-xl shadow-green-100">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div>
                        <h3 class="text-xl font-bold mb-2">Keep up the great work!</h3>
                        <p class="text-white/70 text-sm">Your field operations are helping build a stronger democracy. Every registration counts towards your next payout.</p>
                    </div>
                    <a href="index.php" class="bg-white text-green-700 px-6 py-3 rounded-xl font-black text-center shadow-lg hover:bg-green-50 transition active:scale-95">
                        VIEW DASHBOARD <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>

        </div>

        <div class="mt-12 p-6 bg-yellow-50 rounded-2xl border border-yellow-200 flex items-start space-x-4">
            <i class="fas fa-info-circle text-yellow-600 mt-1"></i>
            <div>
                <h5 class="text-sm font-bold text-yellow-800">Payout Information</h5>
                <p class="text-xs text-yellow-700 leading-relaxed mt-1">
                    Estimated earnings are calculated based on your total verified registrations and the configured milestone system. Please contact your admin for payment processing details and verification status updates.
                </p>
            </div>
        </div>

    </main>

    <!-- Mobile Navigation Bar -->
    <nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-100 flex md:hidden z-50">
        <a href="index.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-chart-line text-xl mb-1"></i> STATS
        </a>
        <a href="leaderboard.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-trophy text-xl mb-1"></i> LEADERS
        </a>
        <a href="ai.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-robot text-xl mb-1"></i> AI COACH
        </a>
        <a href="rewards.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-green-600">
            <i class="fas fa-award text-xl mb-1"></i> REWARDS
        </a>
        <a href="settings.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-cog text-xl mb-1"></i> SETTINGS
        </a>
    </nav>

    <?php include __DIR__ . '/../includes/mobile_nav.php'; ?>
</body>
</html>
