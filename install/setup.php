<?php
/**
 * VoteReach NG
 * File: install/setup.php
 * Purpose: One-time database setup wizard and seeder
 * Last Updated: 2026-03-09
 */

// Basic configuration - Update these if necessary
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'votereach';

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html><html><head><title>VoteReach NG Setup</title>";
echo "<script src='https://cdn.tailwindcss.com'></script></head><body class='bg-gray-100 p-8'>";
echo "<div class='max-w-2xl mx-auto bg-white p-6 rounded-lg shadow-md'>";
echo "<h1 class='text-2xl font-bold text-green-600 mb-6'>VoteReach NG — Database Setup</h1>";

try {
    // 1. Connect to MySQL (without DB selected)
    $dsn = "mysql:host=$db_host;charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    echo "<p class='mb-2 text-green-600'>✅ Connected to MySQL server.</p>";

    // 2. Create Database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$db_name` ");
    echo "<p class='mb-2 text-green-600'>✅ Database `$db_name` ensured.</p>";

    // 3. Import schema.sql
    $schema_path = __DIR__ . '/schema.sql';
    if (!file_exists($schema_path)) {
        throw new Exception("Schema file not found at $schema_path");
    }
    $sql = file_get_contents($schema_path);
    $pdo->exec($sql);
    echo "<p class='mb-2 text-green-600'>✅ Database schema imported.</p>";

    // 4. Seed States
    $states = [
        ['id' => 1, 'name' => 'Abia', 'code' => 'AB'],
        ['id' => 2, 'name' => 'Adamawa', 'code' => 'AD'],
        ['id' => 3, 'name' => 'Akwa Ibom', 'code' => 'AK'],
        ['id' => 4, 'name' => 'Anambra', 'code' => 'AN'],
        ['id' => 5, 'name' => 'Bauchi', 'code' => 'BA'],
        ['id' => 6, 'name' => 'Bayelsa', 'code' => 'BY'],
        ['id' => 7, 'name' => 'Benue', 'code' => 'BE'],
        ['id' => 8, 'name' => 'Borno', 'code' => 'BO'],
        ['id' => 9, 'name' => 'Cross River', 'code' => 'CR'],
        ['id' => 10, 'name' => 'Delta', 'code' => 'DE'],
        ['id' => 11, 'name' => 'Ebonyi', 'code' => 'EB'],
        ['id' => 12, 'name' => 'Edo', 'code' => 'ED'],
        ['id' => 13, 'name' => 'Ekiti', 'code' => 'EK'],
        ['id' => 14, 'name' => 'Enugu', 'code' => 'EN'],
        ['id' => 15, 'name' => 'FCT (Abuja)', 'code' => 'FC'],
        ['id' => 16, 'name' => 'Gombe', 'code' => 'GO'],
        ['id' => 17, 'name' => 'Imo', 'code' => 'IM'],
        ['id' => 18, 'name' => 'Jigawa', 'code' => 'JI'],
        ['id' => 19, 'name' => 'Kaduna', 'code' => 'KA'],
        ['id' => 20, 'name' => 'Kano', 'code' => 'KN'],
        ['id' => 21, 'name' => 'Katsina', 'code' => 'KT'],
        ['id' => 22, 'name' => 'Kebbi', 'code' => 'KE'],
        ['id' => 23, 'name' => 'Kogi', 'code' => 'KO'],
        ['id' => 24, 'name' => 'Kwara', 'code' => 'KW'],
        ['id' => 25, 'name' => 'Lagos', 'code' => 'LA'],
        ['id' => 26, 'name' => 'Nasarawa', 'code' => 'NA'],
        ['id' => 27, 'name' => 'Niger', 'code' => 'NI'],
        ['id' => 28, 'name' => 'Ogun', 'code' => 'OG'],
        ['id' => 29, 'name' => 'Ondo', 'code' => 'ON'],
        ['id' => 30, 'name' => 'Osun', 'code' => 'OS'],
        ['id' => 31, 'name' => 'Oyo', 'code' => 'OY'],
        ['id' => 32, 'name' => 'Plateau', 'code' => 'PL'],
        ['id' => 33, 'name' => 'Rivers', 'code' => 'RI'],
        ['id' => 34, 'name' => 'Sokoto', 'code' => 'SO'],
        ['id' => 35, 'name' => 'Taraba', 'code' => 'TA'],
        ['id' => 36, 'name' => 'Yobe', 'code' => 'YO'],
        ['id' => 37, 'name' => 'Zamfara', 'code' => 'ZA'],
    ];

    $checkState = $pdo->query("SELECT COUNT(*) FROM states")->fetchColumn();
    if ($checkState == 0) {
        $stmt = $pdo->prepare("INSERT INTO states (id, name, code) VALUES (?, ?, ?)");
        foreach ($states as $state) {
            $stmt->execute([$state['id'], $state['name'], $state['code']]);
        }
        echo "<p class='mb-2 text-green-600'>✅ Seeded 37 states.</p>";
    } else {
        echo "<p class='mb-2 text-blue-600'>ℹ️ States table already seeded.</p>";
    }

    // 5. Seed Default Settings
    $defaultSettings = [
        ['app_name', 'VoteReach NG', 'app', 'Application title'],
        ['ai_system_prompt', 'You are the VoteReach AI Coach. Your goal is to help canvassers in Nigeria register voters for their Permanent Voters Card (PVC). You provide tips on persuasion, explain the African Democratic Congress (ADC) agenda for Nigeria, and guide users through the INEC pre-registration portal (preregistration.inec.gov.ng) step by step. You are professional, encouraging, and patriotic.', 'ai', 'System instruction for the AI coach'],
        ['app_tagline', 'Register. Vote. Change Nigeria.', 'app', 'Subtitle on public page'],
        ['primary_color', '#16a34a', 'app', 'Brand color (hex)'],
        ['registration_open', '1', 'registration', 'Toggle registration on/off globally'],
        ['min_age', '18', 'registration', 'Minimum age for registration'],
        ['require_email', '0', 'registration', 'Make email required'],
        ['enable_adc', '1', 'registration', 'Show/hide ADC registration option'],
        ['enable_inec', '1', 'registration', 'Show/hide INEC pre-reg option'],
        ['duplicate_block', '0', 'registration', 'Block duplicate submissions (vs flag)'],
        ['referral_required', '0', 'registration', 'Require canvasser referral code'],
        ['canvasser_self_register', '0', 'canvasser', 'Allow public canvasser sign-up'],
        ['canvasser_daily_target', '10', 'canvasser', 'Daily target for leaderboard color'],
        ['canvasser_monthly_target', '200', 'canvasser', 'Monthly target for rewards'],
        ['reward_threshold', '100', 'canvasser', 'Registrations to qualify for reward'],
        ['ai_enabled', '1', 'ai', 'Enable/disable AI features globally'],
        ['ai_provider', 'openai', 'ai', 'Active provider: openai, grok, huggingface, custom'],
        ['ai_model', 'gpt-4o-mini', 'ai', 'Model name'],
        ['ai_max_tokens', '800', 'ai', 'Max tokens per response'],
        ['ai_temperature', '0.7', 'ai', 'Temperature (0.0 - 1.0)'],
        ['grok_model', 'grok-3', 'ai', 'Grok model'],
        ['huggingface_endpoint', 'https://api-inference.huggingface.co/models/', 'ai', 'HF base URL'],
    ];

    $checkSettings = $pdo->query("SELECT COUNT(*) FROM settings")->fetchColumn();
    if ($checkSettings == 0) {
        $stmt = $pdo->prepare("INSERT INTO settings (key_name, value, category, description) VALUES (?, ?, ?, ?)");
        foreach ($defaultSettings as $setting) {
            $stmt->execute($setting);
        }
        echo "<p class='mb-2 text-green-600'>✅ Seeded default settings.</p>";
    } else {
        echo "<p class='mb-2 text-blue-600'>ℹ️ Settings table already seeded.</p>";
    }

    // 6. Create Initial Superadmin
    $admin_email = 'admin@votereach.ng';
    $checkAdmin = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $checkAdmin->execute([$admin_email]);
    if ($checkAdmin->fetchColumn() == 0) {
        $pass = 'Votereach2026!'; // Change this immediately!
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, referral_code) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute(['Super Admin', $admin_email, '08000000000', $hash, 'superadmin', 'VR-ADMIN']);
        echo "<div class='bg-yellow-50 border-l-4 border-yellow-400 p-4 mt-6'>";
        echo "<p class='text-yellow-700 font-bold'>⚠️ Superadmin Created!</p>";
        echo "<p class='text-yellow-700'>Email: <strong>$admin_email</strong></p>";
        echo "<p class='text-yellow-700'>Password: <strong>$pass</strong></p>";
        echo "<p class='text-yellow-700 mt-2'>Please change this password as soon as you log in.</p>";
        echo "</div>";
    } else {
        echo "<p class='mb-2 text-blue-600'>ℹ️ Superadmin already exists.</p>";
    }

    echo "<div class='mt-8 text-center'>";
    echo "<p class='text-lg font-bold text-green-600'>🎉 Setup Complete!</p>";
    echo "<p class='text-gray-600'>You can now delete the <code>install/</code> folder for security.</p>";
    echo "<a href='../login.php' class='inline-block mt-4 bg-green-600 text-white px-6 py-2 rounded-lg font-semibold'>Proceed to Login</a>";
    echo "</div>";

} catch (Exception $e) {
    echo "<div class='bg-red-50 border-l-4 border-red-400 p-4 mt-6'>";
    echo "<p class='text-red-700 font-bold'>❌ Setup Failed!</p>";
    echo "<p class='text-red-700'>" . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "</div></body></html>";
