# ShieldLearn — Project Brief for Claude Code

You are helping me build my final year project (FYP) at UTHM: **ShieldLearn, a Multi-Tenant Cybersecurity Awareness Training Platform for SMEs**. My report (Chapters 1–4) is already written. The system must match it, so **do not change the tech stack, the roles, the modules or the database design** without asking me first.

## 1. Tech stack (fixed)

- PHP 8.x (plain PHP, no framework), MySQL/MariaDB, HTML, CSS, vanilla JavaScript
- Runs locally on XAMPP/Laragon
- PDO for every database call
- No external CDNs. Self-host any font, icon set or JS library so the Content Security Policy can stay strict.

## 2. Starting point

**The project folder is empty. Build everything from scratch.** Start with the folder structure, `config.sample.php`, the database connection, the shared helpers (auth guards, CSRF, output escaping, audit log, security headers) and the base layout/CSS. All later stages reuse these.

## 3. Users and roles

| Role | Scope | Can do |
|---|---|---|
| Platform Administrator | Whole platform | Register SMEs (tenants), activate/suspend tenants, upload training modules and quizzes, view platform usage |
| SME Administrator | Own tenant only | Add/disable employees, reset employee passwords, assign modules, view employee progress, reports and the tenant's audit log |
| SME Employee | Own records only | Watch assigned videos, take quizzes, view own results and progress |

## 4. The 8 modules (from Table 4.1 of my report)

1. **Tenant management:** register a new SME as a tenant, suspend/activate it, list registered SMEs. Users of a suspended tenant cannot log in.
2. **Authentication and access control:** email + password login, role-based menus and pages, session ends at logout.
3. **User management:** the SME Administrator adds an employee, disables/enables an account and resets a password, all within their own tenant.
4. **Training modules:** the Platform Administrator uploads a short video for a topic (phishing, ransomware, password security, social engineering, email security). The SME Administrator assigns a module to employees. The employee watches the assigned video.
5. **Quizzes:** the employee answers a multiple-choice quiz after the video. The platform marks it on the server, saves the score and shows pass/fail against the pass mark.
6. **Progress monitoring:** record per-employee completion (video watched, quiz passed, completed date). The employee sees their own progress.
7. **Reports:** the SME Administrator sees employee participation and the topics with the lowest scores (topics needing more training). The Platform Administrator sees overall usage across tenants.
8. **Audit log:** record logins (success and failure), account changes, tenant changes, module uploads and assignments. The SME Administrator can view their own tenant's log.

## 5. Database (must match my data dictionary in Chapter 4, section 4.5.1 — 10 tables)

Use these exact names, types and constraints. All tables: InnoDB, `utf8mb4`.

```
tenant
  tenant_id      INT UNSIGNED  PK, auto increment
  name           VARCHAR(150)  not null
  status         VARCHAR(20)   not null, default 'active'        -- 'active' | 'suspended'
  created_at     TIMESTAMP     not null, default current time

user
  user_id         INT UNSIGNED  PK, auto increment
  tenant_id       INT UNSIGNED  FK -> tenant, NULL for the Platform Administrator
  full_name       VARCHAR(120)  not null
  email           VARCHAR(190)  not null, unique
  password_hash   VARCHAR(255)  not null
  role            VARCHAR(20)   not null                         -- 'platform_admin' | 'sme_admin' | 'employee'
  status          VARCHAR(20)   not null, default 'active'       -- 'active' | 'disabled'
  failed_attempts INT           not null, default 0              -- for account lockout
  locked_until    DATETIME      null                             -- for account lockout
  created_at      TIMESTAMP     not null, default current time

module
  module_id      INT UNSIGNED  PK, auto increment
  title          VARCHAR(150)  not null
  topic          VARCHAR(60)   not null                          -- e.g. phishing, ransomware
  description    TEXT          null
  video_path     VARCHAR(255)  not null                          -- random stored file name, not a public URL
  duration       INT           null                              -- seconds
  created_at     TIMESTAMP     not null, default current time

assignment
  assignment_id  INT UNSIGNED  PK, auto increment
  tenant_id      INT UNSIGNED  FK -> tenant, not null
  module_id      INT UNSIGNED  FK -> module, not null
  user_id        INT UNSIGNED  FK -> user, not null
  assigned_date  DATETIME      not null
  due_date       DATE          null

quiz
  quiz_id        INT UNSIGNED  PK, auto increment
  module_id      INT UNSIGNED  FK -> module, not null            -- one quiz per module
  title          VARCHAR(150)  not null
  pass_mark      INT           not null, default 50              -- percentage
  question_count INT           not null

question
  question_id    INT UNSIGNED  PK, auto increment
  quiz_id        INT UNSIGNED  FK -> quiz, not null
  question_text  TEXT          not null
  option_a       VARCHAR(255)  not null
  option_b       VARCHAR(255)  not null
  option_c       VARCHAR(255)  null                              -- null allows 2-option (true/false) questions
  option_d       VARCHAR(255)  null
  correct_option CHAR(1)       not null                          -- 'A' | 'B' | 'C' | 'D'

attempt
  attempt_id     INT UNSIGNED  PK, auto increment
  quiz_id        INT UNSIGNED  FK -> quiz, not null
  user_id        INT UNSIGNED  FK -> user, not null
  score          INT           not null                          -- percentage
  status         VARCHAR(10)   not null                          -- 'passed' | 'failed'
  attempt_date   DATETIME      not null

attempt_answer
  answer_id       INT UNSIGNED PK, auto increment
  attempt_id      INT UNSIGNED FK -> attempt, not null
  question_id     INT UNSIGNED FK -> question, not null
  selected_option CHAR(1)      not null                          -- 'A' | 'B' | 'C' | 'D'
  is_correct      TINYINT(1)   not null

progress
  progress_id    INT UNSIGNED  PK, auto increment
  user_id        INT UNSIGNED  FK -> user, not null
  module_id      INT UNSIGNED  FK -> module, not null
  video_watched  TINYINT(1)    not null, default 0
  quiz_passed    TINYINT(1)    not null, default 0
  completed_date DATETIME      null

audit_log
  log_id         INT UNSIGNED  PK, auto increment
  tenant_id      INT UNSIGNED  FK -> tenant, NULL for platform actions
  user_id        INT UNSIGNED  FK -> user, NULL when the email is unknown (failed login)
  action         VARCHAR(60)   not null                          -- e.g. login_success, login_failed, user_created
  detail         VARCHAR(255)  null
  ip_address     VARCHAR(45)   null                              -- fits IPv6
  created_at     TIMESTAMP     not null, default current time
```

