<?php
/**
 * VoteReach NG
 * File: dashboard/settings.php
 * Purpose: Global application settings management
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/settings_helper.php';

// Require superadmin/admin role
requireRole(['admin', 'superadmin']);

$app_name = getSetting('app_name', 'VoteReach NG');
$primary_color = getSetting('primary_color', '#16a34a');

$message = getFlash();

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    try {
        if (!verifyCSRF($_POST['csrf_token'] ?? '')) throw new Exception("Invalid token.");

        // Loop through all settings in POST
        foreach ($_POST as $key => $value) {
            if ($key === 'update_settings' || $key === 'csrf_token') continue;
            
            // Special handling for sensitive/API keys: don't overwrite if empty
            if ($key === 'ai_api_key' && empty($value)) {
                continue;
            }

            setSetting($key, $value);
        }

        logActivity('settings_updated', 'Global settings modified by ' . $_SESSION['user_name']);
        setFlash('success', 'Settings saved successfully!');
        header('Location: settings.php');
        exit;
    } catch (Exception $e) {
        setFlash('error', $e->getMessage());
    }
}

// Fetch settings by category
$general = getSettingsByCategory('general');
$ai = getSettingsByCategory('ai');
$rewards = getSettingsByCategory('rewards');
$security = getSettingsByCategory('security');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | <?= htmlspecialchars($app_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .test-spinner { display: none; }
        .loading .test-spinner { display: inline-block; }
        .loading .test-text { display: none; }
    </style>
</head>
<body class="bg-gray-50 pb-20 md:pb-0 md:pl-64 font-sans text-gray-900">

    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="p-4 md:p-8 max-w-4xl">
        
        <?php if ($message): ?>
            <div class="<?= $message['type'] === 'success' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' ?> p-4 rounded-xl mb-6 flex justify-between items-center shadow-sm">
                <span><?= htmlspecialchars($message['message']) ?></span>
                <button onclick="this.parentElement.remove()" class="opacity-50"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <div class="mb-8">
            <h2 class="text-2xl font-extrabold text-gray-900">Global Settings</h2>
            <p class="text-gray-500 text-sm">Configure how the application behaves for everyone.</p>
        </div>

        <form action="settings.php" method="POST" class="space-y-8 pb-12">
            <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
            <input type="hidden" name="update_settings" value="1">

            <!-- General Settings -->
            <section class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b flex items-center">
                    <i class="fas fa-sliders-h mr-3 text-gray-400"></i>
                    <h3 class="font-bold text-gray-800">General Configuration</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-600">Application Name</label>
                            <input type="text" name="app_name" value="<?= htmlspecialchars($general['app_name'] ?? '') ?>" class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-600">Primary Color</label>
                            <div class="flex space-x-2">
                                <input type="color" name="primary_color" value="<?= htmlspecialchars($general['primary_color'] ?? '#16a34a') ?>" class="h-[46px] w-12 border rounded-xl p-1">
                                <input type="text" readonly value="<?= htmlspecialchars($general['primary_color'] ?? '#16a34a') ?>" class="flex-1 border rounded-xl p-3 bg-gray-50 text-gray-400">
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1 text-gray-600">App Tagline</label>
                        <input type="text" name="app_tagline" value="<?= htmlspecialchars($general['app_tagline'] ?? '') ?>" class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                    </div>
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl">
                        <div>
                            <p class="text-sm font-bold">Public Registration</p>
                            <p class="text-xs text-gray-500">Enable or disable the voter registration form.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="registration_open" value="0">
                            <input type="checkbox" name="registration_open" value="1" <?= ($general['registration_open'] ?? '1') === '1' ? 'checked' : '' ?> class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-green-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600"></div>
                        </label>
                    </div>
                </div>
            </section>

            <!-- Rewards Settings -->
            <section class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b flex items-center">
                    <i class="fas fa-award mr-3 text-gray-400"></i>
                    <h3 class="font-bold text-gray-800">Rewards & Targets</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-600">INEC Milestone (Registrations)</label>
                            <input type="number" name="reward_inec_milestone" value="<?= htmlspecialchars($rewards['reward_inec_milestone'] ?? '50') ?>" class="w-full border rounded-xl p-3">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-600">INEC Reward Amount (₦)</label>
                            <input type="number" name="reward_inec_amount" value="<?= htmlspecialchars($rewards['reward_inec_amount'] ?? '500') ?>" class="w-full border rounded-xl p-3">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-600">African Democratic Congress (ADC) Milestone (Registrations)</label>
                            <input type="number" name="reward_adc_milestone" value="<?= htmlspecialchars($rewards['reward_adc_milestone'] ?? '50') ?>" class="w-full border rounded-xl p-3">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-600">African Democratic Congress (ADC) Reward Amount (₦)</label>
                            <input type="number" name="reward_adc_amount" value="<?= htmlspecialchars($rewards['reward_adc_amount'] ?? '300') ?>" class="w-full border rounded-xl p-3">
                        </div>
                    </div>
                </div>
            </section>

            <!-- AI Settings -->
            <section class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b flex items-center">
                    <i class="fas fa-robot mr-3 text-gray-400"></i>
                    <h3 class="font-bold text-gray-800">AI Integration</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1 text-gray-600">Active AI Provider</label>
                        <select name="ai_provider" class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                            <option value="openai" <?= ($ai['ai_provider'] ?? '') === 'openai' ? 'selected' : '' ?>>OpenAI (GPT-4o)</option>
                            <option value="grok" <?= ($ai['ai_provider'] ?? '') === 'grok' ? 'selected' : '' ?>>Grok (xAI)</option>
                            <option value="groq" <?= ($ai['ai_provider'] ?? '') === 'groq' ? 'selected' : '' ?>>Groq (Llama 3 / Mixtral)</option>
                            <option value="openrouter" <?= ($ai['ai_provider'] ?? '') === 'openrouter' ? 'selected' : '' ?>>OpenRouter (Llama / Claude / Gemini)</option>
                            <option value="deepseek" <?= ($ai['ai_provider'] ?? '') === 'deepseek' ? 'selected' : '' ?>>DeepSeek (V3 / R1)</option>
                            <option value="huggingface" <?= ($ai['ai_provider'] ?? '') === 'huggingface' ? 'selected' : '' ?>>HuggingFace (Custom)</option>
                        </select>
                        <p class="text-[10px] text-gray-400 mt-1">
                            <b>Hints:</b> Groq (llama-3.1-70b-versatile), OpenRouter (meta-llama/llama-3.1-8b-instruct:free), DeepSeek (deepseek-chat)
                        </p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-600">API Secret Key</label>
                            <div class="flex space-x-2">
                                <input type="password" name="ai_api_key" id="ai_api_key" placeholder="••••••••••••••••" class="flex-1 border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                                <button type="button" onclick="testAIConnection()" id="test_btn" class="bg-gray-800 text-white px-4 rounded-xl font-bold flex items-center hover:bg-black transition">
                                    <i class="fas fa-plug mr-2 test-text"></i>
                                    <i class="fas fa-circle-notch fa-spin test-spinner"></i>
                                    <span class="test-text">Test</span>
                                </button>
                            </div>
                            <p class="text-[10px] text-gray-400 mt-1">Leave blank to keep current key. Keys are masked in DB.</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-600">Default Model ID</label>
                            <select name="ai_model" id="ai_model" class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                                <option value="<?= htmlspecialchars($ai['ai_model'] ?? '') ?>"><?= htmlspecialchars($ai['ai_model'] ?? 'Select Provider First') ?></option>
                            </select>
                        </div>
                    </div>
                    <div id="test_result" class="hidden p-4 rounded-xl text-xs font-bold transition-all"></div>
                    <div>
                        <label class="block text-sm font-medium mb-1 text-gray-600">System Instruction / Prompt</label>
                        <textarea name="ai_system_prompt" class="w-full border rounded-xl p-3 h-32 focus:ring-2 focus:ring-green-500"><?= htmlspecialchars($ai['ai_system_prompt'] ?? '') ?></textarea>
                    </div>
                </div>
            </section>

            <!-- Security Settings -->
            <section class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b flex items-center">
                    <i class="fas fa-shield-alt mr-3 text-gray-400"></i>
                    <h3 class="font-bold text-gray-800">Security & Advanced</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl">
                        <div>
                            <p class="text-sm font-bold">Activity Logging</p>
                            <p class="text-xs text-gray-500">Record all staff and canvasser actions.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="log_activity" value="0">
                            <input type="checkbox" name="log_activity" value="1" <?= ($security['log_activity'] ?? '1') === '1' ? 'checked' : '' ?> class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:bg-green-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all"></div>
                        </label>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1 text-gray-600">Session Timeout (Seconds)</label>
                        <input type="number" name="session_timeout" value="<?= htmlspecialchars($security['session_timeout'] ?? '3600') ?>" class="w-full border rounded-xl p-3">
                    </div>
                </div>
            </section>
            
            <div class="flex justify-end p-4">
                <button type="submit" class="bg-green-600 text-white px-10 py-4 rounded-2xl font-black shadow-2xl shadow-green-200 hover:bg-green-700 transition transform hover:-translate-y-1">
                    SAVE ALL SETTINGS <i class="fas fa-save ml-2"></i>
                </button>
            </div>

        </form>

    </main>

    <!-- Mobile Nav Bar (Same as admin.php) -->
    <nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-100 flex md:hidden z-50">
        <a href="admin.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-chart-pie text-xl mb-1"></i> OVERVIEW
        </a>
        <a href="canvassers.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-users text-xl mb-1"></i> CANVASSERS
        </a>
        <a href="voters.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-id-card text-xl mb-1"></i> VOTERS
        </a>
        <a href="settings.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-green-600">
            <i class="fas fa-cog text-xl mb-1"></i> SETTINGS
        </a>
    </nav>
    <script>
        async function testAIConnection() {
            const btn = document.getElementById('test_btn');
            const resultDiv = document.getElementById('test_result');
            const provider = document.querySelector('select[name="ai_provider"]').value;
            const apiKey = document.getElementById('ai_api_key').value;
            const model = document.getElementById('ai_model').value;

            if (!apiKey) {
                alert("Please enter an API Key to test.");
                return;
            }

            btn.classList.add('loading');
            btn.disabled = true;
            resultDiv.classList.add('hidden');

            try {
                // Use a relative path to the test AJAX endpoint
                const response = await fetch('../ajax/test_ai_connection.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ provider, api_key: apiKey, model })
                });

                const text = await response.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    throw new Error("Invalid server response. PHP might be outputting an error: " + text.substring(0, 100));
                }
                
                resultDiv.classList.remove('hidden', 'bg-green-100', 'text-green-700', 'bg-red-100', 'text-red-700');
                
                if (data.success) {
                    resultDiv.classList.add('bg-green-100', 'text-green-700');
                    resultDiv.innerHTML = `<i class="fas fa-check-circle mr-2"></i> ${data.message}<br><span class="opacity-70 font-normal">AI: ${data.ai_response}</span>`;
                } else {
                    resultDiv.classList.add('bg-red-100', 'text-red-700');
                    resultDiv.innerHTML = `<i class="fas fa-exclamation-triangle mr-2"></i> ERROR: ${data.error}`;
                }
            } catch (error) {
                console.error(error);
                resultDiv.classList.remove('hidden');
                resultDiv.classList.add('bg-red-100', 'text-red-700');
                resultDiv.textContent = "Error: " + error.message;
            } finally {
                btn.classList.remove('loading');
                btn.disabled = false;
            }
        }

        // Dynamic Model Dropdown logic
        const providerSelect = document.querySelector('select[name="ai_provider"]');
        const modelSelect = document.getElementById('ai_model');
        const savedModel = "<?= htmlspecialchars($ai['ai_model'] ?? '') ?>";

        const modelOptions = {
            'openai': [
                { id: 'gpt-4o', name: 'GPT-4o (High Performance)' },
                { id: 'gpt-4o-mini', name: 'GPT-4o Mini (Fast & Cheap)' },
                { id: 'o1-preview', name: 'OpenAI o1 (Advanced Reasoning)' }
            ],
            'grok': [
                { id: 'grok-2-1212', name: 'Grok-2 (Latest)' },
                { id: 'grok-2-vision-1212', name: 'Grok-2 Vision' },
                { id: 'grok-beta', name: 'Grok Beta' }
            ],
            'groq': [
                { id: 'llama-3.3-70b-versatile', name: 'Llama 3.3 70B (Recommended)' },
                { id: 'llama-3.1-70b-versatile', name: 'Llama 3.1 70B' },
                { id: 'mixtral-8x7b-32768', name: 'Mixtral 8x7B' },
                { id: 'gemma2-9b-it', name: 'Gemma 2 9B' }
            ],
            'openrouter': [
                { id: 'google/gemini-2.0-flash-001', name: 'Gemini 2.0 Flash' },
                { id: 'anthropic/claude-3.5-sonnet', name: 'Claude 3.5 Sonnet' },
                { id: 'meta-llama/llama-3.1-8b-instruct:free', name: 'Llama 3.1 8B (Free)' },
                { id: 'deepseek/deepseek-r1:free', name: 'DeepSeek R1 (Free)' }
            ],
            'deepseek': [
                { id: 'deepseek-chat', name: 'DeepSeek Chat (V3)' },
                { id: 'deepseek-reasoner', name: 'DeepSeek Reasoner (R1)' }
            ],
            'huggingface': [
                { id: 'meta-llama/Llama-3.2-3B-Instruct', name: 'Llama 3.2 3B' },
                { id: 'mistralai/Mistral-7B-v0.1', name: 'Mistral 7B' }
            ]
        };

        function updateModelOptions(provider, selected = null) {
            modelSelect.innerHTML = '';
            const options = modelOptions[provider] || [];
            
            if (options.length === 0) {
                const opt = document.createElement('option');
                opt.value = selected || '';
                opt.textContent = selected || 'Custom/Manual';
                modelSelect.appendChild(opt);
                return;
            }

            options.forEach(opt => {
                const o = document.createElement('option');
                o.value = opt.id;
                o.textContent = opt.name;
                if (opt.id === selected) o.selected = true;
                modelSelect.appendChild(o);
            });
            
            // If the saved model isn't in the list, add it as a manual entry
            if (selected && !options.find(o => o.id === selected)) {
                const o = document.createElement('option');
                o.value = selected;
                o.textContent = selected + ' (Saved)';
                o.selected = true;
                modelSelect.appendChild(o);
            }
        }

        providerSelect.addEventListener('change', function() {
            updateModelOptions(this.value);
        });

        // Initialize on load
        updateModelOptions(providerSelect.value, savedModel);
    </script>
    <?php include __DIR__ . '/../includes/mobile_nav.php'; ?>
</body>
</html>
