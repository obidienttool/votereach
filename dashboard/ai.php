<?php
/**
 * VoteReach NG
 * File: dashboard/ai.php
 * Purpose: AI Coach Chat Interface for canvassers
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/settings_helper.php';

// Require login
requireAuth();

$app_name = getSetting('app_name', 'VoteReach NG');
$primary_color = getSetting('primary_color', '#16a34a');
$user_id = $_SESSION['user_id'];

// Fetch conversation history
$stmt = $pdo->prepare("SELECT role, message, created_at FROM ai_conversations WHERE user_id = ? ORDER BY created_at ASC LIMIT 40");
$stmt->execute([$user_id]);
$chat_history = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Coach | <?= htmlspecialchars($app_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .chat-container { height: calc(100vh - 280px); }
        @media (min-width: 768px) { .chat-container { height: calc(100vh - 220px); } }
        .typing::after { content: '...'; animation: blink 1s infinite; }
        @keyframes blink { 0% { opacity: 0; } 50% { opacity: 1; } 100% { opacity: 0; } }
    </style>
</head>
<body class="bg-gray-50 pb-20 md:pb-0 md:pl-64 font-sans text-gray-900 overflow-hidden">

    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="h-screen flex flex-col">
        <!-- Header -->
        <header class="bg-white shadow-sm p-4 flex items-center shrink-0">
            <a href="index.php" class="md:hidden mr-4 text-gray-400"><i class="fas fa-arrow-left"></i></a>
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-green-100 text-green-600 rounded-full flex items-center justify-center text-xl">
                    <i class="fas fa-robot"></i>
                </div>
                <div>
                    <h2 class="font-bold text-gray-900 leading-none">AI Field Coach</h2>
                    <p class="text-[10px] text-green-500 font-bold uppercase tracking-widest mt-1">Online & Ready to Help</p>
                </div>
            </div>
        </header>

        <!-- Chat Area -->
        <div id="chat-window" class="chat-container flex-1 overflow-y-auto p-4 md:p-8 space-y-6">
            
            <!-- Welcome Message -->
            <div class="flex items-start">
                <div class="w-8 h-8 bg-gray-200 rounded-full flex items-center justify-center text-gray-500 shrink-0 mr-3">
                    <i class="fas fa-robot text-xs"></i>
                </div>
                <div class="bg-white border border-gray-200 p-4 rounded-2xl rounded-tl-none shadow-sm max-w-[85%]">
                    <p class="text-sm">Hello <strong><?= explode(' ', $_SESSION['user_name'])[0] ?></strong>! I'm your campaign assistant. How can I help you in the field today?</p>
                </div>
            </div>

            <?php foreach ($chat_history as $chat): ?>
                <?php if ($chat['role'] === 'user'): ?>
                    <!-- User Message -->
                    <div class="flex items-start justify-end">
                        <div class="bg-green-600 text-white p-4 rounded-2xl rounded-tr-none shadow-md shadow-green-100 max-w-[85%]">
                            <p class="text-sm"><?= htmlspecialchars($chat['message']) ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- AI Response -->
                    <div class="flex items-start">
                        <div class="w-8 h-8 bg-gray-200 rounded-full flex items-center justify-center text-gray-500 shrink-0 mr-3">
                            <i class="fas fa-robot text-xs"></i>
                        </div>
                        <div class="bg-white border border-gray-200 p-4 rounded-2xl rounded-tl-none shadow-sm max-w-[85%]">
                            <p class="text-sm"><?= nl2br(htmlspecialchars($chat['message'])) ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <div id="loading-indicator" class="hidden flex items-start">
                <div class="w-8 h-8 bg-gray-200 rounded-full flex items-center justify-center text-gray-500 shrink-0 mr-3">
                    <i class="fas fa-robot text-xs"></i>
                </div>
                <div class="bg-gray-100 p-4 rounded-2xl rounded-tl-none shadow-sm max-w-[80%]">
                    <p class="text-sm italic text-gray-400 typing">Thinking</p>
                </div>
            </div>
        </div>

        <!-- Input Area -->
        <div class="shrink-0 p-4 bg-white border-t border-gray-100">
            <!-- Suggested Pilots -->
            <div class="flex overflow-x-auto space-x-2 pb-4 no-scrollbar">
                <button onclick="sendSuggested('How do I handle a voter with no ID?')" class="whitespace-nowrap bg-gray-50 border border-gray-200 px-4 py-2 rounded-full text-xs font-bold text-gray-600 hover:bg-green-50 hover:border-green-200 transition">No ID Help</button>
                <button onclick="sendSuggested('Briefly explain African Democratic Congress (ADC) agenda for agriculture.')" class="whitespace-nowrap bg-gray-50 border border-gray-200 px-4 py-2 rounded-full text-xs font-bold text-gray-600 hover:bg-green-50 hover:border-green-200 transition">ADC Agenda</button>
                <button onclick="sendSuggested('How to convince a first-time voter?')" class="whitespace-nowrap bg-gray-50 border border-gray-200 px-4 py-2 rounded-full text-xs font-bold text-gray-600 hover:bg-green-50 hover:border-green-200 transition">Pitch Tips</button>
            </div>

            <form id="chatForm" class="flex items-center space-x-2">
                <input type="text" id="chatInput" placeholder="Type your message..." 
                       class="flex-1 bg-gray-50 border-none rounded-2xl p-4 focus:ring-2 focus:ring-green-500 text-sm">
                <button type="submit" class="w-12 h-12 bg-green-600 text-white rounded-2xl shadow-lg shadow-green-100 flex items-center justify-center transition hover:bg-green-700">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </main>

    <!-- Mobile Navigation Bar -->
    <nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-100 flex md:hidden z-50">
        <a href="index.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-chart-line text-xl mb-1"></i> STATS
        </a>
        <a href="leaderboard.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-trophy text-xl mb-1"></i> LEADERS
        </a>
        <a href="ai.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-green-600">
            <i class="fas fa-robot text-xl mb-1"></i> AI COACH
        </a>
        <a href="rewards.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-award text-xl mb-1"></i> REWARDS
        </a>
        <a href="settings.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-cog text-xl mb-1"></i> SETTINGS
        </a>
    </nav>

    <script src="../assets/js/ai_chat.js"></script>
    <?php include __DIR__ . '/../includes/mobile_nav.php'; ?>
</body>
</html>