Rules:
- Keep `CHAR(1)` and `VARCHAR` for the value lists above (do not use ENUM) so the database matches my report. Enforce the allowed values in PHP validation, and add a `CHECK` constraint where MySQL/MariaDB supports it.
- You may add indexes and unique keys freely, because they do not change my data dictionary. Recommended: unique `(user_id, module_id)` on `progress`, unique `(tenant_id, module_id, user_id)` on `assignment`, unique `module_id` on `quiz`, and indexes on every foreign key.
- `ON DELETE`: use `RESTRICT` by default. Disable accounts and suspend tenants rather than deleting them, so the audit trail stays complete.
- Modules and quizzes are platform-wide content. Everything an SME user creates or views is scoped to their tenant.
- For `progress` and `attempt`, enforce tenant separation by joining through `user.tenant_id`.
- If you think any other column or table is missing, **ask me before adding it**, because my data dictionary must be updated to match.

## 6. Security requirements (mandatory — my project is in Information Security)

Apply every item below to every page. My Chapter 3 follows a Secure SDLC, so security is built into each stage, not added at the end.

**Authentication and sessions**
- `password_hash()` / `password_verify()` (bcrypt or Argon2id). Minimum 8 characters with letters and numbers.
- `session_regenerate_id(true)` on login. Destroy the session fully on logout.
- Session cookies: `HttpOnly`, `SameSite=Strict`, and `Secure` when served over HTTPS.
- Idle timeout of 30 minutes.
- Lock the account for 15 minutes after 5 failed attempts. Use a generic error ("Invalid email or password") that does not reveal whether the email exists.

**Authorization (most important — this is the multi-tenant part)**
- Every page calls a guard such as `require_role([...])` before any output.
- **The `tenant_id` always comes from the session, never from GET/POST/URL.**
- Every query on tenant data includes `WHERE tenant_id = ?` (or the join through `user`). Fetching a record by ID must also check that it belongs to the session's tenant, to prevent IDOR. If it doesn't, return 403 and write to the audit log.
- An employee can only reach their own records and modules assigned to them.

**Input and output**
- Prepared statements for 100% of queries. No string-concatenated SQL anywhere.
- Validate all input on the server (type, length, allowed values). Client-side checks are only for convenience.
- Escape all output with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` through one helper `e()`.
- CSRF token on every POST form, checked with `hash_equals`.

**Quizzes**
- Never send `correct_option` to the browser. Mark answers on the server.
- Ignore any score sent by the client.

**File uploads (training videos)**
- Platform Administrator only.
- Allow MP4/WebM only. Check the real MIME type with `finfo`, not the extension. Set a size limit.
- Rename files to random names. Store them **outside the web root** (or in a folder with direct access denied) and stream them through a PHP script that checks login and assignment first.

**Headers and errors**
- Send on every response: `Content-Security-Policy` (self only, no inline scripts), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`.
- `display_errors` off for the demo. Log errors to a file. Show users a friendly error page with no stack traces or SQL.
- Delete `install.php` or lock it after setup. Keep database credentials in `config.php` only, outside version control (`config.sample.php` for sharing).

**Audit log**
- One helper, `audit($action, $detail)`, that records the user, tenant, IP and time.

## 7. Design — modern and aesthetically pleasing

Aim for a clean, modern SaaS dashboard look, calm and professional, not a template from 2010.

