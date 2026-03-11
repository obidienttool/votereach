# ANTIGRAVITY PROJECT SPECIFICATION
# Permanent Voters Card (PVC) & Political Party Registration Web App
# Version: 1.0.0 | Last Updated: 2026-03-09
# Project Codename: VOTEREACH-NG

---

## ⚠️ CRITICAL RULES FOR THE AI/IDE
1. **DO NOT** assume, hallucinate, or fill gaps with guesses — ask if unclear.
2. **DO NOT** skip steps or mark them complete without executing them.
3. **ALWAYS** update `build_log.md` after every action taken.
4. **ALWAYS** re-read this file before resuming after any pause.
5. **NEVER** change the database schema without logging it in `build_log.md`.
6. **NEVER** override `skills.md` rules — they are binding IDE behavior.
7. If a conflict exists between this file and `skills.md`, `skills.md` wins on code style; this file wins on business logic.

---

## 1. PROJECT OVERVIEW

**App Name:** VoteReach NG  
**Type:** Mobile-first PHP Web Application  
**Primary Purpose:** Capture prospective first-time voter data in Nigeria for future contact, guide them through INEC pre-registration, and optionally register them with African Democratic Congress (ADC).
**Secondary Purpose:** Track, monitor, and reward canvassers doing the outreach work.  
**Target Users:** 
  - Unregistered first-time voters (Nigeria, 18+)
  - Canvassers (field agents per state)
  - Admins (national coordinators)

---

## 2. TECH STACK

| Layer        | Technology                          |
|--------------|-------------------------------------|
| Backend      | PHP 8.1+                            |
| Database     | MySQL 8.0+                          |
| Frontend     | HTML5 + Tailwind CSS (CDN)          |
| JS           | Vanilla JS (no heavy frameworks)    |
| AI Bridge    | PHP cURL to external AI APIs        |
| Auth         | PHP sessions + bcrypt passwords     |
| Export       | PHP CSV/Excel (no heavy libraries)  |
| Icons        | Font Awesome 6 (CDN)                |
| Charts       | Chart.js (CDN)                      |

**Deployment Target:** VPS (Apache or Nginx + PHP-FPM)  
**No Composer required** unless explicitly approved in build_log.md.  
**Mobile-first breakpoints:** Base styles target 375px wide. Desktop is enhancement only.

---

## 3. FOLDER STRUCTURE

```
votereach/
├── index.php                  # Landing page / voter registration form
├── register.php               # Voter registration POST handler
├── login.php                  # Canvasser/admin login
├── logout.php                 # Session destroy
├── dashboard/
│   ├── index.php              # Canvasser dashboard (stats, referral link)
│   ├── admin.php              # Admin full dashboard
│   ├── canvassers.php         # Admin: all canvassers stats table + export
│   ├── voters.php             # Admin: all voter records + export
│   ├── settings.php           # Admin: global settings panel
│   └── ai.php                 # Admin + Canvasser: AI assistant panel
├── api/
│   ├── ai_chat.php            # AI proxy endpoint (POST)
│   ├── export_csv.php         # CSV export endpoint
│   └── stats.php              # JSON stats endpoint (for Chart.js)
├── includes/
│   ├── db.php                 # PDO database connection
│   ├── auth.php               # Auth helpers (isLoggedIn, isAdmin, etc.)
│   ├── functions.php          # Utility functions
│   ├── ai_providers.php       # AI provider abstraction layer
│   └── settings_helper.php    # Global settings reader/writer
├── assets/
│   ├── css/
│   │   └── app.css            # Custom CSS overrides (minimal)
│   └── js/
│       ├── form.js            # Registration form UX (cascading dropdowns)
│       └── ai_chat.js         # AI chat widget JS
├── data/
│   ├── states.php             # Nigerian states array
│   ├── lgas.php               # LGAs per state
│   └── polling_units.php      # Polling units (placeholder — user can import CSV)
├── install/
│   ├── setup.php              # One-time DB setup wizard
│   └── schema.sql             # Full database schema
└── .htaccess                  # Apache rewrites + security headers
```

