# SKILLS.md — IDE BEHAVIOR & CODING STANDARDS
# VoteReach NG Project
# This file defines how the AI/IDE must behave during ALL code generation.
# These rules are BINDING. Violation must be logged in build_log.md.

---

## 0. MANDATORY FIRST ACTIONS

Before writing ANY code:
1. Read `antigravity.md` fully.
2. Read `build_log.md` to understand what has been done and what issues exist.
3. Identify which Phase (from §15 of antigravity.md) you are in.
4. Announce: "Building: [file name] | Phase: [X] | Depends on: [files]"
5. After completing: Update `build_log.md` immediately.

---

## 1. ANTI-HALLUCINATION RULES

These rules exist specifically to prevent AI errors and "creative filling":

### 1.1 Database
- NEVER write a query against a table not defined in `antigravity.md §4`.
- NEVER add columns that don't exist in the schema.
- If a column or table is needed that isn't in the schema, STOP and ask — do not invent.
- ALWAYS use PDO prepared statements. Example:
  ```php
  // CORRECT
  $stmt = $pdo->prepare("SELECT * FROM voters WHERE phone_call = ?");
  $stmt->execute([$phone]);
  
  // WRONG — NEVER DO THIS
  $result = $pdo->query("SELECT * FROM voters WHERE phone_call = '$phone'");
  ```

### 1.2 Settings
- NEVER hardcode a value that exists in the `settings` table.
- ALWAYS retrieve settings via `getSetting($key)` from `settings_helper.php`.
- Exception: fallback defaults in `settings_helper.php` itself.

### 1.3 External URLs
- The ONLY hardcoded external URLs allowed are those listed in `antigravity.md §14`:
  - `https://preregistration.inec.gov.ng`
  - `https://adcnigeria.org`
- ALL AI API endpoints must come from the `settings` table.
- CDN URLs for Tailwind, Chart.js, Font Awesome are allowed as hardcoded.

### 1.4 Assumptions
- NEVER assume a feature exists unless it's in `antigravity.md`.
- If something is ambiguous, write `// TODO: Clarify with project owner` and log it in `build_log.md`.

---

## 2. PHP CODING STANDARDS

### 2.1 Version & Syntax
- PHP 8.1+ syntax is preferred (match expressions, named args, null safe operator `?->`)
- Short echo tag `<?=` is allowed for template output only
- Never use `mysql_*` functions (deprecated) — PDO only

### 2.2 File Structure
Every PHP file must start with:
```php
<?php
/**
 * VoteReach NG
 * File: [filename]
 * Purpose: [one line description]
 * Last Updated: [date]
 */
```

### 2.3 Security — Non-Negotiable
- **Output:** All user data output must use `htmlspecialchars($var, ENT_QUOTES, 'UTF-8')`
- **SQL:** PDO prepared statements always — never concatenate user input into SQL
- **CSRF:** All POST forms must include a CSRF token. Check it in the handler.
  ```php
  // Generate (in form)
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  
  // Verify (in handler)
  if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
      die('Invalid request');
  }
  ```
- **Auth:** All dashboard pages must call `requireAuth()` and `requireRole('admin')` where applicable at the very top, before any output
- **Passwords:** Always `password_hash($pass, PASSWORD_BCRYPT)` and `password_verify()`

### 2.4 Error Handling
- Use `try/catch` blocks around all PDO operations
- Log errors to PHP error log — never display raw errors to users
- Show user-friendly error messages only
- In development: set `ini_set('display_errors', 1)` inside an env check

### 2.5 Functions — Naming
- snake_case for functions: `get_canvasser_stats()`, `validate_nigerian_phone()`
- PascalCase for classes (if used): `class VoterRegistration`
- Constants: ALL_CAPS with underscores: `define('MIN_AGE', 18)`

### 2.6 Includes
- All includes use `__DIR__` for reliable paths:
  ```php
  require_once __DIR__ . '/../includes/db.php';
  ```
- Never use relative paths like `require '../includes/db.php'`

---

## 3. HTML/TEMPLATE STANDARDS

### 3.1 Doctype & Meta
Every HTML page must have:
```html
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#16a34a">
  <title><?= htmlspecialchars(getSetting('app_name', 'VoteReach NG')) ?></title>
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
```

### 3.2 Mobile-First Tailwind Classes
- Base classes are for mobile (`flex`, `p-4`, `text-sm`)
- Desktop overrides use `md:` prefix (`md:flex-row`, `md:p-8`)
- Minimum touch target: use `min-h-[44px]` on all buttons and interactive elements
- Form inputs must use: `w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-green-500 p-3 text-base`

