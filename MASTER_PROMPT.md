# VOTEREACH NG — ONE PROMPT BUILDS ALL
# Paste this entire prompt into Google Antigravity IDE to begin the build.
# This prompt is self-contained and references the three documentation files.
# Version: 1.0.0 | Date: 2026-03-09

---

## MASTER BUILD PROMPT

```
You are building a complete PHP web application called **VoteReach NG** — a mobile-first 
voter registration and canvasser management platform for Nigeria.

Three documentation files govern this entire project. You MUST read all three before 
writing a single line of code, and you MUST re-read them whenever resuming work:

- `antigravity.md` — Full project specification (business logic, schema, features)
- `skills.md` — Coding standards, anti-hallucination rules, forbidden patterns
- `build_log.md` — Progress tracker, bug log, open questions, session history

---

## YOUR CORE MANDATE

Build the VoteReach NG web application exactly as specified in `antigravity.md`. 
Do not add features not listed. Do not skip features that are listed.
Do not guess — if something is unclear, check the documentation files first, 
then ask if still unclear.

After every file you complete, update `build_log.md`.

---

## WHAT YOU ARE BUILDING

A PHP + MySQL web application with:

1. **Public Voter Registration Form** (mobile-first, 3-step wizard)
   - Collects: Full Name, DOB (18+ validation), Gender, State, LGA, Ward, 
     Intended Polling Unit, Call Number, WhatsApp Number, Email
   - Optional: INEC pre-registration opt-in, ADC membership opt-in
   - Referral code captured from URL (?ref=CODE) or manual input
   - Duplicate detection (by phone + name/DOB), CSRF protection
   - Success page with INEC link, ADC info, WhatsApp share button

2. **Canvasser Account System**
   - Login/logout with PHP sessions
   - Auto-generated state-coded referral codes (e.g., LA7X3K2M for Lagos)
   - Shareable referral link with clipboard copy

3. **Canvasser Dashboard**
   - Stats cards: today / week / month / all-time registrations
   - INEC opt-ins, ADC opt-ins, personal rank among all canvassers
   - Bar chart: registrations per day (last 30 days) — Chart.js
   - Pie chart: INEC vs ADC vs both vs neither
   - Recent 10 voter registrations they captured
   - Rewards/badges display

4. **Admin Dashboard** (role: admin, superadmin)
   - Overview cards: total voters, verified/pending/duplicate/flagged counts, 
     active canvassers, states with activity, today/week/month registrations
   - Canvasser leaderboard: sortable by total, month, week, today
   - Line chart: daily registrations over 90 days
   - Bar chart: registrations per state
   - Top 10 canvassers bar chart
   - Full voter records table: searchable, filterable, paginated
   - Voter row actions: view details, edit status, add note, flag
   - CSV export: all voters, filtered voters, canvasser stats

5. **Admin Canvasser Management** (`/dashboard/canvassers.php`)
   - All canvassers stats table with sorting
   - Actions per canvasser: view full stats, award reward, deactivate
   - Create new canvasser accounts

6. **Global Settings Panel** (`/dashboard/settings.php`)
   - Categories: App Settings, Registration Settings, Canvasser Settings, 
     AI Settings, Notification/SMTP Settings
   - All 30+ settings from antigravity.md §9 must be configurable
   - AI API keys masked in display (show only last 4 chars)
   - Toggle registration open/off globally

7. **AI Integration** (4 providers: OpenAI, Grok, HuggingFace, Custom)
   - All AI API calls go through server-side PHP only (never expose keys to JS)
   - Abstraction layer in `includes/ai_providers.php`
   - Chat endpoint: `api/ai_chat.php` (POST, returns JSON)
   
   Feature A — Canvassing Guide Chat:
   - Chat widget on canvasser dashboard
   - System prompt: VoteCoach persona, Nigerian context, Pidgin-friendly
   - Pre-loaded with canvasser's state and stats as context
   
   Feature B — Voter Data Analysis (Admin):
   - Analyze registration patterns by state/canvasser
   - Predictions on which states will hit targets
   - Identify suspicious canvasser patterns
   
   Feature C — Canvasser Performance Insights (Admin):
   - AI rates canvasser quality
   - Identifies outliers
   - Recommends reward recipients

---

## BUILD ORDER — FOLLOW THIS EXACTLY

### PHASE 1 — FOUNDATION (Build these first, in this order)
1. `install/schema.sql` — Complete MySQL schema for all 7 tables: voters, users, states, settings, ai_conversations, canvasser_rewards, activity_log
2. `install/setup.php` — One-time DB setup wizard (creates tables + seeds states + creates superadmin)
3. `includes/db.php` — PDO connection with proper error mode and utf8mb4 charset
4. `includes/auth.php` — Functions: requireAuth(), requireRole(), isAdmin(), getCurrentUser(), generateReferralCode()
5. `includes/functions.php` — Functions: validateNigerianPhone(), calculateAge(), sanitizeInput(), logActivity(), generateCSRF(), verifyCSRF(), paginate(), maskApiKey()
6. `includes/settings_helper.php` — Functions: getSetting(), setSetting(), getSettingsByCategory(), seedDefaultSettings()
7. `data/states.php` — PHP array of all 36 Nigerian states + FCT with id, name, code
8. `data/lgas.php` — PHP array of LGAs keyed by state id (all 36 states + FCT)
9. `.htaccess` — Apache rewrites, block direct folder access, force HTTPS, security headers

### PHASE 2 — VOTER REGISTRATION
10. `index.php` — Public landing page + 3-step registration wizard with cascading dropdowns
11. `register.php` — POST handler: validate, duplicate check, insert voter, log activity
12. `assets/js/form.js` — Cascading State→LGA dropdowns, step navigation, phone validation, age check
13. `thanks.php` — Success page with INEC link, ADC info, WhatsApp share

### PHASE 3 — AUTHENTICATION
14. `login.php` — Login form + POST handler (role-based redirect: admin→admin.php, canvasser→index.php)
15. `logout.php` — Session destroy + redirect

### PHASE 4 — CANVASSER DASHBOARD
16. `dashboard/index.php` — Canvasser stats, charts, referral link, recent voters, rewards

### PHASE 5 — ADMIN DASHBOARD
17. `dashboard/admin.php` — Admin overview with all cards and charts
18. `dashboard/canvassers.php` — Canvasser management table + create + reward + deactivate
19. `dashboard/voters.php` — Voter records table with search/filter/pagination
20. `api/stats.php` — JSON endpoint for Chart.js data
21. `api/export_csv.php` — CSV download endpoint

### PHASE 6 — SETTINGS
22. `dashboard/settings.php` — All settings categories with save handlers

### PHASE 7 — AI
23. `includes/ai_providers.php` — ai_send_message() with OpenAI, Grok, HuggingFace, Custom routing
24. `api/ai_chat.php` — POST endpoint: receives message, calls ai_send_message(), saves to DB, returns JSON
25. `dashboard/ai.php` — AI chat UI for canvassers + AI analysis UI for admins
26. `assets/js/ai_chat.js` — Chat widget: send message, display response, loading state, error handling

### PHASE 8 — POLISH
27. `dashboard/rewards.php` — Award management UI
28. `dashboard/activity_log.php` — Activity log viewer (admin only)
29. `assets/css/app.css` — Custom CSS overrides (toasts, custom scrollbar, loading spinner)
30. `README.md` — Setup and deployment instructions

---

## STRICT RULES (from skills.md — enforced at all times)

**Security (non-negotiable):**
- All SQL: PDO prepared statements ONLY, never string concatenation
- All output: htmlspecialchars($var, ENT_QUOTES, 'UTF-8') always
- All POST forms: CSRF token required and verified
- All dashboard pages: requireAuth() at the very top
- Passwords: password_hash() with PASSWORD_BCRYPT always
- API keys: never in frontend JS, never in logs, always masked in UI
- session_start() at top of every PHP file that uses sessions
- header('Location: ...') always followed by exit

**Code Quality:**
- PHP 8.1+ syntax
- require_once with __DIR__ paths always
- try/catch around all PDO operations
- User-friendly error messages only (log raw errors to PHP error_log)
- No Composer, no npm, no build tools — CDN only

**Mobile-First UI:**
- All Tailwind base classes target 375px mobile
- Desktop enhancements use md: prefix
- All buttons minimum min-h-[44px]
- Bottom nav bar on mobile (fixed bottom), sidebar on desktop (md:flex)
- Tables wrapped in overflow-x-auto on mobile
- Charts: width 100%, responsive: true in Chart.js config

**Green Color Theme:**
- Primary: bg-green-600 / #16a34a (Nigerian flag inspired)
- All interactive elements use green focus rings: focus:ring-green-500

---

## DATABASE SCHEMA SUMMARY (implement exactly as specified)

**voters** — id, full_name, date_of_birth, gender, state_id, lga, ward, 
  intended_polling_unit, phone_call, phone_whatsapp, email, register_inec, 
  register_adc, canvasser_id, referral_code, ip_address, user_agent, status 
  (pending/verified/duplicate/flagged), notes, created_at, updated_at

**users** — id, full_name, email, phone, password_hash, role 
  (canvasser/admin/superadmin), state_id, referral_code (unique), is_active, 
  profile_photo, created_at, last_login

**states** — id (tinyint), name, code (3-char)

**settings** — key_name (PK), value, category, description, updated_at, updated_by

**ai_conversations** — id, user_id, provider, model, role (user/assistant), 
  message, tokens_used, created_at

**canvasser_rewards** — id, canvasser_id, reward_type, description, amount, 
  awarded_by, created_at

**activity_log** — id, user_id, action, detail (JSON), ip_address, created_at

---

## AI INTEGRATION SPECIFICS

**OpenAI:** POST https://api.openai.com/v1/chat/completions
  - Format: {"model": "[from settings]", "messages": [...], "max_tokens": [...]}
  - Auth: Authorization: Bearer [api_key]
  - Response: choices[0].message.content

**Grok (xAI):** POST https://api.x.ai/v1/chat/completions
  - Same format as OpenAI (OpenAI-compatible API)
  - Auth: Authorization: Bearer [grok_api_key]

**HuggingFace:** POST https://api-inference.huggingface.co/models/[model_id]
  - Format: {"inputs": "[prompt]", "parameters": {"max_new_tokens": 500}}
  - Auth: Authorization: Bearer [huggingface_api_key]
  - Response: [0].generated_text

**Custom:** POST [custom_ai_endpoint]
  - Try OpenAI-compatible format first
  - Auth: Authorization: Bearer [custom_ai_key]
  - Extra headers from settings (JSON parsed)

**Default AI system prompt (VoteCoach):**
"You are VoteCoach, an AI assistant helping Nigerian voter registration canvassers. 
Guide canvassers on approaching first-time voters, explain the INEC online 
pre-registration portal (preregistration.inec.gov.ng) step by step, explain ADC 
(African Democratic Congress) positively when asked, handle common objections 
with facts and motivation. Speak simply. You may use Nigerian Pidgin English 
when appropriate. Context: Canvasser is in {STATE}. They have registered 
{COUNT} voters this month."

---

## NIGERIAN GEOGRAPHIC DATA

Seed the `states` table with all 36 states + FCT:
Abia, Adamawa, Akwa Ibom, Anambra, Bauchi, Bayelsa, Benue, Borno, Cross River, 
Delta, Ebonyi, Edo, Ekiti, Enugu, FCT (Abuja), Gombe, Imo, Jigawa, Kaduna, 
Kano, Katsina, Kebbi, Kogi, Kwara, Lagos, Nasarawa, Niger, Ogun, Ondo, Osun, 
Oyo, Plateau, Rivers, Sokoto, Taraba, Yobe, Zamfara

Referral code prefix examples:
- Lagos → LA (e.g., LA7X3K2M)
- Abuja/FCT → FC (e.g., FC9A1B3N)
- Rivers → RV (e.g., RV4M7P2Q)

Nigerian phone validation regex: /^(\+?234|0)(7[0-9]|8[0-9]|9[0-9])[0-9]{8}$/

---

## DEFAULT SETTINGS TO SEED ON INSTALL

Seed these into the `settings` table during setup.php:

app_name = "VoteReach NG"
app_tagline = "Register. Vote. Change Nigeria."
primary_color = "#16a34a"
registration_open = "1"
min_age = "18"
require_email = "0"
enable_adc = "1"
enable_inec = "1"
duplicate_block = "0"
referral_required = "0"
canvasser_self_register = "0"
canvasser_daily_target = "10"
canvasser_monthly_target = "200"
reward_threshold = "100"
ai_enabled = "1"
ai_provider = "openai"
ai_model = "gpt-4o-mini"
ai_max_tokens = "800"
ai_temperature = "0.7"
grok_model = "grok-3"
huggingface_endpoint = "https://api-inference.huggingface.co/models/"

---

## OUT OF SCOPE — DO NOT BUILD

- No React/Vue/Angular
- No Composer packages  
- No payment processing
- No SMS integration
- No WebSockets/real-time features
- No native mobile app
- No multi-language translations

---

## START COMMAND

Begin with Phase 1, File 1: `install/schema.sql`

Before writing it:
1. Read `antigravity.md` (focus on §4 Database Schema)
2. Read `skills.md` (focus on §5 Database Interaction Standards)
3. Read `build_log.md` (check if schema.sql already started)
4. Announce: "Building: install/schema.sql | Phase: 1 | Foundation"
5. Write the complete schema
6. Update build_log.md with ✅ DONE for schema.sql

Then proceed to setup.php, then db.php, and so on in exact phase order.

Do not skip files. Do not merge files. Do not build Phase 2 before Phase 1 is complete.

When you finish all 30 files, announce: "✅ VoteReach NG — All phases complete." 
and add a final summary to build_log.md.
```

