<?php
/**
 * VoteReach NG
 * File: index.php
 * Purpose: Public landing page and 3-step voter registration wizard
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/settings_helper.php';

// Check if registration is open
if (getSetting('registration_open', '1') !== '1') {
    $closed_msg = getSetting('registration_closed_message', 'Registration is currently closed.');
    die("<!DOCTYPE html><html><head><title>Registration Closed</title><script src='https://cdn.tailwindcss.com'></script></head><body class='bg-gray-100 flex items-center justify-center h-screen'><div class='bg-white p-8 rounded-lg shadow-md text-center'><h1 class='text-2xl font-bold text-red-600 mb-4'>Registration Closed</h1><p>$closed_msg</p></div></body></html>");
}

$csrf_token = generateCSRF();
$app_name = getSetting('app_name', 'VoteReach NG');
$app_tagline = getSetting('app_tagline', 'Register. Vote. Change Nigeria.');
$primary_color = getSetting('primary_color', '#16a34a');

// Fetch states for the dropdown
$states = require __DIR__ . '/data/states.php';
$lgas = require __DIR__ . '/data/lgas.php';

// Check for onboarding session
$onboarding_active = isset($_SESSION['onboarding_ref']);
$onboarding_name = $_SESSION['onboarding_canv_name'] ?? '';
$ref_code = $onboarding_active ? $_SESSION['onboarding_ref'] : (sanitizeInput($_GET['ref'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="<?= $primary_color ?>">
    <title><?= htmlspecialchars($app_name) ?> | Voter Registration</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .step { display: none; }
        .step-active { display: block; }
        .progress-bar { transition: width 0.3s ease; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen font-sans text-gray-900">

    <?php if ($onboarding_active): ?>
    <!-- Onboarding Banner -->
    <div class="bg-gray-900 text-white px-4 py-3 flex items-center justify-between sticky top-0 z-[100] shadow-xl">
        <div class="flex items-center space-x-3">
            <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center text-xs font-black">
                <i class="fas fa-bolt"></i>
            </div>
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-green-400 leading-none">Canvasser Active</p>
                <p class="text-xs font-bold"><?= htmlspecialchars($onboarding_name) ?> <span class="text-green-500 font-mono">(<?= $_SESSION['onboarding_ref'] ?>)</span></p>
            </div>
        </div>
        <a href="onboarding.php?clear=1" class="bg-white/10 hover:bg-red-500/20 text-white/70 hover:text-white px-3 py-1.5 rounded-lg text-[10px] font-black uppercase transition border border-white/10">
            End Session
        </a>
    </div>
    <?php endif; ?>

    <!-- Header -->
    <header class="bg-white shadow-sm sticky top-0 z-40">
        <div class="px-4 py-3 flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 bg-green-600 rounded-full flex items-center justify-center text-white">
                    <i class="fas fa-check-to-slot"></i>
                </div>
                <h1 class="text-xl font-bold text-green-700"><?= htmlspecialchars($app_name) ?></h1>
            </div>
            <a href="login.php" class="text-sm font-semibold text-gray-600 hover:text-green-600">
                <i class="fas fa-user-circle mr-1"></i> Login
            </a>
        </div>
    </header>

    <main class="max-w-md mx-auto px-4 py-8">
        <!-- Intro -->
        <div class="text-center mb-8">
            <h2 class="text-2xl font-extrabold text-gray-900"><?= htmlspecialchars($app_tagline) ?></h2>
            <p class="mt-2 text-gray-600">Join thousands of others in shaping Nigeria's future.</p>
        </div>

        <!-- Progress Indicator -->
        <div class="mb-8">
            <div class="flex justify-between text-xs font-semibold text-gray-400 mb-2 px-1">
                <span id="step-label-1" class="text-green-600">PERSONAL</span>
                <span id="step-label-2">LOCATION</span>
                <span id="step-label-3">CONTACT</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2">
                <div id="progress-bar" class="bg-green-600 h-2 rounded-full progress-bar" style="width: 33.33%"></div>
            </div>
        </div>

        <!-- Form Wizard -->
        <form id="regForm" action="register.php" method="POST" class="bg-white rounded-2xl shadow-xl overflow-hidden">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

            <!-- Step 1: Personal Info -->
            <div id="step-1" class="step step-active p-6">
                <h3 class="text-lg font-bold mb-4 flex items-center">
                    <span class="w-6 h-6 bg-green-100 text-green-600 rounded-full flex items-center justify-center text-xs mr-2">1</span>
                    Personal Information
                </h3>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                        <input type="text" name="full_name" required placeholder="Surname First, Middle, Last"
                               class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-green-500 p-3 text-base border">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date of Birth</label>
                        <input type="date" name="date_of_birth" required
                               class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-green-500 p-3 text-base border">
                        <p class="text-xs text-gray-400 mt-1">Must be 18 years or older.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Gender</label>
                        <div class="grid grid-cols-3 gap-3">
                            <label class="cursor-pointer">
                                <input type="radio" name="gender" value="M" class="hidden peer" required>
                                <div class="text-center p-2 border rounded-lg peer-checked:bg-green-50 peer-checked:border-green-500 peer-checked:text-green-700">Male</div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="gender" value="F" class="hidden peer">
                                <div class="text-center p-2 border rounded-lg peer-checked:bg-green-50 peer-checked:border-green-500 peer-checked:text-green-700">Female</div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="gender" value="Other" class="hidden peer">
                                <div class="text-center p-2 border rounded-lg peer-checked:bg-green-50 peer-checked:border-green-500 peer-checked:text-green-700">Other</div>
                            </label>
                        </div>
                    </div>
                    <?php if (!$onboarding_active): ?>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Referral Code (Optional)</label>
                        <input type="text" name="manual_ref" value="<?= htmlspecialchars($ref_code) ?>" maxlength="6" placeholder="E.g. LAGXYZ"
                               class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-green-500 p-3 text-base border uppercase">
                        <p class="text-[10px] text-gray-400 mt-1">If you were onboarded by a canvasser, enter their code here.</p>
                    </div>
                    <?php else: ?>
                    <div class="bg-slate-50 border-2 border-dashed border-slate-100 p-4 rounded-xl">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Session Active</p>
                        <p class="text-sm font-bold text-slate-600 flex items-center">
                            <i class="fas fa-user-check mr-2 text-green-500"></i> Linking to <?= htmlspecialchars($onboarding_name) ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="mt-8">
                    <button type="button" onclick="nextStep(2)" 
                            class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-lg min-h-[44px] transition duration-200">
                        Continue
                    </button>
                </div>
            </div>

            <!-- Step 2: Location -->
            <div id="step-2" class="step p-6">
                <h3 class="text-lg font-bold mb-4 flex items-center">
                    <span class="w-6 h-6 bg-green-100 text-green-600 rounded-full flex items-center justify-center text-xs mr-2">2</span>
                    Where do you Vote?
                </h3>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">State</label>
                        <select id="state" name="state_id" required
                                class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-green-500 p-3 text-base border">
                            <option value="">Select State</option>
                            <?php foreach ($states as $id => $state): ?>
                                <option value="<?= $id ?>"><?= htmlspecialchars($state['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Local Government (LGA)</label>
                        <select id="lga" name="lga" required disabled
                                class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-green-500 p-3 text-base border bg-gray-50">
                            <option value="">Select State First</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ward (optional)</label>
                        <input type="text" name="ward" placeholder="Enter Ward name"
                               class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-green-500 p-3 text-base border">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Intended Polling Unit (optional)</label>
                        <input type="text" name="intended_polling_unit" placeholder="E.g. Primary School Hall"
                               class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-green-500 p-3 text-base border">
                    </div>
                </div>

                <div class="mt-8 flex space-x-3">
                    <button type="button" onclick="nextStep(1)" 
                            class="w-1/3 border border-gray-300 text-gray-600 font-bold py-3 rounded-lg min-h-[44px]">
                        Back
                    </button>
                    <button type="button" onclick="nextStep(3)" 
                            class="w-2/3 bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-lg min-h-[44px] transition duration-200">
                        Continue
                    </button>
                </div>
            </div>

            <!-- Step 3: Contact & Choices -->
            <div id="step-3" class="step p-6">
                <h3 class="text-lg font-bold mb-4 flex items-center">
                    <span class="w-6 h-6 bg-green-100 text-green-600 rounded-full flex items-center justify-center text-xs mr-2">3</span>
                    Contact Information
                </h3>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Call Phone Number</label>
                        <input type="tel" name="phone_call" id="phone_call" required placeholder="080 1234 5678"
                               class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-green-500 p-3 text-base border">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">WhatsApp Number (optional)</label>
                        <input type="tel" name="phone_whatsapp" id="phone_whatsapp" placeholder="080 1234 5678"
                               class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-green-500 p-3 text-base border">
                        <label class="flex items-center mt-2 cursor-pointer">
                            <input type="checkbox" id="samePhone" class="rounded text-green-600 focus:ring-green-500 h-4 w-4">
                            <span class="ml-2 text-sm text-gray-500">Same as call number</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email Address (optional)</label>
                        <input type="email" name="email" placeholder="example@mail.com"
                               class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-green-500 p-3 text-base border">
                    </div>

                    <hr class="my-4">

                    <div class="bg-gray-50 p-4 rounded-xl space-y-3">
                        <label class="flex items-start cursor-pointer">
                            <input type="checkbox" name="register_inec" value="1" checked class="mt-1 rounded text-green-600 focus:ring-green-500 h-5 w-5">
                            <div class="ml-3">
                                <span class="block text-sm font-bold text-gray-700">INEC Pre-registration</span>
                                <span class="block text-xs text-gray-500">I need guidance on creating my account on the INEC portal.</span>
                            </div>
                        </label>
                        
                        <label class="flex items-start cursor-pointer">
                            <input type="checkbox" name="register_adc" value="1" class="mt-1 rounded text-green-600 focus:ring-green-500 h-5 w-5">
                            <div class="ml-3">
                                <span class="block text-sm font-bold text-gray-700">Join African Democratic Congress (ADC)</span>
                                <span class="block text-xs text-gray-500">I want to register as a member of the African Democratic Congress (ADC) political party.</span>
                            </div>
                        </label>
                    </div>
                    
                <div class="mt-8 flex space-x-3">
                    <button type="button" onclick="nextStep(2)" 
                            class="w-1/3 border border-gray-300 text-gray-600 font-bold py-3 rounded-lg min-h-[44px]">
                        Back
                    </button>
                    <button type="submit" 
                            class="w-2/3 bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-lg min-h-[44px] shadow-lg shadow-green-200 transition duration-200">
                        Complete Registration
                    </button>
                </div>
            </div>
        </form>

        <!-- Footer -->
        <footer class="mt-12 text-center text-gray-400 text-sm pb-10">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($app_name) ?>. Built for Nigeria.</p>
            <div class="mt-4 flex justify-center space-x-4">
                <a href="#" class="hover:text-green-600">Privacy Policy</a>
                <a href="#" class="hover:text-green-600">Terms of Use</a>
            </div>
        </footer>
    </main>

    <!-- Inline Data for JS -->
    <script>
        const lgaData = <?= json_encode($lgas) ?>;
    </script>
    <script src="assets/js/form.js"></script>
</body>
</html>
