<?php
/**
 * VoteReach NG
 * File: thanks.php
 * Purpose: Registration success / thank you page
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/settings_helper.php';

$voter_name = $_SESSION['voter_name'] ?? 'Voter';
$reg_inec = $_SESSION['reg_inec'] ?? 0;
$reg_adc = $_SESSION['reg_adc'] ?? 0;

$app_name = getSetting('app_name', 'VoteReach NG');
$primary_color = getSetting('primary_color', '#16a34a');

// Clear session variables for registration
unset($_SESSION['voter_name'], $_SESSION['reg_inec'], $_SESSION['reg_adc']);

// Links
$inec_url = 'https://preregistration.inec.gov.ng';
$adc_url = 'https://adcregistration.ng';
$share_text = "I just registered for my Permanent Voters Card (PVC) and joined the movement on " . $app_name . ". Join me here: " . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]/votereach/";
$whatsapp_url = "https://wa.me/?text=" . urlencode($share_text);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thank You | <?= htmlspecialchars($app_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen font-sans">

    <main class="max-w-md mx-auto px-4 py-12 flex flex-col items-center">
        
        <div class="w-20 h-20 bg-green-100 text-green-600 rounded-full flex items-center justify-center text-3xl mb-6 animate-bounce">
            <i class="fas fa-check"></i>
        </div>

        <h1 class="text-3xl font-extrabold text-gray-900 text-center">Registration Received!</h1>
        <p class="mt-4 text-center text-gray-600 px-6">
            Thank you, <span class="font-bold text-gray-900"><?= htmlspecialchars($voter_name) ?></span>. 
            Your data has been securely captured for future contact.
        </p>

        <div class="mt-10 w-full space-y-6">
            
            <?php if ($reg_inec): ?>
            <!-- INEC Section -->
            <div class="bg-white p-6 rounded-2xl shadow-md border-t-4 border-green-600">
                <div class="flex items-center mb-3">
                    <img src="https://preregistration.inec.gov.ng/assets/images/inec_logo.png" alt="INEC" class="h-8 mr-3" onerror="this.src='https://via.placeholder.com/40?text=INEC'">
                    <h3 class="font-bold text-gray-800">INEC Pre-Registration</h3>
                </div>
                <p class="text-sm text-gray-600 mb-4">
                    You opted for INEC pre-registration guidance. The next step is to create an account on the official portal.
                </p>
                <a href="<?= $inec_url ?>" target="_blank" class="block w-full text-center bg-green-600 text-white py-3 rounded-xl font-bold hover:bg-green-700 transition">
                    Visit INEC Portal <i class="fas fa-external-link-alt ml-1 text-xs"></i>
                </a>
            </div>
            <?php endif; ?>

            <?php if ($reg_adc): ?>
            <!-- African Democratic Congress (ADC) Section -->
            <div class="bg-gradient-to-br from-green-50 to-white p-6 rounded-2xl border border-green-100 flex items-center space-x-4 mb-8">
                <div class="w-16 h-16 bg-green-600 rounded-2xl flex items-center justify-center text-white text-2xl shadow-lg shadow-green-100 flex-shrink-0">
                    <i class="fas fa-flag"></i>
                </div>
                <div>
                    <h3 class="font-bold text-gray-800">Welcome to African Democratic Congress (ADC)</h3>
                    <p class="text-sm text-gray-500 mb-3">You've taken a bold step towards a better Nigeria.</p>
                    <a href="https://adcregistration.ng" target="_blank" class="text-green-600 font-bold text-sm hover:underline flex items-center">
                        Explore ADC Platform <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Share Section -->
            <div class="bg-green-50 p-6 rounded-2xl border border-green-200">
                <h3 class="font-bold text-green-800 text-center mb-2">Help us reach more people!</h3>
                <p class="text-xs text-green-700 text-center mb-4">Sharing is caring. Encourage your friends and family to register too.</p>
                <a href="<?= $whatsapp_url ?>" target="_blank" class="flex items-center justify-center space-x-2 w-full bg-[#25D366] text-white py-3 rounded-xl font-bold hover:opacity-90 transition shadow-lg shadow-green-200">
                    <i class="fab fa-whatsapp text-xl"></i>
                    <span>Share on WhatsApp</span>
                </a>
            </div>

            <div class="text-center pt-6">
                <a href="index.php" class="text-sm font-medium text-gray-400 hover:text-green-600">
                    <i class="fas fa-arrow-left mr-1"></i> Register another person
                </a>
            </div>
        </div>

        <footer class="mt-16 text-center text-gray-400 text-xs">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($app_name) ?></p>
        </footer>
    </main>

</body>
</html>
