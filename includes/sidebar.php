<?php
/**
 * VoteReach NG
 * File: includes/sidebar.php
 * Purpose: Centralized navigation sidebar for desktop
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/settings_helper.php';

$app_name = getSetting('app_name', 'VoteReach NG');
$current_page = basename($_SERVER['PHP_SELF']);

function is_active($page, $current) {
    return $page === $current ? 'bg-green-600 text-white shadow-lg shadow-green-100' : 'text-gray-600 hover:bg-gray-50';
}
?>
<!-- Desktop Sidebar -->
<aside class="hidden md:flex flex-col w-64 bg-white h-screen fixed left-0 top-0 border-r border-gray-200 z-50">
    <div class="p-6">
        <h1 class="text-xl font-bold text-green-700 flex items-center">
            <i class="fas fa-check-to-slot mr-2"></i> <?= htmlspecialchars($app_name) ?>
        </h1>
    </div>
    <nav class="flex-1 px-4 space-y-1 overflow-y-auto">
        <!-- Canvasser Tools -->
        <p class="px-3 text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 mt-4">Personal tools</p>
        <a href="index.php" class="flex items-center space-x-3 p-3 rounded-lg transition <?= is_active('index.php', $current_page) ?>">
            <i class="fas fa-chart-line w-5"></i> <span>Dashboard</span>
        </a>
        <a href="leaderboard.php" class="flex items-center space-x-3 p-3 rounded-lg transition <?= is_active('leaderboard.php', $current_page) ?>">
            <i class="fas fa-trophy w-5"></i> <span>Leaderboard</span>
        </a>
        <a href="ai.php" class="flex items-center space-x-3 p-3 rounded-lg transition <?= is_active('ai.php', $current_page) ?>">
            <i class="fas fa-robot w-5"></i> <span>AI Coach</span>
        </a>
        <a href="rewards.php" class="flex items-center space-x-3 p-3 rounded-lg transition <?= is_active('rewards.php', $current_page) ?>">
            <i class="fas fa-award w-5"></i> <span>Rewards</span>
        </a>

        <?php if (isAdmin()): ?>
        <!-- Admin Tools -->
        <p class="px-3 text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 mt-6">Administration</p>
        <a href="admin.php" class="flex items-center space-x-3 p-3 rounded-lg transition <?= is_active('admin.php', $current_page) ?>">
            <i class="fas fa-crown w-5"></i> <span>Admin Overview</span>
        </a>
        <a href="canvassers.php" class="flex items-center space-x-3 p-3 rounded-lg transition <?= is_active('canvassers.php', $current_page) ?>">
            <i class="fas fa-users w-5"></i> <span>Team Management</span>
        </a>
        <a href="incentives.php" class="flex items-center space-x-3 p-3 rounded-lg transition <?= is_active('incentives.php', $current_page) ?>">
            <i class="fas fa-gift w-5"></i> <span>Incentives</span>
        </a>
        <a href="voters.php" class="flex items-center space-x-3 p-3 rounded-lg transition <?= is_active('voters.php', $current_page) ?>">
            <i class="fas fa-id-card w-5"></i> <span>Voter Records</span>
        </a>
        <a href="settings.php" class="flex items-center space-x-3 p-3 rounded-lg transition <?= is_active('settings.php', $current_page) ?>">
            <i class="fas fa-cog w-5"></i> <span>System Settings</span>
        </a>
        <?php endif; ?>
    </nav>
    <div class="p-4 border-t border-gray-100">
        <div class="flex items-center space-x-3 mb-4">
            <div class="w-10 h-10 bg-green-100 text-green-600 rounded-full flex items-center justify-center font-bold">
                <?= substr($_SESSION['user_name'] ?? 'U', 0, 1) ?>
            </div>
            <div class="overflow-hidden">
                <p class="text-sm font-bold truncate"><?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?></p>
                <p class="text-[10px] text-gray-400 font-bold uppercase"><?= strtoupper($_SESSION['user_role'] ?? 'Guest') ?></p>
            </div>
        </div>
        <a href="../logout.php" class="flex items-center space-x-3 p-2 text-red-600 hover:bg-red-50 rounded-lg transition text-sm font-bold">
            <i class="fas fa-sign-out-alt w-5"></i> <span>Logout</span>
        </a>
    </div>
</aside>
