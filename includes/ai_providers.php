<?php
/**
 * VoteReach NG
 * File: includes/ai_providers.php
 * Purpose: Abstraction layer for multiple AI providers (OpenAI, Grok, HuggingFace)
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/settings_helper.php';
require_once __DIR__ . '/functions.php';

/**
 * Main entry point for AI responses
 */
function getAIResponse($prompt, $conversation_history = []) {
    $provider = getSetting('ai_provider', 'openai');
    $apiKey = getSetting('ai_api_key', '');
    $model = getSetting('ai_model', 'gpt-4o');
    $systemPrompt = getSetting('ai_system_prompt', 'You are an AI Coach for VoteReach NG, helping canvassers register voters in Nigeria. Be polite, professional, and helpful.');

    if (empty($apiKey)) {
        throw new Exception("AI API Key is not configured in settings.");
    }

    switch ($provider) {
        case 'openai':
            return callOpenAI($apiKey, $model, $systemPrompt, $prompt, $conversation_history);
        case 'grok':
            return callGrok($apiKey, $model, $systemPrompt, $prompt, $conversation_history);
        case 'groq':
            return callGroq($apiKey, $model, $systemPrompt, $prompt, $conversation_history);
        case 'openrouter':
            return callOpenRouter($apiKey, $model, $systemPrompt, $prompt, $conversation_history);
        case 'deepseek':
            return callDeepSeek($apiKey, $model, $systemPrompt, $prompt, $conversation_history);
        case 'huggingface':
            return callHuggingFace($apiKey, $model, $systemPrompt, $prompt, $conversation_history);
        default:
            throw new Exception("Unsupported AI provider: $provider");
    }
}

/**
 * Groq Cloud Implementation
 */
function callGroq($apiKey, $model, $systemPrompt, $prompt, $history) {
    $url = 'https://api.groq.com/openai/v1/chat/completions';
    return callGenericOpenAICompatible($url, $apiKey, $model, $systemPrompt, $prompt, $history);
}

/**
 * OpenRouter Implementation
 */
function callOpenRouter($apiKey, $model, $systemPrompt, $prompt, $history) {
    $url = 'https://openrouter.ai/api/v1/chat/completions';
    return callGenericOpenAICompatible($url, $apiKey, $model, $systemPrompt, $prompt, $history, [
        'HTTP-Referer: ' . getSetting('app_url', 'http://localhost/votereach'),
        'X-Title: VoteReach NG'
    ]);
}

/**
 * DeepSeek Implementation
 */
function callDeepSeek($apiKey, $model, $systemPrompt, $prompt, $history) {
    $url = 'https://api.deepseek.com/chat/completions';
    return callGenericOpenAICompatible($url, $apiKey, $model, $systemPrompt, $prompt, $history);
}

/**
 * Generic OpenAI-Compatible Wrapper
 */
function callGenericOpenAICompatible($url, $apiKey, $model, $systemPrompt, $prompt, $history, $extraHeaders = []) {
    $messages = [['role' => 'system', 'content' => $systemPrompt]];
    foreach ($history as $msg) {
        $messages[] = ['role' => 'user', 'content' => $msg['user_message']];
        $messages[] = ['role' => 'assistant', 'content' => $msg['ai_response']];
    }
    $messages[] = ['role' => 'user', 'content' => $prompt];

    $data = [
        'model' => $model,
        'messages' => $messages,
        'temperature' => 0.7
    ];

    return postCURL($url, $apiKey, $data, false, $extraHeaders);
}

/**
 * OpenAI (GPT-4) Implementation
 */
function callOpenAI($apiKey, $model, $systemPrompt, $prompt, $history) {
    $url = 'https://api.openai.com/v1/chat/completions';
    
    $messages = [['role' => 'system', 'content' => $systemPrompt]];
    foreach ($history as $msg) {
        $messages[] = ['role' => 'user', 'content' => $msg['user_message']];
        $messages[] = ['role' => 'assistant', 'content' => $msg['ai_response']];
    }
    $messages[] = ['role' => 'user', 'content' => $prompt];

    $data = [
        'model' => $model,
        'messages' => $messages,
        'temperature' => 0.7
    ];

    return postCURL($url, $apiKey, $data);
}

/**
 * Grok (xAI) Implementation
 */
function callGrok($apiKey, $model, $systemPrompt, $prompt, $history) {
    $url = 'https://api.x.ai/v1/chat/completions';
    
    $messages = [['role' => 'system', 'content' => $systemPrompt]];
    foreach ($history as $msg) {
        $messages[] = ['role' => 'user', 'content' => $msg['user_message']];
        $messages[] = ['role' => 'assistant', 'content' => $msg['ai_response']];
    }
    $messages[] = ['role' => 'user', 'content' => $prompt];

    $data = [
        'model' => $model,
        'messages' => $messages,
        'stream' => false,
        'temperature' => 0.7
    ];

    return postCURL($url, $apiKey, $data);
}

/**
 * HuggingFace Inference API Implementation
 */
function callHuggingFace($apiKey, $model, $systemPrompt, $prompt, $history) {
    $url = "https://api-inference.huggingface.co/models/$model";
    
    // Combining history into a single string for simpler HF models if needed, 
    // but many modern ones use chat template.
    $full_prompt = "System: $systemPrompt\n";
    foreach ($history as $msg) {
        $full_prompt .= "User: " . $msg['user_message'] . "\nAssistant: " . $msg['ai_response'] . "\n";
    }
    $full_prompt .= "User: $prompt\nAssistant:";

    $data = [
        'inputs' => $full_prompt,
        'parameters' => ['max_new_tokens' => 500, 'return_full_text' => false]
    ];

    $response = postCURL($url, $apiKey, $data, true);
    // HuggingFace returns array of results
    if (isset($response[0]['generated_text'])) {
        return $response[0]['generated_text'];
    }
    return "Error: Could not parse HuggingFace response.";
}

/**
 * Helper for cURL POST requests
 */
function postCURL($url, $apiKey, $data, $isHF = false, $extraHeaders = []) {
    $ch = curl_init($url);
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ];
    
    if (!empty($extraHeaders)) {
        $headers = array_merge($headers, $extraHeaders);
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    // Disable SSL verification for local dev environments (common in XAMPP)
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $result = curl_exec($ch);
    $error = curl_error($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);

    if ($error) {
        error_log("AI cURL Error: " . $error);
        throw new Exception("Communication error with AI provider.");
    }

    $response = json_decode($result, true);

    if ($info['http_code'] !== 200) {
        $msg = $response['error']['message'] ?? $response['error'] ?? 'Unknown API error';
        error_log("AI API Error (Code ".$info['http_code']."): " . print_r($msg, true));
        throw new Exception("AI Provider Error: " . (is_string($msg) ? $msg : "Check logs"));
    }

    if ($isHF) return $response; // HF is special

    return $response['choices'][0]['message']['content'] ?? 'Error parsing response';
}
