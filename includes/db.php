<?php
/**
 * VoteReach NG
 * File: includes/db.php
 * Purpose: MySQL database connection using PDO
 * Last Updated: 2026-03-11
 */

// Production Hardening: Disable error display to users
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL); // Still report all errors to logs

$host = 'localhost';
$dbname = 'votereach';
$username = 'root';
$password = '';

try {
    $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    // Log the error and show a generic message
    error_log("Connection failed: " . $e->getMessage());
    die("Database connection error. Please try again later.");
}
