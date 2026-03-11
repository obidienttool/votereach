<?php
/**
 * VoteReach NG
 * File: api/test_ai_connection.php
 * Purpose: Test AI API keys and models before saving
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ai_providers.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !in_array($_SESSION['user_role'], ['admin', 'superadmin'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $provider = sanitizeInput($data['provider'] ?? '');
    $apiKey = sanitizeInput($data['api_key'] ?? '');
    $model = sanitizeInput($data['model'] ?? '');
    
    if (empty($provider) || empty($apiKey) || empty($model)) {
        throw new Exception("Missing provider, API key, or model.");
    }

    $systemPrompt = "You are a connectivity tester. Respond with 'VoteReach AI is ONLINE' and nothing else.";
    $testPrompt = "Test connection";

    $response = "";

    // We use a modified version of the logic to avoid changing global settings
    switch ($provider) {
        case 'openai':
            $response = callOpenAI($apiKey, $model, $systemPrompt, $testPrompt, []);
            break;
        case 'grok':
            $response = callGrok($apiKey, $model, $systemPrompt, $testPrompt, []);
            break;
        case 'groq':
            $response = callGroq($apiKey, $model, $systemPrompt, $testPrompt, []);
            break;
        case 'openrouter':
            $response = callOpenRouter($apiKey, $model, $systemPrompt, $testPrompt, []);
            break;
        case 'deepseek':
            $response = callDeepSeek($apiKey, $model, $systemPrompt, $testPrompt, []);
            break;
        case 'huggingface':
            $response = callHuggingFace($apiKey, $model, $systemPrompt, $testPrompt, []);
            break;
        default:
            throw new Exception("Unsupported AI provider: $provider");
    }

    echo json_encode([
        'success' => true,
        'message' => 'Connection successful!',
        'ai_response' => $response
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