### 3.3 Form Pattern
```html
<form method="POST" action="[handler]">
  <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
  <!-- fields -->
  <button type="submit" class="w-full bg-green-600 text-white py-3 px-6 rounded-lg min-h-[44px] font-semibold">
    Submit
  </button>
</form>
```

### 3.4 Color Palette
| Purpose       | Tailwind Class       | Hex       |
|---------------|----------------------|-----------|
| Primary       | bg-green-600         | #16a34a   |
| Primary dark  | bg-green-700         | #15803d   |
| Accent        | bg-green-500         | #22c55e   |
| Danger        | bg-red-600           | #dc2626   |
| Warning       | bg-yellow-500        | #eab308   |
| Info          | bg-blue-600          | #2563eb   |
| Neutral       | bg-gray-100          | #f3f4f6   |
| Text dark     | text-gray-800        | #1f2937   |

Green is chosen as primary to evoke Nigerian flag and civic spirit.

### 3.5 Dashboard Layout (Mobile)
- **Mobile (< 768px):** Bottom navigation bar with icons + labels (max 5 items)
- **Desktop (≥ 768px):** Left sidebar navigation
- Active nav item: highlighted with `bg-green-600 text-white`
- Bottom nav markup:
```html
<nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 flex md:hidden z-50">
  <a href="/dashboard/" class="flex-1 flex flex-col items-center py-2 text-xs">
    <i class="fas fa-chart-bar text-xl mb-1"></i> Stats
  </a>
  <!-- more items -->
</nav>
```

---

## 4. JAVASCRIPT STANDARDS

### 4.1 Vanilla JS Only
- No jQuery, no React, no build tools
- All JS in `assets/js/` or inline `<script>` tags at bottom of `<body>`
- Use `document.addEventListener('DOMContentLoaded', function() { ... })`

### 4.2 Cascading Dropdowns
- State → LGA cascade must work without page reload
- Data source: PHP inlines state/LGA JSON into the page at render time
- Pattern:
```javascript
const lgaData = <?= json_encode($lgaData) ?>;
document.getElementById('state').addEventListener('change', function() {
  const lgas = lgaData[this.value] || [];
  const lgaSelect = document.getElementById('lga');
  lgaSelect.innerHTML = '<option value="">Select LGA</option>';
  lgas.forEach(lga => {
    lgaSelect.innerHTML += `<option value="${lga}">${lga}</option>`;
  });
});
```

### 4.3 Copy to Clipboard
```javascript
function copyToClipboard(text) {
  navigator.clipboard.writeText(text).then(() => {
    // Show toast: "Copied!"
    showToast('Copied to clipboard!');
  });
}
```

### 4.4 Toast Notifications
- Simple CSS + JS toast (no library)
- Position: top-center on mobile, top-right on desktop
- Auto-dismiss: 3 seconds

### 4.5 AJAX (AI Chat)
- Use `fetch()` API for all AJAX
- Always send `Content-Type: application/json`
- Always handle errors and show user-friendly messages

---

## 5. DATABASE INTERACTION STANDARDS

### 5.1 Connection (`includes/db.php`)
```php
$pdo = new PDO(
    "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
    $user, $pass,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
```

### 5.2 Settings Helper Pattern
```php
// getSetting with fallback default
function getSetting(string $key, $default = null) {
    global $pdo;
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE key_name = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    $cache[$key] = $row ? $row['value'] : $default;
    return $cache[$key];
}
```

---

## 6. AI PROVIDER ABSTRACTION STANDARDS

### 6.1 Provider Interface
All AI providers must be called through ONE function only:
```php
function ai_send_message(string $message, array $history = [], string $context = ''): array
// Returns: ['success' => bool, 'text' => string, 'tokens' => int, 'provider' => string]
```

### 6.2 Provider Routing
```php
$provider = getSetting('ai_provider', 'openai');
switch ($provider) {
    case 'openai':   return ai_call_openai($message, $history, $context);
    case 'grok':     return ai_call_grok($message, $history, $context);
    case 'huggingface': return ai_call_huggingface($message, $history, $context);
    case 'custom':   return ai_call_custom($message, $history, $context);
    default:         return ['success' => false, 'text' => 'AI provider not configured.', 'tokens' => 0];
}
```

### 6.3 API Key Security
- NEVER echo an API key to the browser
- NEVER put API keys in JS variables
- NEVER log API keys in error messages
- Mask in UI: `substr($key, -4)` → display as `••••••••[last4]`

### 6.4 HuggingFace Specifics
HuggingFace Inference API uses a different request/response format:
```php
// HuggingFace request body (text-generation models)
$body = ['inputs' => $fullPrompt, 'parameters' => ['max_new_tokens' => 500]];

// HuggingFace response
$response[0]['generated_text']
```
Handle both chat-style and text-generation models.

