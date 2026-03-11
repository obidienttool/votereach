<?php
/**
 * VoteReach NG
 * File: includes/functions.php
 * Purpose: General utility functions (validation, sanitization, logging, CSRF)
 * Last Updated: 2026-03-09
 */

/**
 * Validate Nigerian phone number
 * Matches: 07xx, 08xx, 09xx, +234, 234
 */
function validateNigerianPhone(string $phone): bool {
    return preg_match('/^(\+?234|0)(7[0-9]|8[0-9]|9[0-9])[0-9]{8}$/', $phone);
}

/**
 * Calculate age from date of birth
 */
function calculateAge(string $dob): int {
    $birthday = new DateTime($dob);
    $today = new DateTime();
    $diff = $today->diff($birthday);
    return $diff->y;
}

/**
 * Sanitize user input for storage
 */
function sanitizeInput(string $input): string {
    return trim(strip_tags($input));
}

/**
 * Log activity to the database
 */
function logActivity(string $action, ?string $detail = null, ?int $user_id = null): void {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, detail, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $user_id ?? ($_SESSION['user_id'] ?? null),
            $action,
            $detail,
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
        ]);
    } catch (PDOException $e) {
        error_log("Activity logging failed: " . $e->getMessage());
    }
}

/**
 * Generate CSRF token for forms
 */
function generateCSRF(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token from POST request
 */
function verifyCSRF(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Mask an API key for safe UI display
 */
function maskApiKey(string $key): string {
    if (strlen($key) < 8) return '****';
    return '••••••••' . substr($key, -4);
}

/**
 * Simple pagination helper
 */
function getPagination(int $total, int $perPage, int $currentPage): array {
    $pages = ceil($total / $perPage);
    return [
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $currentPage,
        'last_page' => $pages,
        'offset' => ($currentPage - 1) * $perPage
    ];
}

/**
 * Flash messages helper
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}
/**
 * Output Encoding Helper (XSS Protection shorthand)
 */
function e($string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Basic Rate Limiting (IP-based)
 * Returns true if the attempt is allowed, false if blocked.
 */
function checkRateLimit(string $action, int $limit = 5, int $timeframe = 300): bool {
    global $pdo;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    try {
        // Clean up old attempts (optional, but good for table health)
        // $pdo->prepare("DELETE FROM activity_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)")->execute();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM activity_log 
            WHERE ip_address = ? AND action = ? 
            AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)");
        $stmt->execute([$ip, $action, $timeframe]);
        $count = $stmt->fetchColumn();
        
        return $count < $limit;
    } catch (PDOException $e) {
        error_log("Rate limit check failed: " . $e->getMessage());
        return true; // Fail open to avoid locking out users if log is broken
    }
}
