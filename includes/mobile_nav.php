<?php
/**
 * VoteReach NG
 * File: includes/mobile_nav.php
 * Purpose: Centralized bottom navigation for mobile devices
 */
require_once __DIR__ . '/auth.php';
$current_page = basename($_SERVER['PHP_SELF']);

function is_active_mobile($page, $current) {
    return $page === $current ? 'text-green-600' : 'text-gray-400';
}
?>
<!-- Mobile Bottom Nav -->
<nav class="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-gray-100 px-6 py-3 flex justify-between items-center z-50">
    <a href="index.php" class="flex flex-col items-center transition <?= is_active_mobile('index.php', $current_page) ?>">
        <i class="fas fa-chart-line text-xl mb-1"></i>
        <span class="text-[10px] font-bold">Home</span>
    </a>
    <a href="leaderboard.php" class="flex flex-col items-center transition <?= is_active_mobile('leaderboard.php', $current_page) ?>">
        <i class="fas fa-trophy text-xl mb-1"></i>
        <span class="text-[10px] font-bold">Rank</span>
    </a>
    <a href="ai.php" class="flex flex-col items-center transition <?= is_active_mobile('ai.php', $current_page) ?>">
        <i class="fas fa-robot text-xl mb-1"></i>
        <span class="text-[10px] font-bold">Coach</span>
    </a>
    <a href="rewards.php" class="flex flex-col items-center transition <?= is_active_mobile('rewards.php', $current_page) ?>">
        <i class="fas fa-award text-xl mb-1"></i>
        <span class="text-[10px] font-bold">Gifts</span>
    </a>
    <?php if (isAdmin()): ?>
    <a href="admin.php" class="flex flex-col items-center transition <?= is_active_mobile('admin.php', $current_page) ?>">
        <i class="fas fa-crown text-xl mb-1"></i>
        <span class="text-[10px] font-bold">Admin</span>
    </a>
    <?php else: ?>
    <a href="index.php?reg_btn=1" class="flex flex-col items-center text-green-600">
        <i class="fas fa-plus-circle text-xl mb-1"></i>
        <span class="text-[10px] font-bold">Voter</span>
    </a>
    <?php endif; ?>
</nav>