---

## HOW TO USE THIS PROMPT IN GOOGLE ANTIGRAVITY

1. Create a new project in Google Antigravity IDE.
2. Create three files manually (or let AI create them from earlier work):
   - `antigravity.md` (copy from the antigravity.md file)
   - `skills.md` (copy from the skills.md file)
   - `build_log.md` (copy from the build_log.md file)
3. Open a new AI chat in Antigravity.
4. Paste the entire content between the triple backticks above as your first message.
5. The AI will begin building from Phase 1, File 1.
6. If the session times out or you need to resume:
   - Start a new chat
   - Paste the prompt again
   - The AI will read build_log.md to know where to resume

## TIPS FOR SUCCESS

- **If the AI gets confused:** Tell it "Re-read antigravity.md and build_log.md before continuing."
- **If the AI invents a feature:** Tell it "That feature is not in antigravity.md. Remove it and follow the spec."
- **If the AI skips a security rule:** Tell it "Re-read skills.md §8 Forbidden Patterns and correct this."
- **If a bug appears:** Add it to the Bug Tracker section of build_log.md with status ❌ ERROR.
- **Always keep all 3 doc files open** in Antigravity's file panel so the AI can reference them.
- **One phase at a time** — don't rush the AI into Phase 3 before Phase 1 is solid.

---

*VoteReach NG — Register. Vote. Change Nigeria.*
*Prompt Version 1.0.0 | Project Owner: Joel / Bluedots Technologies*
