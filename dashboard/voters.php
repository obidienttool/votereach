<?php
/**
 * VoteReach NG
 * File: dashboard/voters.php
 * Purpose: Admin interface to browse, filter, and verify voter records
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/settings_helper.php';

// Require admin role
requireRole(['admin', 'superadmin']);

$app_name = getSetting('app_name', 'VoteReach NG');
$primary_color = getSetting('primary_color', '#16a34a');

$message = getFlash();

// Handle Status Updates
if (isset($_POST['update_status'])) {
    try {
        $vid = (int)$_POST['voter_id'];
        $new_status = sanitizeInput($_POST['status']);
        $stmt = $pdo->prepare("UPDATE voters SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $vid]);
        
        logActivity('voter_status_updated', "Voter $vid set to $new_status");
        setFlash('success', "Voter status updated to " . ucfirst($new_status));
        header('Location: voters.php?' . $_SERVER['QUERY_STRING']);
        exit;
    } catch (Exception $e) {
        setFlash('error', $e->getMessage());
    }
}

// Filtering
$search = sanitizeInput($_GET['search'] ?? '');
$status_filter = sanitizeInput($_GET['status'] ?? '');
$page = (int)($_GET['page'] ?? 1);
$limit = 20;
$offset = ($page - 1) * $limit;

$params = [];
$where_clauses = ["1=1"];

if ($search) {
    $where_clauses[] = "(full_name LIKE ? OR phone_call LIKE ? OR referral_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status_filter) {
    $where_clauses[] = "status = ?";
    $params[] = $status_filter;
}

$where_sql = implode(" AND ", $where_clauses);

// Count for pagination
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM voters WHERE $where_sql");
$count_stmt->execute($params);
$total_records = $count_stmt->fetchColumn();
$pagination = getPagination($total_records, $limit, $page);

// Fetch Voters
$sql = "SELECT v.*, s.name as state_name, u.full_name as canvasser_name 
        FROM voters v 
        LEFT JOIN states s ON v.state_id = s.id 
        LEFT JOIN users u ON v.canvasser_id = u.id 
        WHERE $where_sql 
        ORDER BY v.created_at DESC 
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$voters = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voter Records | <?= htmlspecialchars($app_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-gray-50 pb-20 md:pb-0 md:pl-64 font-sans text-gray-900">

    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="p-4 md:p-8">
        
        <?php if ($message): ?>
            <div class="<?= $message['type'] === 'success' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' ?> p-4 rounded-xl mb-6 flex justify-between items-center shadow-sm">
                <span><?= htmlspecialchars($message['message']) ?></span>
                <button onclick="this.parentElement.remove()" class="opacity-50"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <div class="mb-8">
            <h2 class="text-2xl font-extrabold text-gray-900">Voter Records</h2>
            <p class="text-gray-500 text-sm">Verify submissions and manage the voter database.</p>
        </div>

        <!-- Filters -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 mb-8">
            <form action="voters.php" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-2 relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search name, phone, or ref code..." 
                           class="w-full pl-10 border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                </div>
                <div>
                    <select name="status" class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                        <option value="">All Statuses</option>
                        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="verified" <?= $status_filter === 'verified' ? 'selected' : '' ?>>Verified</option>
                        <option value="duplicate" <?= $status_filter === 'duplicate' ? 'selected' : '' ?>>Duplicate</option>
                        <option value="flagged" <?= $status_filter === 'flagged' ? 'selected' : '' ?>>Flagged</option>
                    </select>
                </div>
                <button type="submit" class="bg-gray-900 text-white font-bold p-3 rounded-xl hover:bg-black transition">Apply Filters</button>
            </form>
        </div>

        <!-- Voters Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-black tracking-widest">
                        <tr>
                            <th class="px-6 py-4">Voter Details</th>
                            <th class="px-6 py-4">Location</th>
                            <th class="px-6 py-4">Contacts</th>
                            <th class="px-6 py-4">Canvasser</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if (empty($voters)): ?>
                        <tr><td colspan="6" class="p-10 text-center text-gray-400 italic">No records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($voters as $v): ?>
                            <tr class="hover:bg-gray-50 transition border-l-4 <?= $v['status'] === 'duplicate' ? 'border-orange-500' : 'border-transparent' ?>">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-gray-900"><?= htmlspecialchars($v['full_name']) ?></p>
                                    <p class="text-[10px] text-gray-400 font-bold uppercase"><?= date('d M Y', strtotime($v['date_of_birth'])) ?> (Age <?= calculateAge($v['date_of_birth']) ?>)</p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-bold text-xs"><?= htmlspecialchars($v['state_name']) ?></p>
                                    <p class="text-[10px] text-gray-400 uppercase"><?= htmlspecialchars($v['lga']) ?></p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-xs"><?= htmlspecialchars($v['phone_call']) ?></p>
                                    <p class="text-[10px] text-gray-400"><?= htmlspecialchars($v['email'] ?: 'No email') ?></p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-xs font-bold"><?= htmlspecialchars($v['canvasser_name'] ?? 'Direct') ?></p>
                                    <p class="text-[10px] text-green-600 font-bold uppercase"><?= $v['referral_code'] ?></p>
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
                                    <span class="px-2 py-1 rounded-full text-[10px] uppercase font-black <?= $color ?>">
                                        <?= $v['status'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="relative inline-block group text-left">
                                        <button class="text-gray-400 hover:text-gray-900 p-2"><i class="fas fa-ellipsis-v"></i></button>
                                        <div class="hidden group-hover:block absolute right-0 w-32 bg-white rounded-xl shadow-xl border border-gray-100 z-10 py-2">
                                            <form action="voters.php?<?= $_SERVER['QUERY_STRING'] ?>" method="POST">
                                                <input type="hidden" name="voter_id" value="<?= $v['id'] ?>">
                                                <input type="hidden" name="update_status" value="1">
                                                <button type="submit" name="status" value="verified" class="w-full text-left px-4 py-2 text-xs font-bold text-green-600 hover:bg-green-50">VERIFY</button>
                                                <button type="submit" name="status" value="flagged" class="w-full text-left px-4 py-2 text-xs font-bold text-red-600 hover:bg-red-50">FLAG</button>
                                                <button type="submit" name="status" value="pending" class="w-full text-left px-4 py-2 text-xs font-bold text-yellow-600 hover:bg-yellow-50">PENDING</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($pagination['last_page'] > 1): ?>
            <div class="p-6 bg-gray-50 flex justify-between items-center text-xs">
                <span class="text-gray-500 font-bold uppercase tracking-widest">Showing Page <?= $page ?> of <?= $pagination['last_page'] ?></span>
                <div class="flex space-x-1">
                    <?php if ($page > 1): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="p-2 border bg-white rounded-lg hover:bg-gray-100"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    <?php if ($page < $pagination['last_page']): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="p-2 border bg-white rounded-lg hover:bg-gray-100"><i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Mobile Nav (Same as admin.php) -->
    <nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-100 flex md:hidden z-50">
        <a href="admin.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-chart-pie text-xl mb-1"></i> OVERVIEW
        </a>
        <a href="canvassers.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-users text-xl mb-1"></i> CANVASSERS
        </a>
        <a href="voters.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-green-600">
            <i class="fas fa-id-card text-xl mb-1"></i> VOTERS
        </a>
        <a href="settings.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-cog text-xl mb-1"></i> SETTINGS
        </a>
    </nav>
    <?php include __DIR__ . '/../includes/mobile_nav.php'; ?>
</body>
</html>