---

## 4. DATABASE SCHEMA

### Table: `voters`
| Column            | Type                  | Notes                                  |
|-------------------|-----------------------|----------------------------------------|
| id                | INT UNSIGNED AI PK    |                                        |
| full_name         | VARCHAR(150)          | Required                               |
| date_of_birth     | DATE                  | Required, must be 18+                  |
| gender            | ENUM('M','F','Other') | Required                               |
| state_id          | TINYINT UNSIGNED FK   | FK → states.id                         |
| lga               | VARCHAR(100)          | Local Government Area                  |
| ward              | VARCHAR(100)          | Ward within LGA                        |
| intended_polling_unit | VARCHAR(200)      | Free text or from dropdown             |
| phone_call        | VARCHAR(20)           | Required, Nigerian format              |
| phone_whatsapp    | VARCHAR(20)           | Optional, defaults to same as call     |
| email             | VARCHAR(150)          | Optional                               |
| register_inec     | TINYINT(1) DEFAULT 1  | Wants INEC pre-registration            |
| register_adc      | TINYINT(1) DEFAULT 0  | Wants ADC registration                 |
| canvasser_id      | INT UNSIGNED FK       | FK → users.id (the referral)           |
| referral_code     | VARCHAR(20)           | Denormalized for quick lookup          |
| ip_address        | VARCHAR(45)           | For fraud detection                    |
| user_agent        | TEXT                  | For fraud detection                    |
| status            | ENUM('pending','verified','duplicate','flagged') DEFAULT 'pending' | |
| notes             | TEXT NULL             | Admin notes                            |
| created_at        | TIMESTAMP DEFAULT NOW |                                        |
| updated_at        | TIMESTAMP ON UPDATE NOW |                                      |

### Table: `users` (Canvassers + Admins)
| Column            | Type                  | Notes                                  |
|-------------------|-----------------------|----------------------------------------|
| id                | INT UNSIGNED AI PK    |                                        |
| full_name         | VARCHAR(150)          | Required                               |
| email             | VARCHAR(150) UNIQUE   | Required                               |
| phone             | VARCHAR(20)           | Required                               |
| password_hash     | VARCHAR(255)          | bcrypt                                 |
| role              | ENUM('canvasser','admin','superadmin') DEFAULT 'canvasser' | |
| state_id          | TINYINT UNSIGNED FK   | FK → states.id (assigned territory)    |
| referral_code     | VARCHAR(20) UNIQUE    | Auto-generated on account creation     |
| is_active         | TINYINT(1) DEFAULT 1  | Can deactivate canvassers              |
| profile_photo     | VARCHAR(255) NULL     |                                        |
| created_at        | TIMESTAMP DEFAULT NOW |                                        |
| last_login        | TIMESTAMP NULL        |                                        |

### Table: `states`
| Column  | Type              | Notes                   |
|---------|-------------------|-------------------------|
| id      | TINYINT UNSIGNED  |                         |
| name    | VARCHAR(50)       | 36 states + FCT         |
| code    | CHAR(3)           | e.g., LAG, ABJ, RIV     |

### Table: `settings`
| Column      | Type         | Notes                                     |
|-------------|--------------|-------------------------------------------|
| key_name    | VARCHAR(100) PK |                                        |
| value       | TEXT         | JSON-encoded for complex values           |
| category    | VARCHAR(50)  | e.g., 'ai', 'app', 'registration', 'notifications' |
| description | TEXT         | Human-readable description of the setting |
| updated_at  | TIMESTAMP    |                                           |
| updated_by  | INT FK       | FK → users.id                             |

### Table: `ai_conversations`
| Column       | Type              | Notes                               |
|--------------|-------------------|-------------------------------------|
| id           | INT UNSIGNED AI PK|                                     |
| user_id      | INT UNSIGNED FK   | FK → users.id (canvasser or admin)  |
| provider     | VARCHAR(50)       | e.g., 'openai', 'grok', 'huggingface' |
| model        | VARCHAR(100)      |                                     |
| role         | ENUM('user','assistant') |                              |
| message      | TEXT              |                                     |
| tokens_used  | INT DEFAULT 0     |                                     |
| created_at   | TIMESTAMP DEFAULT NOW |                                 |

