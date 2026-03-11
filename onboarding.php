<?php
/**
 * VoteReach NG
 * File: onboarding.php
 * Purpose: Simple page for canvassers to start a field session
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/settings_helper.php';

$app_name = getSetting('app_name', 'VoteReach NG');
$primary_color = getSetting('primary_color', '#16a34a');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(sanitizeInput($_POST['ref_code'] ?? ''));
    
    if (strlen($code) !== 6) {
        $error = "Referral code must be exactly 6 characters.";
    } else {
        $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE referral_code = ? AND role = 'canvasser' AND is_active = 1");
        $stmt->execute([$code]);
        $canvasser = $stmt->fetch();
        
        if ($canvasser) {
            $_SESSION['onboarding_ref'] = $code;
            $_SESSION['onboarding_canv_id'] = $canvasser['id'];
            $_SESSION['onboarding_canv_name'] = $canvasser['full_name'];
            
            logActivity('onboarding_started', "Canvasser $code started session", $canvasser['id']);
            header('Location: index.php');
            exit;
        } else {
            $error = "Invalid or inactive referral code.";
        }
    }
}

// Clear session if requested
if (isset($_GET['clear'])) {
    unset($_SESSION['onboarding_ref'], $_SESSION['onboarding_canv_id'], $_SESSION['onboarding_canv_name']);
    header('Location: onboarding.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Canvasser Onboarding | <?= htmlspecialchars($app_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; }
        .glass { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); }
    </style>
</head>
<body class="bg-[#f0f9f4] min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full glass p-8 rounded-[2rem] shadow-2xl border border-white">
        <div class="text-center mb-8">
            <div class="w-20 h-20 bg-green-600 text-white rounded-3xl mx-auto flex items-center justify-center text-3xl shadow-lg shadow-green-200 mb-6">
                <i class="fas fa-person-walking-luggage"></i>
            </div>
            <h1 class="text-3xl font-extrabold text-gray-900 tracking-tight">Onboarding</h1>
            <p class="text-gray-500 mt-2 font-medium">Enter your code to start registering voters.</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 text-red-600 p-4 rounded-2xl mb-6 text-sm font-bold flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['onboarding_ref'])): ?>
            <div class="bg-green-50 border-2 border-green-100 p-6 rounded-2xl text-center mb-8">
                <p class="text-xs font-black text-green-600 uppercase tracking-widest mb-1">Active Session</p>
                <p class="text-xl font-bold text-gray-900"><?= htmlspecialchars($_SESSION['onboarding_canv_name']) ?></p>
                <p class="text-sm font-mono text-green-700 font-bold mt-1"><?= $_SESSION['onboarding_ref'] ?></p>
                <div class="mt-6 flex flex-col gap-3">
                    <a href="index.php" class="bg-green-600 text-white py-4 rounded-xl font-bold shadow-lg shadow-green-100 hover:bg-green-700 transition">Go to Registration</a>
                    <a href="?clear=1" class="text-gray-400 text-sm font-bold hover:text-red-500">End Session / Change Code</a>
                </div>
            </div>
        <?php else: ?>
            <form action="onboarding.php" method="POST" class="space-y-6">
                <div>
                    <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-2 ml-1">Your 6-Digit Code</label>
                    <input type="text" name="ref_code" maxlength="6" required placeholder="LAGXYZ"
                           style="text-transform: uppercase;"
                           class="w-full bg-gray-50 border-2 border-gray-100 rounded-2xl p-5 text-3xl font-black text-center tracking-[0.5rem] focus:border-green-500 focus:bg-white transition outline-none">
                </div>
                <button type="submit" class="w-full bg-gray-900 text-white py-5 rounded-2xl font-bold text-lg shadow-xl hover:bg-black transition flex items-center justify-center">
                    Start Session <i class="fas fa-arrow-right ml-2 text-sm opacity-50"></i>
                </button>
            </form>
        <?php endif; ?>

        <div class="mt-12 text-center">
            <a href="index.php" class="text-gray-400 text-sm font-bold hover:text-green-600 transition">
                <i class="fas fa-chevron-left mr-1"></i> Back to Home
            </a>
        </div>
    </div>
</body>
</html>
