<?php
/**
 * VoteReach NG
 * File: login.php
 * Purpose: Login form and authentication handler
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/settings_helper.php';

// If already logged in, redirect
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: /votereach/dashboard/admin.php');
    } else {
        header('Location: /votereach/dashboard/index.php');
    }
    exit;
}

$error = '';
$csrf_token = generateCSRF();
$app_name = getSetting('app_name', 'VoteReach NG');
$primary_color = getSetting('primary_color', '#16a34a');

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
            throw new Exception("Invalid security token.");
        }

        if (!checkRateLimit('login_failed', 5, 300)) {
            throw new Exception("Too many failed login attempts. Please try again in 5 minutes.");
        }

        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';

        if (!$email || empty($password)) {
            throw new Exception("Please enter your email and password.");
        }

        // Fetch user
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new Exception("Invalid email or password.");
        }

        // Login success
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_state'] = $user['state_id'];

        // Update last login
        $pdo->prepare("UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?")->execute([$user['id']]);
        
        logActivity('login', 'User logged in successfully', $user['id']);

        // Redirect based on role
        if (isAdmin()) {
            header('Location: /votereach/dashboard/admin.php');
        } else {
            header('Location: /votereach/dashboard/index.php');
        }
        exit;

    } catch (Exception $e) {
        $error = $e->getMessage();
        logActivity('login_failed', 'Attempted login: ' . ($_POST['email'] ?? 'unknown'));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | <?= htmlspecialchars($app_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen flex flex-col items-center justify-center p-4">

    <div class="max-w-md w-full">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-green-600 rounded-2xl shadow-lg shadow-green-200 text-white text-3xl mb-4">
                <i class="fas fa-check-to-slot"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($app_name) ?></h1>
            <p class="text-gray-500">Staff & Canvasser Portal</p>
        </div>

        <div class="bg-white p-8 rounded-2xl shadow-xl">
            <?php if ($error): ?>
                <div class="bg-red-50 text-red-700 p-3 rounded-lg mb-6 text-sm flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="space-y-6">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" name="email" required placeholder="admin@votereach.ng"
                               class="w-full rounded-xl border-gray-300 pl-10 focus:ring-2 focus:ring-green-500 p-3 text-base border">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" name="password" required placeholder="••••••••"
                               class="w-full rounded-xl border-gray-300 pl-10 focus:ring-2 focus:ring-green-500 p-3 text-base border">
                    </div>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="flex items-center cursor-pointer">
                        <input type="checkbox" class="rounded text-green-600 focus:ring-green-500 h-4 w-4">
                        <span class="ml-2 text-gray-500">Remember me</span>
                    </label>
                    <a href="#" class="font-semibold text-green-600 hover:text-green-700">Forgot password?</a>
                </div>

                <button type="submit" 
                        class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-xl min-h-[44px] shadow-lg shadow-green-100 transition duration-200">
                    Sign In
                </button>
            </form>
        </div>

        <div class="mt-8 text-center text-sm text-gray-500">
            <p>New canvasser? Contact your state admin for an account.</p>
            <div class="mt-6">
                <a href="index.php" class="text-gray-400 hover:text-green-600 transition">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Voter Registration
                </a>
            </div>
        </div>
    </div>

</body>
</html>
