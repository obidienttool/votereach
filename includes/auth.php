<?php
/**
 * VoteReach NG
 * File: includes/auth.php
 * Purpose: Authentication and authorization helpers
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/security.php';

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * Require login to access a page
 */
function requireAuth(): void {
    if (!isLoggedIn()) {
        header('Location: /votereach/login.php');
        exit;
    }
}

/**
 * Check if user has a specific role
 */
function hasRole(string|array $role): bool {
    if (!isLoggedIn()) return false;
    $userRole = $_SESSION['user_role'] ?? '';
    
    if (is_array($role)) {
        return in_array($userRole, $role);
    }
    
    return $userRole === $role;
}

/**
 * Require a specific role to access a page
 */
function requireRole(string|array $role): void {
    requireAuth();
    if (!hasRole($role)) {
        // Redirect to their respective dashboard if they don't have access
        if ($_SESSION['user_role'] === 'canvasser') {
            header('Location: /votereach/dashboard/index.php');
        } else {
            header('Location: /votereach/login.php');
        }
        exit;
    }
}

/**
 * Check if user is admin or superadmin
 */
function isAdmin(): bool {
    return hasRole(['admin', 'superadmin']);
}

/**
 * Get current logged in user details
 */
function getCurrentUser(): ?array {
    global $pdo;
    if (!isLoggedIn()) return null;
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function generateReferralCode(?int $state_id = null): string {
    $prefix = '';
    if ($state_id) {
        $states = require __DIR__ . '/../data/states.php';
        $prefix = ($states[$state_id]['code'] ?? 'GEN');
    }
    
    $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < 3; $i++) {
        $code .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $prefix . $code;
}
