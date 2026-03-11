<?php
/**
 * VoteReach NG
 * File: dashboard/admin.php
 * Purpose: National admin overview dashboard
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/settings_helper.php';
require_once __DIR__ . '/../includes/rewards_helper.php';

// Require admin role
requireRole(['admin', 'superadmin']);

$app_name = getSetting('app_name', 'VoteReach NG');
$primary_color = getSetting('primary_color', '#16a34a');

// 1. Summary Cards
$total_voters = $pdo->query("SELECT COUNT(*) FROM voters")->fetchColumn();
$active_canvassers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'canvasser' AND is_active = 1")->fetchColumn();
$active_states = $pdo->query("SELECT COUNT(DISTINCT state_id) FROM voters")->fetchColumn();
$today_regs = $pdo->query("SELECT COUNT(*) FROM voters WHERE DATE(created_at) = CURRENT_DATE()")->fetchColumn();
$total_payouts = getTotalSystemPayouts();

// 2. Status Breakdown
$status_counts = $pdo->query("SELECT status, COUNT(*) as count FROM voters GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

// 3. Top Canvassers (Leaderboard)
$stmt = $pdo->query("SELECT u.full_name, s.name as state_name, COUNT(v.id) as total 
    FROM users u 
    LEFT JOIN voters v ON u.id = v.canvasser_id 
    LEFT JOIN states s ON u.state_id = s.id
    WHERE u.role = 'canvasser'
    GROUP BY u.id 
    ORDER BY total DESC 
    LIMIT 5");
$leaderboard = $stmt->fetchAll();

// 4. Regional Activity (Top 5 States)
$stmt = $pdo->query("SELECT s.name, COUNT(v.id) as total 
    FROM states s 
    JOIN voters v ON s.id = v.state_id 
    GROUP BY s.id 
    ORDER BY total DESC 
    LIMIT 5");
$state_activity = $stmt->fetchAll();

// 5. Chart Data (90 day trend)
$trend_data = [];
$trend_labels = [];
for ($i = 89; $i >= 0; $i--) {
    if ($i % 5 === 0 || $i === 0) { // Only sample every 5 days for the labels to keep it clean
        $date = date('Y-m-d', strtotime("-$i days"));
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM voters WHERE DATE(created_at) = ?");
        $stmt->execute([$date]);
        $trend_data[] = $stmt->fetchColumn();
        $trend_labels[] = date('d M', strtotime($date));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | <?= htmlspecialchars($app_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50 pb-20 md:pb-0 md:pl-64 font-sans text-gray-900">

    <!-- Mobile Header -->
    <header class="md:hidden bg-white shadow-sm sticky top-0 z-40 p-4 flex justify-between items-center">
        <h1 class="text-lg font-bold text-green-700"><?= htmlspecialchars($app_name) ?></h1>
        <a href="../logout.php" class="text-gray-400"><i class="fas fa-sign-out-alt"></i></a>
    </header>

    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="p-4 md:p-8">
        
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
            <div>
                <h2 class="text-2xl font-extrabold text-gray-900">National Overview</h2>
                <p class="text-gray-500 text-sm">Real-time data from all canvassers across Nigeria.</p>
            </div>
            <div class="flex space-x-2">
                <button class="bg-white border border-gray-200 text-gray-700 px-4 py-2 rounded-xl text-sm font-bold flex items-center hover:bg-gray-50">
                    <i class="fas fa-calendar mr-2"></i> Last 90 Days
                </button>
                <a href="../ajax/export_csv.php" class="bg-green-600 text-white px-4 py-2 rounded-xl text-sm font-bold flex items-center shadow-lg shadow-green-100 hover:bg-green-700 transition">
                    <i class="fas fa-download mr-2"></i> Export All
                </a>
            </div>
        </div>

        <!-- Summary Grid -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 relative overflow-hidden">
                <div class="absolute -right-4 -top-4 text-green-50 opacity-50 text-6xl"><i class="fas fa-id-card"></i></div>
                <p class="text-xs text-gray-400 font-bold uppercase tracking-widest mb-2">Total Voters</p>
                <p class="text-3xl font-black text-gray-900"><?= number_format($total_voters) ?></p>
                <p class="text-xs text-green-600 mt-2 font-bold"><i class="fas fa-arrow-up mr-1"></i> <?= $today_regs ?> today</p>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 relative overflow-hidden">
                <div class="absolute -right-4 -top-4 text-blue-50 opacity-50 text-6xl"><i class="fas fa-users"></i></div>
                <p class="text-xs text-gray-400 font-bold uppercase tracking-widest mb-2">Canvassers</p>
                <p class="text-3xl font-black text-gray-900"><?= number_format($active_canvassers) ?></p>
                <p class="text-xs text-gray-500 mt-2">Active across Nigeria</p>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 relative overflow-hidden">
                <div class="absolute -right-4 -top-4 text-orange-50 opacity-50 text-6xl"><i class="fas fa-map-location-dot"></i></div>
                <p class="text-xs text-gray-400 font-bold uppercase tracking-widest mb-2">Active States</p>
                <p class="text-3xl font-black text-gray-900"><?= $active_states ?></p>
                <p class="text-xs text-gray-500 mt-2">of 37 regions</p>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 relative overflow-hidden">
                <div class="absolute -right-4 -top-4 text-red-50 opacity-50 text-6xl"><i class="fas fa-copy"></i></div>
                <p class="text-xs text-gray-400 font-bold uppercase tracking-widest mb-2">Duplicates</p>
                <p class="text-3xl font-black text-red-600"><?= number_format($status_counts['duplicate'] ?? 0) ?></p>
                <p class="text-xs text-gray-400 mt-2">Flagged for review</p>
            </div>
        </div>

        <!-- Payouts Card -->
        <div class="grid grid-cols-1 gap-4 mb-8">
            <div class="bg-amber-500 p-6 rounded-2xl shadow-xl shadow-amber-100 relative overflow-hidden text-white">
                <div class="absolute -right-4 -top-4 text-white opacity-20 text-8xl"><i class="fas fa-money-bill-wave"></i></div>
                <div class="flex items-center justify-between relative z-10">
                    <div>
                        <p class="text-xs font-black uppercase tracking-widest mb-1 opacity-80">Total Estimated Payouts</p>
                        <h3 class="text-4xl font-black">₦<?= number_format($total_payouts) ?></h3>
                        <p class="text-xs mt-2 opacity-80 font-bold">Accumulated from all milestones</p>
                    </div>
                    <a href="canvassers.php" class="bg-white/20 hover:bg-white/30 p-4 rounded-xl transition text-sm font-black uppercase tracking-widest">
                        Manage Team <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Trend Chart -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 mb-8">
            <h3 class="font-bold text-gray-800 mb-6">Growth Trend (Last 90 Days)</h3>
            <div class="h-64">
                <canvas id="trendChart"></canvas>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
            <!-- Leaderboard -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-50">
                    <h3 class="font-bold text-gray-800">Top Canvassers</h3>
                </div>
                <div class="p-2">
                    <?php if (empty($leaderboard)): ?>
                        <p class="p-8 text-center text-gray-400 italic">No activity yet.</p>
                    <?php else: ?>
                        <?php foreach ($leaderboard as $idx => $c): ?>
                        <div class="flex items-center p-3 hover:bg-gray-50 rounded-xl transition">
                            <div class="w-8 h-8 rounded-full bg-green-50 text-green-700 flex items-center justify-center font-bold text-sm mr-4">
                                <?= $idx + 1 ?>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-bold"><?= htmlspecialchars($c['full_name']) ?></p>
                                <p class="text-[10px] text-gray-400"><?= htmlspecialchars($c['state_name'] ?? 'N/A') ?></p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-black"><?= number_format($c['total']) ?></p>
                                <p class="text-[10px] text-gray-400 font-bold uppercase">Regs</p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="p-4 bg-gray-50 text-center">
                    <a href="canvassers.php" class="text-xs font-bold text-green-600 uppercase tracking-widest">View Full Leaderboard</a>
                </div>
            </div>

            <!-- Regional Activity -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-50">
                    <h3 class="font-bold text-gray-800">Regional Performance</h3>
                </div>
                <div class="p-6">
                    <div class="space-y-6">
                        <?php if (empty($state_activity)): ?>
                            <p class="text-center text-gray-400 italic">No regional data.</p>
                        <?php else: ?>
                            <?php foreach ($state_activity as $s): ?>
                            <?php 
                                $percent = round(($s['total'] / $total_voters) * 100);
                            ?>
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="font-bold"><?= htmlspecialchars($s['name']) ?></span>
                                    <span class="text-gray-400"><?= number_format($s['total']) ?> (<?= $percent ?>%)</span>
                                </div>
                                <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                                    <div class="bg-green-500 h-full" style="width: <?= $percent ?>%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <!-- Mobile Navigation Bar -->
    <nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-100 flex md:hidden z-50">
        <a href="admin.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-green-600">
            <i class="fas fa-chart-pie text-xl mb-1"></i> OVERVIEW
        </a>
        <a href="canvassers.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-users text-xl mb-1"></i> CANVASSERS
        </a>
        <a href="voters.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-id-card text-xl mb-1"></i> VOTERS
        </a>
        <a href="settings.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-cog text-xl mb-1"></i> SETTINGS
        </a>
    </nav>

    <script>
        // Trend Chart
        const ctx = document.getElementById('trendChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode($trend_labels) ?>,
                datasets: [{
                    label: 'New Registrations',
                    data: <?= json_encode($trend_data) ?>,
                    borderColor: '<?= $primary_color ?>',
                    backgroundColor: '<?= $primary_color ?>11',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 3,
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                    x: { grid: { display: false } }
                }
            }
        });
    </script>
    <?php include __DIR__ . '/../includes/mobile_nav.php'; ?>
</body>
</html>