- **Layout:** fixed left sidebar (logo, role-based menu, user name and logout at the bottom), top bar with page title, content area with cards. On mobile the sidebar collapses into a menu button. Fully responsive.
- **Style system:** one `assets/css/app.css` built on CSS custom properties (colours, spacing, radius, shadows) so the look is consistent.
  - Neutral off-white background (`#F6F7FB`), white cards, soft layered shadows, 14px radius on cards (10px on buttons and fields)
  - One accent colour, deep indigo (`#3A31B8`), with a scale of lighter and darker shades (`--accent-50` to `--accent-900`), used for buttons, links, focus rings and the active menu item
  - Semantic colours for success, warning and danger
  - Font: Inter (self-hosted) or a system font stack. Clear type scale, tighter letter-spacing on large headings, muted secondary text, generous whitespace.
  - Every colour is a token. Hard-coded colours only for decoration that always sits on a fixed background (the login panel, module thumbnails).
- **Light/dark mode:** a toggle in the top bar (and top right on login/error pages) switches `data-theme` on `<html>`. The choice is saved in localStorage inside try/catch; with nothing saved, the system setting is used. `assets/js/theme.js` loads in `<head>` without defer so the page never flashes the wrong theme. Dark mode has its own token values, checked for AA contrast.
- **Icons:** the project's own inline SVG line icons in the Lucide style, defined in `icon()` in `includes/layout.php`. No icon font or external files.
- **Components:** primary/secondary/danger buttons (lift on hover, pressed state, spinner while the form is sending), icon-only buttons with CSS tooltips (`data-tooltip`), form fields with labels and inline errors, tables with hover rows and status badges with a coloured dot (Active/Suspended, Passed/Failed), stat cards with an icon and a status colour, progress bars, modal confirm for destructive actions, toast/flash messages that slide in (success toasts close by themselves and pause on hover/focus), and friendly empty states with an SVG illustration and one action button where there is something to do.
- **Pages to make look great:**
  - **Login:** split layout that fits the window with no scrolling on desktop (`100dvh`, sizes scale with `clamp()`, under 750px height the drawing shrinks and the checklist hides). Left: brand panel with a soft blurred "aurora" gradient in our indigo/lavender (pure CSS, slow drift), ShieldLearn name, an SVG shield drawing, tagline and a short feature checklist. Right: the form card. Under 768px wide the panels stack and the page scrolls normally.
  - **Employee dashboard:** a large "Continue learning" card for the next module (earliest due date), then the module grid. Each card has a topic thumbnail (colour and icon per topic, play icon on hover), progress bar, due date and status.
  - **Video page:** large player, module description, "Take quiz" button that is always available (watching is optional, but the video is recorded as watched when played through to the end).
  - **Quiz page:** a tidy list of question cards; each answer is a large clickable card that clearly shows the selected choice. Result screen: animated score ring with pass/fail; a small celebration for "Passed", a calm style for "Failed".
  - **SME Admin dashboard:** stat cards with icons (employees, completion rate, average score, overdue), coloured by status (amber under 50%, green from 80%), bar chart of average score per topic, table of employee progress with mini progress bars.
  - **Platform Admin dashboard:** tenants, total users, modules, overall completion.
- **Charts:** inline SVG bars whose length is an SVG `width` attribute (CSP-safe, no style attributes, no chart library). The same figures are always shown as text too.
- **Motion:** short and ease-out (150–400 ms): content and cards fade/slide in with a slight stagger, progress bars fill from 0, dashboard numbers count up (ending on the exact server value). The only long animations are the slow aurora drift on the login panel (26 s) and the button spinner while a form is sending. All motion switches off under `prefers-reduced-motion: reduce`.
- **Accessibility:** WCAG AA contrast in light and dark mode, visible focus states, labels on every input, works with the keyboard, colour never the only signal (badges and stat cards also say it in words).
- No inline styles and no inline JavaScript (the CSP blocks them). Keep JS in `assets/js/`.

## 8. How to work with me

Build in the same four stages as my Chapter 3:

1. **Stage 1:** project setup, shared security helpers, base design, login/logout, sessions, the three roles, tenant management, account lockout
2. **Stage 2:** training modules, video upload/streaming, assignment, quizzes
3. **Stage 3:** progress monitoring and reports (dashboards and charts)
4. **Stage 4:** user management polish, audit log viewer, security headers, final hardening

For each stage:
- Briefly tell me your plan before writing code.
- Keep the folder structure clear (`includes/`, `platform/`, `admin/`, `employee/`, `assets/`, `storage/videos/`).
- Update `schema.sql` and add seed data: 1 Platform Admin, 2 SMEs, each with 1 SME Admin and 3 employees, and 5 modules, each with a 20-question quiz bank that draws 10 questions per attempt. List the test logins in `README.txt`.
- At the end, give me a **test checklist** of normal cases plus security cases: SQL injection attempt, XSS attempt, CSRF without token, accessing another tenant's record by changing the ID in the URL, an employee opening an admin page, a direct video URL without login, and the 6th wrong password.
- Explain the important security parts in simple comments, because I need to explain them in my viva and in Chapters 5 and 6.
- **Stop after each stage and wait for me to test before continuing.**