### Table: `canvasser_rewards`
| Column       | Type              | Notes                               |
|--------------|-------------------|-------------------------------------|
| id           | INT UNSIGNED AI PK|                                     |
| canvasser_id | INT UNSIGNED FK   |                                     |
| reward_type  | VARCHAR(100)      | e.g., 'bonus', 'badge', 'prize'     |
| description  | TEXT              |                                     |
| amount       | DECIMAL(10,2) NULL|                                     |
| awarded_by   | INT UNSIGNED FK   | FK → users.id (admin)               |
| created_at   | TIMESTAMP         |                                     |

### Table: `activity_log`
| Column      | Type              | Notes                               |
|-------------|-------------------|-------------------------------------|
| id          | INT UNSIGNED AI PK|                                     |
| user_id     | INT UNSIGNED FK   |                                     |
| action      | VARCHAR(100)      | e.g., 'voter_registered', 'login', 'settings_changed' |
| detail      | TEXT NULL         | JSON payload                        |
| ip_address  | VARCHAR(45)       |                                     |
| created_at  | TIMESTAMP         |                                     |

---

## 5. USER ROLES & PERMISSIONS

| Feature                           | Voter (Public) | Canvasser | Admin | Superadmin |
|-----------------------------------|:--------------:|:---------:|:-----:|:----------:|
| Submit voter registration form    | ✅             | ✅        | ✅    | ✅         |
| View own stats dashboard          | ❌             | ✅        | ✅    | ✅         |
| View AI canvassing guide          | ❌             | ✅        | ✅    | ✅         |
| View all canvassers' stats        | ❌             | ❌        | ✅    | ✅         |
| Export data (CSV)                 | ❌             | ❌        | ✅    | ✅         |
| Manage voter records              | ❌             | ❌        | ✅    | ✅         |
| Manage canvasser accounts         | ❌             | ❌        | ✅    | ✅         |
| Configure global settings         | ❌             | ❌        | ✅    | ✅         |
| Configure AI providers            | ❌             | ❌        | ✅    | ✅         |
| Award rewards                     | ❌             | ❌        | ✅    | ✅         |
| Delete records                    | ❌             | ❌        | ❌    | ✅         |
| Access activity log               | ❌             | ❌        | ✅    | ✅         |

---

## 6. REGISTRATION FORM SPECIFICATION

### Public URL: `/` or `/?ref=REFERRALCODE`
- Referral code in URL pre-populates canvasser field (hidden)
- Steps (mobile wizard — 3 steps):

**Step 1 — Personal Info**
- Full Name (text, required)
- Date of Birth (date picker, required, must be ≥18)
- Gender (radio: Male / Female / Prefer not to say)

**Step 2 — Location**
- State (dropdown from states table, required)
- LGA (dropdown, cascades from State, required)
- Ward (text input OR dropdown if data available)
- Intended Polling Unit (text input, optional)

**Step 3 — Contact & Preferences**
- Call Number (tel, required, Nigerian format validation)
- WhatsApp Number (tel, optional — checkbox "same as call number")
- Email (email, optional)
- Do you want INEC pre-registration guidance? (checkbox, default ON)
- Do you want to join ADC? (checkbox, default OFF)
- Referral code display (read-only if auto-filled, text input if empty)
- Submit button

### Form Validation Rules:
- DOB: Must result in age ≥ 18 years
- Phone: Must match Nigerian patterns: 07xx, 08xx, 09xx, +2347xx, etc.
- Duplicate detection: Same phone OR same (name + DOB) → flag as duplicate, don't block submission, just mark status='duplicate' in DB
- CSRF token required on all POST forms

---

## 7. CANVASSER DASHBOARD SPECIFICATION

