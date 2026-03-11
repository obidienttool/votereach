<?php
/**
 * VoteReach NG
 * File: includes/security.php
 * Purpose: Global security headers and session hardening
 * Last Updated: 2026-03-11
 */

// 1. Session Hardening
// Set session cookie parameters before session_start()
if (session_status() === PHP_SESSION_NONE) {
    $currentCookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => $currentCookieParams['lifetime'],
        'path' => $currentCookieParams['path'],
        'domain' => $currentCookieParams['domain'],
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', // Only send over HTTPS if available
        'httponly' => true, // Prevent JavaScript from accessing session cookie
        'samesite' => 'Lax' // Protect against CSRF
    ]);
    session_start();
}

// 2. Global Security Headers
// Prevent Clickjacking
header('X-Frame-Options: DENY');

// Prevent MIME-type sniffing
header('X-Content-Type-Options: nosniff');

// Referrer Policy
header('Referrer-Policy: strict-origin-when-cross-origin');

// Permissions Policy (Restricting unused browser features)
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

// Strict-Transport-Security (HSTS) - Only if on HTTPS
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
}

// Content Security Policy (Basic Hardening)
// Note: Using 'unsafe-inline' for scripts/styles because of TailWind/FontAwesome CDN usage and embedded scripts
// In a dedicated production environment, hashes or nonces should be used instead.
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com; img-src 'self' data: https:; connect-src 'self' https://api.groq.com https://api.openai.com https://openrouter.ai;");

// Header already handles everything needed for now.
