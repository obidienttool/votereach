<?php
/**
 * VoteReach NG
 * File: includes/settings_helper.php
 * Purpose: Global settings CRUD and caching
 * Last Updated: 2026-03-09
 */

/**
 * Get a setting value by key
 * Uses static local cache to avoid multiple DB hits for the same key in one request
 */
function getSetting(string $key, $default = null): mixed {
    global $pdo;
    static $cache = [];

    if (isset($cache[$key])) {
        return $cache[$key];
    }

    try {
        $stmt = $pdo->prepare("SELECT value FROM settings WHERE key_name = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        
        $value = $result ? $result['value'] : $default;
        $cache[$key] = $value;
        return $value;
    } catch (PDOException $e) {
        error_log("Failed to fetch setting $key: " . $e->getMessage());
        return $default;
    }
}

/**
 * Update or create a setting
 */
function setSetting(string $key, mixed $value, ?string $category = null, ?string $description = null): bool {
    global $pdo;
    try {
        $user_id = $_SESSION['user_id'] ?? null;
        
        // Check if exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM settings WHERE key_name = ?");
        $stmt->execute([$key]);
        $exists = (int)$stmt->fetchColumn() > 0;

        if ($exists) {
            $stmt = $pdo->prepare("UPDATE settings SET value = ?, updated_by = ?, updated_at = CURRENT_TIMESTAMP WHERE key_name = ?");
            $stmt->execute([$value, $user_id, $key]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO settings (key_name, value, category, description, updated_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$key, $value, $category ?? 'general', $description ?? '', $user_id]);
        }
        
        return true;
    } catch (PDOException $e) {
        error_log("Failed to set setting $key: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all settings within a category
 */
function getSettingsByCategory(string $category): array {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT key_name, value FROM settings WHERE category = ?");
        $stmt->execute([$category]);
        $rows = $stmt->fetchAll();
        
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['key_name']] = $row['value'];
        }
        return $settings;
    } catch (PDOException $e) {
        error_log("Failed to fetch settings for category $category: " . $e->getMessage());
        return [];
    }
}

/**
 * Seed initial settings (used by setup.php)
 */
function seedDefaultSettings(array $settings): void {
    foreach ($settings as $s) {
        setSetting($s[0], $s[1], $s[2], $s[3]);
    }
}