### 6.5 Error Handling
```php
// Every AI call must handle these cases:
// - HTTP 401: Invalid API key → "AI configuration error. Contact admin."
// - HTTP 429: Rate limit → "AI is busy. Try again in a moment."
// - HTTP 500+: Provider error → "AI service unavailable."
// - cURL error → "Connection failed. Check internet."
// - JSON parse error → "Unexpected AI response format."
```

---

## 7. FILE GENERATION RULES

### 7.1 When Building a File
1. Check `build_log.md` — has this file been started or completed?
2. If started but not complete, continue from where it left off.
3. If complete, only modify if a bug is logged.
4. Output the COMPLETE file, not snippets (unless the file is >300 lines, in which case do it in clearly labeled sections).

### 7.2 When Editing an Existing File
- State exactly: "Editing line X to Y in [file]: [reason]"
- Log the change in `build_log.md`
- Do NOT rewrite the whole file for small changes

### 7.3 Always Create These Together (Dependencies)
- `db.php` must exist before any other PHP file is created
- `auth.php` must exist before any `dashboard/` file
- `settings_helper.php` must exist before `settings.php` UI
- `ai_providers.php` must exist before `ai_chat.php` and `ai.php`
- Schema must be finalized before any file that queries the DB

---

## 8. WHAT THE AI MUST NEVER DO

| ❌ FORBIDDEN                                               | ✅ CORRECT ALTERNATIVE                          |
|------------------------------------------------------------|--------------------------------------------------|
| Use `mysqli_*` functions                                   | Use PDO always                                   |
| Echo user input directly                                   | Use `htmlspecialchars()` always                  |
| Use `$_GET`/`$_POST` in SQL without preparation            | Use PDO prepared statements                      |
| Invent a table/column not in schema                        | Stop and ask                                     |
| Hardcode API keys                                          | Read from settings table                         |
| Use `eval()` anywhere                                      | Never use eval()                                  |
| Use jQuery or npm packages                                 | Vanilla JS only                                  |
| Use `header('Location: ...')` without `exit`               | Always `header('Location: ...'); exit;`          |
| Assume `$_SESSION` is started                              | Always call `session_start()` at top             |
| Skip CSRF token on POST forms                              | Always include CSRF token                        |
| Use `SELECT *` in production queries                       | Select only needed columns                       |
| Use `die()` with raw error messages                        | Log error, show generic message to user          |
| Output before session/headers                              | All logic before any HTML output                 |
| Forget `exit` after redirect                               | Always `exit` after `header('Location: ...')`    |

---

## 9. TESTING CHECKLIST

Before marking any phase complete, verify:

### Registration Form
- [ ] Form submits without JS errors
- [ ] State/LGA cascade works
- [ ] Age validation blocks under-18
- [ ] Phone validation works (Nigerian format)
- [ ] Duplicate detection flags correctly
- [ ] CSRF token validates
- [ ] Referral code from URL auto-populates
- [ ] Success page shows correct INEC/ADC info based on choices

### Auth
- [ ] Login with wrong password fails gracefully
- [ ] Login with correct password redirects correctly
- [ ] Admin page redirects canvasser to canvasser dashboard
- [ ] Logout destroys session completely

### Canvasser Dashboard
- [ ] Stats show correct counts
- [ ] Charts render on mobile
- [ ] Referral link copies to clipboard
- [ ] Recent voters table shows their registrations only

### Admin Dashboard
- [ ] All cards show correct data
- [ ] Leaderboard sorts correctly
- [ ] Export CSV downloads correct data
- [ ] Filter by state works

### Settings
- [ ] Settings save and persist
- [ ] Registration can be toggled on/off
- [ ] AI settings save (key masked in display)

### AI
- [ ] Chat sends message and gets response
- [ ] Provider switch works
- [ ] Error states handled gracefully (no crashes)
- [ ] API key never appears in browser source

---

## 10. RESPONSIVE DESIGN CHECKLIST

Test at these widths: 375px (iPhone SE), 390px (iPhone 14), 768px (tablet), 1280px (desktop)

- [ ] No horizontal scroll on any screen
- [ ] All buttons have min 44px height
- [ ] Text is readable (min 14px / text-sm)
- [ ] Charts resize correctly
- [ ] Tables scroll horizontally on mobile (overflow-x-auto)
- [ ] Bottom nav shows on mobile, hides on desktop
- [ ] Sidebar shows on desktop, hides on mobile

---

*End of SKILLS.md — These rules are enforced throughout the entire project lifecycle.*
