<?php
/**
 * VoteReach NG
 * File: api/export_csv.php
 * Purpose: Export voter records to CSV format for admins
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Require admin role
if (!isAdmin()) {
    die("Unauthorized access.");
}

$status_filter = sanitizeInput($_GET['status'] ?? '');
$params = [];
$where = "TRUE";

if ($status_filter) {
    $where = "v.status = ?";
    $params[] = $status_filter;
}

// Fetch all records
$sql = "SELECT v.*, s.name as state_name, u.full_name as canvasser_name 
        FROM voters v 
        LEFT JOIN states s ON v.state_id = s.id 
        LEFT JOIN users u ON v.canvasser_id = u.id 
        WHERE $where 
        ORDER BY v.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

// Set headers for download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=votereach_export_' . date('Y-m-d_His') . '.csv');

$output = fopen('php://output', 'w');

// Header row
fputcsv($output, [
    'ID', 'Full Name', 'DOB', 'Gender', 'State', 'LGA', 'Ward', 
    'Polling Unit', 'Phone (Call)', 'Phone (WhatsApp)', 'Email', 
    'INEC Pre-reg', 'African Democratic Congress (ADC) Join', 'Canvasser Name', 'Referral Code', 
    'IP Address', 'Status', 'Registered At'
]);

// Data rows
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['id'],
        $row['full_name'],
        $row['date_of_birth'],
        $row['gender'],
        $row['state_name'],
        $row['lga'],
        $row['ward'],
        $row['intended_polling_unit'],
        $row['phone_call'],
        $row['phone_whatsapp'],
        $row['email'],
        $row['register_inec'] ? 'YES' : 'NO',
        $row['register_adc'] ? 'YES' : 'NO',
        $row['canvasser_name'] ?: 'Direct',
        $row['referral_code'],
        $row['ip_address'],
        strtoupper($row['status']),
        $row['created_at']
    ]);
}

fclose($output);
exit;
