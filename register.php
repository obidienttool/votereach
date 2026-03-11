<?php
/**
 * VoteReach NG
 * File: register.php
 * Purpose: Voter registration POST handler
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/settings_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Production Hardening: Rate limit registrations
if (!checkRateLimit('voter_registered', 10, 600)) {
    die("Too many registration attempts. Please try again in 10 minutes.");
}

try {
    // 1. Verify CSRF
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        throw new Exception("Invalid security token. Please try again.");
    }

    // 2. Sanitize and Validate Inputs
    $full_name = sanitizeInput($_POST['full_name'] ?? '');
    $dob = $_POST['date_of_birth'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $state_id = (int)($_POST['state_id'] ?? 0);
    $lga = sanitizeInput($_POST['lga'] ?? '');
    $ward = sanitizeInput($_POST['ward'] ?? '');
    $intended_pu = sanitizeInput($_POST['intended_polling_unit'] ?? '');
    $phone_call = sanitizeInput($_POST['phone_call'] ?? '');
    $phone_whatsapp = sanitizeInput($_POST['phone_whatsapp'] ?? $phone_call);
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null;
    $register_inec = isset($_POST['register_inec']) ? 1 : 0;
    $register_adc = isset($_POST['register_adc']) ? 1 : 0;
    $manual_ref = strtoupper(sanitizeInput($_POST['manual_ref'] ?? ''));
    $url_ref = strtoupper(sanitizeInput($_POST['referral_code'] ?? ''));

    // Basic Validation
    if (empty($full_name) || empty($dob) || empty($gender) || $state_id === 0 || empty($lga) || empty($phone_call)) {
        throw new Exception("Please fill in all required fields.");
    }

    if (!validateNigerianPhone($phone_call)) {
        throw new Exception("Invalid Nigerian phone number format.");
    }

    if (calculateAge($dob) < 18) {
        throw new Exception("You must be 18 years or older to register.");
    }

    // 3. Resolve Canvasser/Referral
    $canvasser_id = $_SESSION['onboarding_canv_id'] ?? null;
    $ref_code = $_SESSION['onboarding_ref'] ?? (!empty($url_ref) ? $url_ref : $manual_ref);

    if (!empty($ref_code) && !$canvasser_id) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = ? AND is_active = 1");
        $stmt->execute([$ref_code]);
        $canvasser_id = $stmt->fetchColumn() ?: null;
    }

    // 4. Duplicate Detection (flagging, not blocking as per spec §6)
    $status = 'pending';
    
    // Check phone
    $stmt = $pdo->prepare("SELECT id FROM voters WHERE phone_call = ? OR phone_whatsapp = ?");
    $stmt->execute([$phone_call, $phone_call]);
    if ($stmt->fetch()) {
        $status = 'duplicate';
    } else {
        // Check name + DOB
        $stmt = $pdo->prepare("SELECT id FROM voters WHERE full_name = ? AND date_of_birth = ?");
        $stmt->execute([$full_name, $dob]);
        if ($stmt->fetch()) {
            $status = 'duplicate';
        }
    }

    // 5. Insert Voter
    $stmt = $pdo->prepare("INSERT INTO voters (
        full_name, date_of_birth, gender, state_id, lga, ward, 
        intended_polling_unit, phone_call, phone_whatsapp, email, 
        register_inec, register_adc, canvasser_id, referral_code, 
        ip_address, user_agent, status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->execute([
        $full_name, $dob, $gender, $state_id, $lga, $ward,
        $intended_pu, $phone_call, $phone_whatsapp, $email,
        $register_inec, $register_adc, $canvasser_id, $ref_code,
        $_SERVER['REMOTE_ADDR'] ?? null, $_SERVER['HTTP_USER_AGENT'] ?? null, $status
    ]);

    $voter_id = $pdo->lastInsertId();

    // 6. Log Activity
    logActivity('voter_registered', json_encode(['voter_id' => $voter_id, 'status' => $status]), $canvasser_id);

    // 7. Success Redirect
    $_SESSION['voter_name'] = $full_name;
    $_SESSION['reg_inec'] = $register_inec;
    $_SESSION['reg_adc'] = $register_adc;
    logActivity('voter_registered', "ID: $voter_id");
    
    header('Location: thanks.php?id=' . $voter_id);
    exit;

} catch (Exception $e) {
    setFlash('error', $e->getMessage());
    header('Location: index.php');
    exit;
}