### URL: `/dashboard/`
**Cards to display:**
- Total Registrations (all time)
- Registrations This Month
- Registrations This Week
- Registrations Today
- INEC Opt-ins (count)
- ADC Opt-ins (count)
- Rank among all canvassers (e.g., #3 of 24)
- Personal referral link (copyable with JS)

**Charts (Chart.js):**
- Bar chart: registrations per day for last 30 days
- Pie chart: INEC opt-in vs ADC opt-in vs both vs neither

**Recent Registrations Table:**
- Last 10 voters they registered
- Columns: Name, State, Date, Status, INEC, ADC

**Rewards Section:**
- List of any rewards/badges awarded

---

## 8. ADMIN DASHBOARD SPECIFICATION

### URL: `/dashboard/admin.php`

**Summary Cards:**
- Total Voters Registered (all time)
- Verified / Pending / Duplicate / Flagged counts
- Total Active Canvassers
- Total States with activity
- Registrations Today / This Week / This Month

**Canvasser Leaderboard:**
- Sortable table: Canvasser Name | State | Total | This Month | This Week | Today | ADC Opts | INEC Opts | Last Active | Actions
- Actions: View Full Stats | Award Reward | Deactivate

**Charts:**
- Line chart: total registrations over time (daily, 90 days)
- Bar chart: registrations per state
- Bar chart: top 10 canvassers by total registrations

**Voter Records Table:**
- Searchable, filterable by state/status/date/canvasser
- Columns: Name | DOB | State | Phone | INEC | ADC | Canvasser | Date | Status
- Row actions: View Details | Edit Status | Add Note | Flag

**Export Buttons:**
- Export All Voters (CSV)
- Export Filtered Voters (CSV)
- Export Canvasser Stats (CSV)

---

## 9. GLOBAL SETTINGS PANEL SPECIFICATION

### URL: `/dashboard/settings.php`
Settings are stored in the `settings` table as key-value pairs.

**Categories:**

### App Settings
| Key                  | Default        | Description                              |
|----------------------|----------------|------------------------------------------|
| app_name             | VoteReach NG   | Application title                        |
| app_tagline          | Register. Vote. Change. | Subtitle on public page         |
| app_logo_url         | (empty)        | URL to logo image                        |
| primary_color        | #16a34a        | Brand color (hex)                        |
| contact_email        | (empty)        | Admin contact shown on public form       |
| registration_open    | 1              | Toggle registration on/off globally      |
| registration_closed_message | (text) | Message shown when registration is off |

### Registration Settings
| Key                    | Default | Description                            |
|------------------------|---------|----------------------------------------|
| min_age                | 18      | Minimum age for registration           |
| require_email          | 0       | Make email required                    |
| require_ward           | 0       | Make ward required                     |
| enable_adc             | 1       | Show/hide ADC registration option      |
| enable_inec            | 1       | Show/hide INEC pre-reg option          |
| duplicate_block        | 0       | Block duplicate submissions (vs flag)  |
| referral_required      | 0       | Require canvasser referral code        |

### Canvasser Settings
| Key                        | Default | Description                        |
|----------------------------|---------|------------------------------------|
| canvasser_self_register    | 0       | Allow public canvasser sign-up     |
| canvasser_daily_target     | 10      | Daily target for leaderboard color |
| canvasser_monthly_target   | 200     | Monthly target for rewards         |
| reward_threshold           | 100     | Registrations to qualify for reward|

### AI Settings
| Key                  | Default    | Description                              |
|----------------------|------------|------------------------------------------|
| ai_enabled           | 1          | Enable/disable AI features globally      |
| ai_provider          | openai     | Active provider: openai, grok, huggingface, custom |
| ai_api_key           | (encrypted)| API key for selected provider            |
| ai_model             | (per provider) | Model name                           |
| ai_endpoint          | (empty)    | Custom endpoint URL (for custom/HF)      |
| ai_system_prompt     | (see §11)  | System prompt for canvassing AI          |
| ai_max_tokens        | 800        | Max tokens per response                  |
| ai_temperature       | 0.7        | Temperature (0.0 - 1.0)                 |
| grok_api_key         | (empty)    | Grok-specific API key                    |
| grok_model           | grok-3     | Grok model                               |
| huggingface_api_key  | (empty)    | HuggingFace API key                      |
| huggingface_model    | (empty)    | HF model ID (e.g., mistralai/Mistral-7B) |
| huggingface_endpoint | https://api-inference.huggingface.co/models/ | HF base URL |
| custom_ai_endpoint   | (empty)    | Fully custom API URL                     |
| custom_ai_key        | (empty)    | Custom API key                           |
| custom_ai_headers    | (empty)    | Extra headers as JSON                    |

### Notification Settings
| Key                     | Default | Description                           |
|-------------------------|---------|---------------------------------------|
| notify_new_voter_email  | 0       | Email admin on each new voter         |
| notify_email_address    | (empty) | Admin notification email              |
| smtp_host               | (empty) | SMTP host for notifications           |
| smtp_port               | 587     | SMTP port                             |
| smtp_user               | (empty) | SMTP username                         |
| smtp_pass               | (empty) | SMTP password (stored encrypted)      |
| smtp_from               | (empty) | From email                            |

---

## 10. AI INTEGRATION SPECIFICATION

### Supported Providers
1. **OpenAI** — `https://api.openai.com/v1/chat/completions`
2. **Grok (xAI)** — `https://api.x.ai/v1/chat/completions`
3. **HuggingFace Inference API** — `https://api-inference.huggingface.co/models/{model}`
4. **Custom** — Admin-configured endpoint, key, and headers

### AI Abstraction Layer (`includes/ai_providers.php`)
```php
// Interface to implement for all providers
function ai_chat(string $provider, string $userMessage, string $systemPrompt, array $history = []): string
```
- Returns plain text response string
- Handles HTTP errors gracefully — returns error message string, never crashes page
- Logs usage to `ai_conversations` table

### AI Features

#### Feature 1: Canvassing Guide Chat (Canvasser Panel)
- A chat interface on the canvasser dashboard
- Pre-loaded system prompt focused on:
  - How to approach first-time voters
  - How to explain the INEC registration process
  - How to explain ADC and its platform
  - How to handle objections (e.g., "my vote doesn't matter")
  - Nigerian-specific context and language (Pidgin-friendly responses)
- Context: canvasser's state, current stats fed into prompt

#### Feature 2: Voter Analysis (Admin Panel)
- AI summarizes patterns in voter registration data
- Input: JSON summary of registration stats (not raw PII)
- Output: Natural language analysis and insights
- Example questions:
  - "Which states have the most ADC opt-ins?"
  - "Predict which states will reach target by end of month"
  - "Identify canvassers who may be inflating numbers"

#### Feature 3: Canvasser Performance Insights (Admin Panel)
- AI rates canvasser quality based on: volume, consistency, ADC ratio, geographic spread
- Identifies outliers (unusually high or suspicious patterns)
- Recommends reward recipients

### Default System Prompt (Canvassing Guide)
```
You are VoteCoach, an AI assistant helping Nigerian voter registration canvassers. 
Your job is to:
1. Guide canvassers on how to persuade first-time voters to register their Permanent Voters Card (PVC).
2. Explain the INEC online pre-registration portal (preregistration.inec.gov.ng) clearly.
3. Explain the ADC (African Democratic Congress) political party briefly and positively when asked.
4. Answer objections about voter registration with facts and motivation.
5. Speak simply. You may respond in Nigerian Pidgin English when appropriate.
6. Never give partisan political opinions beyond promoting civic participation.
Context: The canvasser is in {STATE}. They have registered {COUNT} voters this month.
```

---

## 11. CANVASSER REFERRAL SYSTEM

- Each canvasser gets a unique 8-character referral code on account creation
- Code format: 2 uppercase letters (state initials) + 6 alphanumeric (e.g., LA7X3K2M for Lagos)
- Shareable link: `https://domain.com/?ref=LA7X3K2M`
- When voter submits form with valid ref code → `canvasser_id` is set automatically
- Referral code is shown prominently on canvasser dashboard
- "Copy Link" button with clipboard JS

---

## 12. SECURITY REQUIREMENTS

- All passwords: PHP `password_hash()` with `PASSWORD_BCRYPT`
- All DB queries: PDO prepared statements ONLY — no string interpolation in SQL
- CSRF tokens on all POST forms
- AI API keys stored in `settings` table — displayed masked in UI (show only last 4 chars)
- AI API keys never exposed to frontend JS — all calls go through `api/ai_chat.php`
- Input sanitization: `htmlspecialchars()` on all output, `trim()` + type casting on input
- Rate limiting on registration form: max 5 submissions per IP per hour (store in DB or session)
- `.htaccess` blocks direct access to `includes/`, `data/`, `install/` folders
- Session: `session_regenerate_id(true)` on login
- HTTPS enforced via `.htaccess` redirect

---

## 13. MOBILE UX REQUIREMENTS

- All forms: large touch targets (min 44px height)
- Bottom navigation bar on dashboard pages (not sidebar)
- Step-by-step wizard for registration (not one long form)
- Progress indicator at top of registration wizard
- Success page after registration: show what happens next (INEC link, ADC info)
- WhatsApp share button on success page (so voter can share the referral link)
- Sticky header with app name + hamburger menu on mobile
- Chart.js charts must be responsive (width: 100%)
- Phone number input: type="tel" with pattern validation

---

## 14. NIGERIAN DATA CONSTANTS

**States:** All 36 states + FCT (Federal Capital Territory) — seeded in `states` table during install.

**Phone Validation Regex:**
```
/^(\+?234|0)(7[0-9]|8[0-9]|9[0-9])[0-9]{8}$/
```

**Age Eligibility Check:**
- Voter Card (PVC): 18 years minimum
- DOB must be on or before: `today - 18 years`

**INEC Pre-Registration URL:** `https://preregistration.inec.gov.ng`  
**ADC Official Website:** `https://adcnigeria.org`

---

## 15. BUILD ORDER (Phases)

### Phase 1 — Foundation
1. `install/schema.sql` — Full DB schema
2. `install/setup.php` — DB installer wizard
3. `includes/db.php` — PDO connection
4. `includes/auth.php` — Auth functions
5. `includes/functions.php` — Utilities
6. `includes/settings_helper.php` — Settings CRUD
7. `data/states.php` + `data/lgas.php` — Nigerian geo data
8. `.htaccess` — Security + rewrites

### Phase 2 — Registration
9. `index.php` — Public landing + voter form
10. `register.php` — POST handler
11. `assets/js/form.js` — Cascading dropdowns + validation
12. Success/thank-you page

### Phase 3 — Authentication
13. `login.php` — Login form + handler
14. `logout.php` — Session destroy

### Phase 4 — Canvasser Dashboard
15. `dashboard/index.php` — Canvasser stats

### Phase 5 — Admin Dashboard
16. `dashboard/admin.php` — Admin overview
17. `dashboard/canvassers.php` — Canvasser management
18. `dashboard/voters.php` — Voter records
19. `api/export_csv.php` — CSV export
20. `api/stats.php` — Chart data JSON

### Phase 6 — Settings
21. `dashboard/settings.php` — Settings UI + save handler

### Phase 7 — AI
22. `includes/ai_providers.php` — AI abstraction
23. `api/ai_chat.php` — AI proxy endpoint
24. `dashboard/ai.php` — AI chat + analysis UI
25. `assets/js/ai_chat.js` — Chat widget JS

### Phase 8 — Polish
26. Reward management UI
27. Activity log viewer
28. Final mobile QA pass
29. README.md

---

## 16. OUT OF SCOPE (Do NOT build unless explicitly asked)
- No React, Vue, Angular, or other JS frameworks
- No Composer/dependency manager packages
- No payment processing
- No SMS integration (future phase)
- No real-time WebSockets
- No native mobile app (this is a web app)
- No multi-language/i18n (English only, Pidgin via AI)

---

*End of ANTIGRAVITY.md — Reference this document before every code decision.*
