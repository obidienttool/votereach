/**
 * VoteReach NG
 * File: assets/js/ai_chat.js
 * Purpose: Frontend logic for AI Coach chat
 * Last Updated: 2026-03-09
 */

const chatForm = document.getElementById('chatForm');
const chatInput = document.getElementById('chatInput');
const chatWindow = document.getElementById('chat-window');
const loadingIndicator = document.getElementById('loading-indicator');

document.addEventListener('DOMContentLoaded', () => {
    scrollToBottom();
});

function scrollToBottom() {
    chatWindow.scrollTop = chatWindow.scrollHeight;
}

function appendMessage(message, isUser = false) {
    const div = document.createElement('div');
    div.className = isUser ? 'flex items-start justify-end' : 'flex items-start';
    
    if (isUser) {
        div.innerHTML = `
            <div class="bg-green-600 text-white p-4 rounded-2xl rounded-tr-none shadow-md shadow-green-100 max-w-[85%]">
                <p class="text-sm">${escapeHtml(message)}</p>
            </div>
        `;
    } else {
        div.innerHTML = `
            <div class="w-8 h-8 bg-gray-200 rounded-full flex items-center justify-center text-gray-500 shrink-0 mr-3">
                <i class="fas fa-robot text-xs"></i>
            </div>
            <div class="bg-white border border-gray-200 p-4 rounded-2xl rounded-tl-none shadow-sm max-w-[85%]">
                <p class="text-sm">${message.replace(/\n/g, '<br>')}</p>
            </div>
        `;
    }
    
    chatWindow.insertBefore(div, loadingIndicator);
    scrollToBottom();
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

async function sendToAI(message) {
    if (!message.trim()) return;

    // Add user message to UI
    appendMessage(message, true);
    chatInput.value = '';
    
    // Show loader
    loadingIndicator.classList.remove('hidden');
    scrollToBottom();

    try {
        const response = await fetch('../ajax/ai_chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: message })
        });
        
        const data = await response.json();
        
        loadingIndicator.classList.add('hidden');

        if (data.error) {
            appendMessage(`Error: ${data.error}`);
        } else {
            appendMessage(data.response);
        }
    } catch (err) {
        loadingIndicator.classList.add('hidden');
        appendMessage("Sorry, I encountered an error connecting to the server.");
    }
}

chatForm.addEventListener('submit', (e) => {
    e.preventDefault();
    sendToAI(chatInput.value);
});

function sendSuggested(text) {
    sendToAI(text);
}
