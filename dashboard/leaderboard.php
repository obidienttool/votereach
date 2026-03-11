<?php
/**
 * VoteReach NG
 * File: dashboard/leaderboard.php
 * Purpose: Public leaderboard for canvassers
 * Last Updated: 2026-03-10
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/settings_helper.php';

// Require login
requireAuth();

$user_id = $_SESSION['user_id'];
$app_name = getSetting('app_name', 'VoteReach NG');
$primary_color = getSetting('primary_color', '#16a34a');

$user = getCurrentUser();

// 1. National Rankings (Top 10)
$stmt = $pdo->query("SELECT u.full_name, u.referral_code, s.name as state_name, COUNT(v.id) as total_regs 
    FROM users u 
    JOIN states s ON u.state_id = s.id 
    JOIN voters v ON u.id = v.canvasser_id 
    WHERE u.role = 'canvasser' 
    GROUP BY u.id 
    ORDER BY total_regs DESC 
    LIMIT 10");
$national_top = $stmt->fetchAll();

// 2. State Rankings (Top 5 in current user's state)
$state_top = [];
if ($user['state_id']) {
    $stmt = $pdo->prepare("SELECT u.full_name, u.referral_code, COUNT(v.id) as total_regs 
        FROM users u 
        JOIN voters v ON u.id = v.canvasser_id 
        WHERE u.role = 'canvasser' AND u.state_id = ? 
        GROUP BY u.id 
        ORDER BY total_regs DESC 
        LIMIT 5");
    $stmt->execute([$user['state_id']]);
    $state_top = $stmt->fetchAll();
}

// 3. User's specific rank
$stmt = $pdo->prepare("SELECT rank FROM (
    SELECT canvasser_id, COUNT(*) as total, RANK() OVER (ORDER BY COUNT(*) DESC) as rank 
    FROM voters WHERE canvasser_id IS NOT NULL 
    GROUP BY canvasser_id
) as rankings WHERE canvasser_id = ?");
$stmt->execute([$user_id]);
$my_rank = $stmt->fetchColumn() ?: '-';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard | <?= htmlspecialchars($app_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-gray-50 pb-20 md:pb-0 md:pl-64 font-sans text-gray-900">

    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="p-4 md:p-8 max-w-5xl mx-auto">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h2 class="text-3xl font-black text-gray-900 leading-tight">Champions League</h2>
                <p class="text-gray-500">Every registration brings you closer to the top.</p>
            </div>
            <div class="bg-white px-5 py-3 rounded-2xl border border-gray-100 shadow-sm flex items-center space-x-3">
                <div class="w-10 h-10 bg-green-100 text-green-600 rounded-full flex items-center justify-center font-black">
                    #<?= $my_rank ?>
                </div>
                <div>
                    <p class="text-[10px] font-black uppercase text-gray-400">Your Current Rank</p>
                    <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($user['full_name']) ?></p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- National Rankings -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-6 border-b border-gray-50 bg-gradient-to-r from-gray-50 to-white flex items-center justify-between">
                        <h3 class="font-bold text-gray-800 flex items-center">
                           <i class="fas fa-globe-africa mr-2 text-blue-500"></i> National Top 10
                        </h3>
                        <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest">All Time</span>
                    </div>
                    <div class="divide-y divide-gray-50">
                        <?php if (empty($national_top)): ?>
                            <div class="p-12 text-center text-gray-400 italic">No registrations logged yet. Be the first!</div>
                        <?php else: ?>
                            <?php foreach ($national_top as $index => $row): ?>
                                <div class="p-4 flex items-center justify-between hover:bg-gray-50 transition group">
                                    <div class="flex items-center space-x-4">
                                        <div class="w-8 h-8 flex items-center justify-center rounded-lg font-black text-sm 
                                            <?= $index === 0 ? 'bg-yellow-400 text-white shadow-lg' : ($index === 1 ? 'bg-slate-300 text-white' : ($index === 2 ? 'bg-orange-400 text-white' : 'bg-gray-100 text-gray-400')) ?>">
                                            <?= $index + 1 ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-900 flex items-center">
                                                <?= htmlspecialchars($row['full_name']) ?>
                                                <?php if ($index === 0): ?> <i class="fas fa-crown text-yellow-500 ml-2 text-xs"></i> <?php endif; ?>
                                            </p>
                                            <p class="text-[10px] text-gray-500 font-bold uppercase tracking-wider"><?= htmlspecialchars($row['state_name']) ?> • <span class="font-mono"><?= $row['referral_code'] ?></span></p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-xl font-black text-green-600"><?= number_format($row['total_regs']) ?></p>
                                        <p class="text-[9px] font-black text-gray-300 uppercase">Registrations</p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- State Rankings -->
            <div class="space-y-6">
                <div class="bg-gray-900 rounded-3xl p-8 text-white shadow-2xl relative overflow-hidden">
                    <div class="absolute -right-4 -bottom-4 opacity-10 text-8xl rotate-12">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <h3 class="text-xl font-black mb-2">Power Up!</h3>
                    <p class="text-gray-400 text-sm mb-6 leading-relaxed">Top performers every month are eligible for special bonuses and physical rewards.</p>
                    <a href="rewards.php" class="inline-flex items-center font-bold text-green-400 text-sm hover:text-green-300 transition">
                        View Incentives <i class="fas fa-arrow-right ml-2 text-xs"></i>
                    </a>
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-6 border-b border-gray-50 flex items-center justify-between">
                        <h3 class="font-bold text-gray-800 flex items-center">
                           <i class="fas fa-map-marker-alt mr-2 text-red-500"></i> Your State
                        </h3>
                    </div>
                    <?php if (empty($state_top)): ?>
                        <div class="p-8 text-center text-gray-400 text-xs italic">No data for your region yet.</div>
                    <?php else: ?>
                        <div class="p-2">
                            <?php foreach ($state_top as $index => $row): ?>
                                <div class="p-3 flex items-center justify-between rounded-2xl hover:bg-gray-50 transition">
                                    <div class="flex items-center space-x-3">
                                        <span class="text-xs font-black text-gray-300"><?= $index + 1 ?></span>
                                        <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center text-[10px] font-bold">
                                            <?= strtoupper(substr($row['full_name'], 0, 2)) ?>
                                        </div>
                                        <p class="text-xs font-bold text-gray-700 truncate max-w-[80px]"><?= htmlspecialchars($row['full_name']) ?></p>
                                    </div>
                                    <p class="text-sm font-black text-gray-900"><?= $row['total_regs'] ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <div class="mt-8 bg-blue-50 rounded-2xl p-6 border border-blue-100 flex items-start space-x-4">
            <div class="w-10 h-10 bg-blue-600 text-white rounded-xl flex items-center justify-center flex-shrink-0">
                <i class="fas fa-gift"></i>
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-900">Weekly Lottery Draws</h4>
                <p class="text-xs text-blue-700 leading-relaxed mt-1">
                    Every verified registration enters the resident into our weekly random draw. Check the "Rewards" section to see if anyone you registered has won a prize!
                </p>
            </div>
        </div>

    </main>

    <?php include __DIR__ . '/../includes/mobile_nav.php'; ?>

</body>
</html>
