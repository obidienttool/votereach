<?php
/**
 * VoteReach NG
 * File: dashboard/incentives.php
 * Purpose: Admin console for lottery draws and special rewards
 * Last Updated: 2026-03-10
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/settings_helper.php';

// Require Admin
requireRole(['admin', 'superadmin']);

$app_name = getSetting('app_name', 'VoteReach NG');
$states = require __DIR__ . '/../data/states.php';

// Fetch Recent Draws
$stmt = $pdo->query("SELECT d.*, u.full_name as creator_name 
    FROM lottery_draws d 
    LEFT JOIN users u ON d.created_by = u.id 
    ORDER BY d.draw_date DESC LIMIT 10");
$draws = $stmt->fetchAll();

// Fetch Winners (Detailed)
$stmt = $pdo->query("SELECT w.*, v.full_name as voter_name, v.phone_call, d.draw_name 
    FROM lottery_winners w 
    JOIN voters v ON w.voter_id = v.id 
    JOIN lottery_draws d ON w.draw_id = d.id 
    ORDER BY w.created_at DESC LIMIT 20");
$winners = $stmt->fetchAll();

// Fetch Top Performance (This Month)
$stmt = $pdo->query("SELECT u.id, u.full_name, COUNT(v.id) as regs 
    FROM users u 
    JOIN voters v ON u.id = v.canvasser_id 
    WHERE u.role = 'canvasser' AND MONTH(v.created_at) = MONTH(CURRENT_DATE())
    GROUP BY u.id 
    ORDER BY regs DESC LIMIT 5");
$performers = $stmt->fetchAll();

// Handle Mark as Paid
if (isset($_POST['mark_paid'])) {
    $wid = (int)$_POST['winner_id'];
    $stmt = $pdo->prepare("UPDATE lottery_winners SET paid_status = 'paid' WHERE id = ?");
    $stmt->execute([$wid]);
    header('Location: incentives.php?success=Winner marked as paid.');
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incentives & Lottery | <?= htmlspecialchars($app_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-gray-50 pb-20 md:pb-0 md:pl-64 font-sans text-gray-900">

    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="p-4 md:p-8 max-w-6xl mx-auto">
        
        <header class="mb-8">
            <h2 class="text-2xl font-black text-gray-900 leading-tight">Incentives & Lottery Engine</h2>
            <p class="text-gray-500 text-sm">Reward canvassers for performance and residents for participation.</p>
        </header>

        <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-50 text-green-700 p-4 rounded-xl mb-6 font-bold flex items-center shadow-sm">
                <i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($_GET['success']) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="bg-red-50 text-red-700 p-4 rounded-xl mb-6 font-bold flex items-center shadow-sm">
                <i class="fas fa-exclamation-triangle mr-2"></i> <?= htmlspecialchars($_GET['error']) ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Left: Lottery Draw Form -->
            <div class="lg:col-span-1 space-y-6">
                <form action="../ajax/run_lottery.php" method="POST" class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                    <h3 class="font-bold text-gray-800 mb-6 flex items-center uppercase tracking-widest text-xs">
                        <i class="fas fa-random mr-2 text-green-600"></i> New Lottery Draw
                    </h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-1 ml-1">Draw Name</label>
                            <input type="text" name="draw_name" required placeholder="E.g. Weekly Voter Surprise"
                                   class="w-full bg-gray-50 border border-gray-100 rounded-xl p-3 text-sm focus:ring-2 focus:ring-green-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-1 ml-1">Prize Description</label>
                            <input type="text" name="prize_description" required placeholder="E.g. ₦5000 Airtime Voucher"
                                   class="w-full bg-gray-50 border border-gray-100 rounded-xl p-3 text-sm focus:ring-2 focus:ring-green-500 outline-none">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-black text-gray-400 uppercase mb-1 ml-1">Prize (₦)</label>
                                <input type="number" name="prize_amount" value="1000"
                                       class="w-full bg-gray-50 border border-gray-100 rounded-xl p-3 text-sm focus:ring-2 focus:ring-green-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-[10px] font-black text-gray-400 uppercase mb-1 ml-1">Winners</label>
                                <input type="number" name="winners_count" value="1"
                                       class="w-full bg-gray-50 border border-gray-100 rounded-xl p-3 text-sm focus:ring-2 focus:ring-green-500 outline-none">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-gray-400 uppercase mb-1 ml-1">Filter by State</label>
                            <select name="state_id" class="w-full bg-gray-50 border border-gray-100 rounded-xl p-3 text-sm focus:ring-2 focus:ring-green-500 outline-none">
                                <option value="0">All States</option>
                                <?php foreach ($states as $id => $s): ?>
                                    <option value="<?= $id ?>"><?= htmlspecialchars($s['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="w-full mt-8 bg-gray-900 text-white py-4 rounded-xl font-bold shadow-xl hover:bg-black transition active:scale-95 flex items-center justify-center">
                        <i class="fas fa-play mr-2 text-xs"></i> RUN DRAW NOW
                    </button>
                    <p class="text-[9px] text-gray-400 text-center mt-3 leading-relaxed px-4">Only <b>Verified</b> voters are eligible. Selection is 100% random via secure server-side algorithm.</p>
                </form>

                <!-- Performance Bonus (Info) -->
                <div class="bg-gradient-to-br from-blue-600 to-indigo-700 p-8 rounded-3xl text-white shadow-xl">
                    <i class="fas fa-award text-4xl mb-4 opacity-50"></i>
                    <h3 class="text-xl font-bold mb-2">Performance Bonuses</h3>
                    <p class="text-blue-100 text-xs leading-relaxed mb-6">Want to award a manual bonus to a top-performing canvasser? Go to the team management section.</p>
                    <a href="canvassers.php" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg text-xs font-bold transition">Manage Team</a>
                </div>
            </div>

            <!-- Right: Recent Winners & History -->
            <div class="lg:col-span-2 space-y-8">
                
                <!-- Winners List -->
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-6 border-b border-gray-50 flex items-center justify-between">
                        <h3 class="font-bold text-gray-800 uppercase tracking-widest text-xs">Recent Lottery Winners</h3>
                        <a href="#" class="text-[10px] font-bold text-green-600">VIEW ALL</a>
                    </div>
                    <?php if (empty($winners)): ?>
                        <div class="p-12 text-center text-gray-400 italic text-sm">No winners yet. Run your first draw!</div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-gray-50 text-[10px] font-black uppercase text-gray-400">
                                    <tr>
                                        <th class="px-6 py-4">Winner Name</th>
                                        <th class="px-6 py-4">Phone</th>
                                        <th class="px-6 py-4">Draw</th>
                                        <th class="px-6 py-4">Prize</th>
                                        <th class="px-6 py-4">Status</th>
                                        <th class="px-6 py-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50">
                                    <?php foreach ($winners as $w): ?>
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-4 font-bold text-gray-900"><?= htmlspecialchars($w['voter_name']) ?></td>
                                            <td class="px-6 py-4 text-xs font-mono"><?= htmlspecialchars($w['phone_call']) ?></td>
                                            <td class="px-6 py-4">
                                                <p class="text-xs font-bold text-gray-700"><?= htmlspecialchars($w['draw_name']) ?></p>
                                                <p class="text-[9px] text-gray-400"><?= date('d M', strtotime($w['created_at'])) ?></p>
                                            </td>
                                            <td class="px-6 py-4 font-black text-green-600">₦<?= number_format($w['prize_amount']) ?></td>
                                            <td class="px-6 py-4">
                                                <span class="px-2 py-1 rounded-full text-[9px] font-black uppercase <?= $w['paid_status'] === 'paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' ?>">
                                                    <?= $w['paid_status'] ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php if ($w['paid_status'] === 'pending'): ?>
                                                    <form method="POST">
                                                        <input type="hidden" name="winner_id" value="<?= $w['id'] ?>">
                                                        <button type="submit" name="mark_paid" class="text-blue-600 font-bold text-[10px] hover:underline">Mark Paid</button>
                                                    </form>
                                                <?php else: ?>
                                                    <i class="fas fa-check text-green-500"></i>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Performer Comparison -->
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-bold text-gray-800 uppercase tracking-widest text-xs mb-6">Top Performers (This Month)</h3>
                    <div class="space-y-4">
                        <?php foreach ($performers as $index => $p): ?>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <span class="text-xs font-black text-gray-300">#<?= $index + 1 ?></span>
                                    <p class="text-sm font-bold text-gray-800"><?= htmlspecialchars($p['full_name']) ?></p>
                                </div>
                                <div class="flex items-center space-x-3 flex-1 px-8">
                                    <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                                        <?php $max = $performers[0]['regs'] ?: 1; $pct = ($p['regs'] / $max) * 100; ?>
                                        <div class="bg-green-500 h-full rounded-full" style="width: <?= $pct ?>%"></div>
                                    </div>
                                    <span class="text-xs font-black text-green-600 w-8"><?= $p['regs'] ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/mobile_nav.php'; ?>
</body>
</html>
