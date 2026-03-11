<?php
/**
 * VoteReach NG
 * File: api/ai_chat.php
 * Purpose: Backend for AI Coach chat interactions
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ai_providers.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

try {
    $user_id = $_SESSION['user_id'];
    $data = json_decode(file_get_contents('php://input'), true);
    $user_message = sanitizeInput($data['message'] ?? '');

    if (empty($user_message)) {
        throw new Exception("Message cannot be empty.");
    }

    // 1. Fetch recent context
    // We fetch last 10 messages (5 exchanges) and group them for the provider
    $stmt = $pdo->prepare("SELECT role, message FROM ai_conversations 
                            WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
    $stmt->execute([$user_id]);
    $raw_history = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));
    
    // Format history for getAIResponse (it expects array of ['user_message' => ..., 'ai_response' => ...])
    $history = [];
    for ($i = 0; $i < count($raw_history); $i += 2) {
        if (isset($raw_history[$i+1])) {
            $history[] = [
                'user_message' => $raw_history[$i]['message'],
                'ai_response' => $raw_history[$i+1]['message']
            ];
        }
    }

    // 2. Call AI
    $ai_response = getAIResponse($user_message, $history);

    // 3. Save conversation (User message and then AI response)
    $stmt = $pdo->prepare("INSERT INTO ai_conversations (user_id, role, message, provider, model) VALUES (?, ?, ?, ?, ?)");
    $provider = getSetting('ai_provider', 'openai');
    $model = getSetting('ai_model', 'gpt-4o');
    
    $pdo->beginTransaction();
    $stmt->execute([$user_id, 'user', $user_message, $provider, $model]);
    $stmt->execute([$user_id, 'assistant', $ai_response, $provider, $model]);
    $pdo->commit();

    echo json_encode(['response' => $ai_response]);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}
