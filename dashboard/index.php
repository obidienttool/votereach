<?php
/**
 * VoteReach NG
 * File: dashboard/index.php
 * Purpose: Canvasser personal dashboard (stats, referral link, recent voters)
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/settings_helper.php';

// Require canvasser role
requireRole(['canvasser', 'admin', 'superadmin']);

$user_id = $_SESSION['user_id'];
$app_name = getSetting('app_name', 'VoteReach NG');
$primary_color = getSetting('primary_color', '#16a34a');

// 1. Fetch Stats
// Total
$stmt = $pdo->prepare("SELECT COUNT(*) FROM voters WHERE canvasser_id = ?");
$stmt->execute([$user_id]);
$total_regs = $stmt->fetchColumn();

// This Month
$stmt = $pdo->prepare("SELECT COUNT(*) FROM voters WHERE canvasser_id = ? AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
$stmt->execute([$user_id]);
$month_regs = $stmt->fetchColumn();

// Today
$stmt = $pdo->prepare("SELECT COUNT(*) FROM voters WHERE canvasser_id = ? AND DATE(created_at) = CURRENT_DATE()");
$stmt->execute([$user_id]);
$today_regs = $stmt->fetchColumn();

// INEC & African Democratic Congress (ADC)
$stmt = $pdo->prepare("SELECT 
    SUM(register_inec) as inec_count, 
    SUM(register_adc) as adc_count 
    FROM voters WHERE canvasser_id = ?");
$stmt->execute([$user_id]);
$optins = $stmt->fetch();

// 2. Fetch Rank
$stmt = $pdo->prepare("SELECT rank FROM (
    SELECT canvasser_id, COUNT(*) as total, RANK() OVER (ORDER BY COUNT(*) DESC) as rank 
    FROM voters WHERE canvasser_id IS NOT NULL 
    GROUP BY canvasser_id
) as rankings WHERE canvasser_id = ?");
$stmt->execute([$user_id]);
$rank = $stmt->fetchColumn() ?: '-';

$stmt = $pdo->query("SELECT COUNT(DISTINCT canvasser_id) FROM voters WHERE canvasser_id IS NOT NULL");
$total_canvassers = $stmt->fetchColumn();

// 3. Recent Voters
$stmt = $pdo->prepare("SELECT v.*, s.name as state_name 
    FROM voters v 
    JOIN states s ON v.state_id = s.id 
    WHERE v.canvasser_id = ? 
    ORDER BY v.created_at DESC LIMIT 10");
$stmt->execute([$user_id]);
$recent_voters = $stmt->fetchAll();

// 4. Referral link
$user = getCurrentUser();
$ref_code = $user['referral_code'];
$ref_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]/votereach/?ref=" . $ref_code;

// 5. Chart Data (30 days registrations)
$chart_data = [];
$chart_labels = [];
for ($i = 29; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM voters WHERE canvasser_id = ? AND DATE(created_at) = ?");
    $stmt->execute([$user_id, $date]);
    $chart_data[] = $stmt->fetchColumn();
    $chart_labels[] = date('d M', strtotime($date));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | <?= htmlspecialchars($app_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50 pb-20 md:pb-0 md:pl-64 font-sans text-gray-900">

    <!-- Mobile Header -->
    <header class="md:hidden bg-white shadow-sm sticky top-0 z-40 p-4 flex justify-between items-center">
        <h1 class="text-lg font-bold text-green-700"><?= htmlspecialchars($app_name) ?></h1>
        <div class="flex items-center space-x-3">
             <span class="text-xs bg-green-100 text-green-700 font-bold px-2 py-1 rounded">Rank #<?= $rank ?></span>
             <a href="../logout.php" class="text-gray-400"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </header>

    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="p-4 md:p-8">
        
        <!-- Welcome & Referral -->
        <div class="mb-8">
            <h2 class="text-2xl font-extrabold text-gray-900">Welcome, <?= explode(' ', $_SESSION['user_name'])[0] ?>!</h2>
            <p class="text-gray-500 text-sm">You are doing a great job in <?= $user['state_id'] ? 'your assigned state' : 'Nigeria' ?>.</p>
            
            <div class="mt-6 bg-green-600 p-4 rounded-2xl text-white shadow-xl shadow-green-100">
                <p class="text-xs opacity-80 mb-1">YOUR REFERRAL LINK</p>
                <div class="flex items-center justify-between bg-white bg-opacity-10 p-2 rounded-lg border border-white border-opacity-20">
                    <span class="text-sm font-mono truncate mr-2"><?= $ref_link ?></span>
                    <button onclick="copyRef()" class="bg-white text-green-700 px-3 py-1 rounded font-bold text-xs whitespace-nowrap">
                        <i class="fas fa-copy mr-1"></i> Copy
                    </button>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100">
                <p class="text-xs text-gray-500 mb-1">TODAY</p>
                <p class="text-2xl font-black text-green-600"><?= $today_regs ?></p>
            </div>
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100">
                <p class="text-xs text-gray-500 mb-1">THIS MONTH</p>
                <p class="text-2xl font-black text-gray-900"><?= $month_regs ?></p>
            </div>
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100">
                <p class="text-xs text-gray-500 mb-1">TOTAL</p>
                <p class="text-2xl font-black text-gray-900"><?= $total_regs ?></p>
            </div>
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100">
                <p class="text-xs text-gray-500 mb-1">YOUR RANK</p>
                <p class="text-2xl font-black text-gray-900">#<?= $rank ?> <span class="text-xs font-normal text-gray-400">of <?= $total_canvassers ?></span></p>
            </div>
        </div>

        <!-- Charts Dashboard -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <h3 class="font-bold text-gray-800 mb-4">Daily Activity (30 Days)</h3>
                <canvas id="regsChart" height="200"></canvas>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center justify-center">
                    <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center text-xl mb-2">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <p class="text-2xl font-bold"><?= $optins['inec_count'] ?: 0 ?></p>
                    <p class="text-xs text-gray-500">INEC Opt-ins</p>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center justify-center">
                    <div class="w-12 h-12 bg-black bg-opacity-90 text-white rounded-full flex items-center justify-center text-xl mb-2">
                        <i class="fas fa-flag"></i>
                    </div>
                    <p class="text-2xl font-bold"><?= $optins['adc_count'] ?: 0 ?></p>
                    <p class="text-xs text-gray-500">African Democratic Congress (ADC) Opt-ins</p>
                </div>
                <div class="col-span-2 bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                    <h3 class="font-bold text-gray-800 mb-3">Goal Progress</h3>
                    <?php
                        $target = (int)getSetting('canvasser_monthly_target', 200);
                        $percent = min(100, round(($month_regs / $target) * 100));
                    ?>
                    <div class="flex justify-between text-xs mb-1">
                        <span><?= $month_regs ?> of <?= $target ?> monthly target</span>
                        <span class="font-bold"><?= $percent ?>%</span>
                    </div>
                    <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                        <div class="bg-green-600 h-full transition-all duration-1000" style="width: <?= $percent ?>%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Registrations -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-50 flex justify-between items-center">
                <h3 class="font-bold text-gray-800">Your Recent Registrations</h3>
                <a href="#" class="text-sm text-green-600 font-bold">See All</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                        <tr>
                            <th class="px-6 py-3">Voter Name</th>
                            <th class="px-6 py-3">State/Ward</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3">Options</th>
                            <th class="px-6 py-3">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if (empty($recent_voters)): ?>
                        <tr><td colspan="5" class="px-6 py-10 text-center text-gray-400 italic">No registrations yet. Start canvassing!</td></tr>
                        <?php else: ?>
                            <?php foreach ($recent_voters as $v): ?>
                            <tr>
                                <td class="px-6 py-4 font-bold text-gray-900"><?= htmlspecialchars($v['full_name']) ?></td>
                                <td class="px-6 py-4 text-xs">
                                    <p><?= htmlspecialchars($v['state_name']) ?></p>
                                    <p class="text-gray-400"><?= htmlspecialchars($v['lga']) ?></p>
                                </td>
                                <td class="px-6 py-4">
                                    <?php 
                                        $colors = [
                                            'pending' => 'bg-yellow-100 text-yellow-700',
                                            'verified' => 'bg-green-100 text-green-700',
                                            'duplicate' => 'bg-orange-100 text-orange-700',
                                            'flagged' => 'bg-red-100 text-red-700'
                                        ];
                                        $color = $colors[$v['status']] ?? 'bg-gray-100';
                                    ?>
                                    <span class="px-2 py-1 rounded-full text-[10px] uppercase font-bold <?= $color ?>">
                                        <?= $v['status'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 space-x-1">
                                    <?php if ($v['register_inec']): ?>
                                        <i class="fas fa-id-card text-blue-500" title="INEC"></i>
                                    <?php endif; ?>
                                    <?php if ($v['register_adc']): ?>
                                        <i class="fas fa-flag text-black" title="African Democratic Congress (ADC)"></i>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-400">
                                    <?= date('d M, H:i', strtotime($v['created_at'])) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Mobile Navigation Bar -->
    <nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-100 flex md:hidden z-50">
        <a href="index.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-green-600">
            <i class="fas fa-chart-line text-xl mb-1"></i> STATS
        </a>
        <a href="leaderboard.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-trophy text-xl mb-1"></i> LEADERS
        </a>
        <a href="ai.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-robot text-xl mb-1"></i> AI COACH
        </a>
        <a href="rewards.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-award text-xl mb-1"></i> REWARDS
        </a>
        <a href="settings.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-cog text-xl mb-1"></i> SETTINGS
        </a>
    </nav>

    <script>
        // Chart.js Configuration
        const ctx = document.getElementById('regsChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chart_labels) ?>,
                datasets: [{
                    label: 'Registrations',
                    data: <?= json_encode($chart_data) ?>,
                    backgroundColor: '<?= $primary_color ?>33', // 20% opacity
                    borderColor: '<?= $primary_color ?>',
                    borderWidth: 2,
                    borderRadius: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, grid: { display: false } },
                    x: { grid: { display: false } }
                },
                plugins: { legend: { display: false } }
            }
        });

        // Copy Referral Link
        function copyRef() {
            navigator.clipboard.writeText('<?= $ref_link ?>').then(() => {
                alert('Referral link copied to clipboard!');
            });
        }
    </script>
    <?php include __DIR__ . '/../includes/mobile_nav.php'; ?>
</body>
</html>
